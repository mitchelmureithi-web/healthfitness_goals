<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = api_user(true);
$action = $_GET['action'] ?? 'list';

try {
  if ($action === 'list') {
    $rows = db()->query(
      "SELECT mt.type_id, mt.name, mt.unit, COUNT(m.measurement_id) AS usage_count
       FROM measurement_types mt
       LEFT JOIN measurements m ON m.type_id = mt.type_id
       GROUP BY mt.type_id, mt.name, mt.unit
       ORDER BY mt.type_id"
    )->fetchAll();
    json_out(['ok' => true, 'types' => $rows]);
  }

  if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Use POST.', 405);
  $b = json_body();

  if ($action === 'create') {
    $name = trim((string)($b['name'] ?? ''));
    $unit = trim((string)($b['unit'] ?? ''));
    if ($name === '' || mb_strlen($name) > 50) fail('Type name must be 1-50 characters.');
    if ($unit === '' || mb_strlen($unit) > 15) fail('Unit must be 1-15 characters.');
    try {
      db()->prepare('INSERT INTO measurement_types (name, unit) VALUES (?, ?)')->execute([$name, $unit]);
    } catch (PDOException $e) {
      if ($e->errorInfo[1] === 1062) fail('A measurement type with that name already exists.', 409);
      throw $e;
    }
    json_out(['ok' => true, 'message' => 'Measurement type added.'], 201);
  }

  if ($action === 'delete') {
    $id = (int)($b['type_id'] ?? 0);
    $used = db()->prepare('SELECT COUNT(*) FROM measurements WHERE type_id = ?');
    $used->execute([$id]);
    if ($used->fetchColumn() > 0) fail('This type is in use and cannot be removed.', 409);
    $st = db()->prepare('DELETE FROM measurement_types WHERE type_id = ?');
    $st->execute([$id]);
    if ($st->rowCount() === 0) fail('Measurement type not found.', 404);
    json_out(['ok' => true, 'message' => 'Measurement type removed.']);
  }

  fail('Unknown action.', 400);
} catch (PDOException $e) {
  error_log('admin_measurements.php: ' . $e->getMessage());
  fail('Database error. Please try again.', 500);
}
