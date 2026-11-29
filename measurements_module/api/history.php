<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = api_user();

try {
  $st = db()->prepare(
    'SELECT mt.name, mt.unit, m.value, m.measured_at
     FROM measurements m
     JOIN measurement_types mt ON mt.type_id = m.type_id
     WHERE m.user_id = ?
     ORDER BY m.measured_at DESC, m.measurement_id DESC
     LIMIT 100'
  );
  $st->execute([(int)$user['user_id']]);
  $rows = $st->fetchAll();

  $latest = [];
  foreach ($rows as $row) {
    $latest[$row['name']] ??= $row;
  }

  $bmi = null;
  $height = $latest['Height']['value'] ?? null;
  $weight = $latest['Weight']['value'] ?? null;
  if ($height && $weight) {
    $metres = (float)$height / 100;
    $bmi = round((float)$weight / ($metres * $metres), 1);
  }

  json_out(['ok' => true, 'rows' => $rows, 'latest' => $latest, 'bmi' => $bmi]);
} catch (PDOException $e) {
  error_log('measurement history.php: ' . $e->getMessage());
  fail('Database error. Please try again.', 500);
}
