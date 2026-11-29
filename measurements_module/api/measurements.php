<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = api_user();

try {
  $action = $_GET['action'] ?? 'list';

  if ($action === 'types') {
    $rows = db()->query("SELECT type_id, name, unit FROM measurement_types ORDER BY type_id")->fetchAll();
    json_out(['ok' => true, 'types' => $rows]);
  }

  if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Use POST.', 405);
  $b = json_body();
  $allowed = [
    'Height' => ['cm', 30, 300],
    'Weight' => ['kg', 1, 500],
    'Heart rate' => ['bpm', 30, 250],
    'Systolic blood pressure' => ['mmHg', 50, 300],
    'Diastolic blood pressure' => ['mmHg', 30, 200],
  ];
  $values = $b['values'] ?? null;
  if (!is_array($values) || !$values) fail('Provide at least one measurement.');

  db()->beginTransaction();
  foreach ($values as $name => $value) {
    if (!isset($allowed[$name])) fail('Unknown measurement type.');
    if (!is_numeric($value)) fail($name . ' must be a number.');
    $value = (float)$value;
    [$unit, $min, $max] = $allowed[$name];
    if ($value < $min || $value > $max) fail($name . ' must be between ' . $min . ' and ' . $max . ' ' . $unit . '.');
    $st = db()->prepare('SELECT type_id FROM measurement_types WHERE name = ?');
    $st->execute([$name]);
    $typeId = $st->fetchColumn();
    if (!$typeId) fail($name . ' is not configured.');
    db()->prepare('INSERT INTO measurements (user_id, type_id, value) VALUES (?, ?, ?)')
      ->execute([(int)$user['user_id'], (int)$typeId, $value]);
  }
  db()->commit();
  json_out(['ok' => true, 'message' => 'Measurements saved.'], 201);
} catch (PDOException $e) {
  if (db()->inTransaction()) db()->rollBack();
  error_log('measurements.php: ' . $e->getMessage());
  fail('Database error. Please try again.', 500);
}
