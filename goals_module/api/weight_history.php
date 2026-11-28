<?php
// Data for the "Weight over time" chart: last 6 months of weight readings + the active weight-goal target line.
require_once __DIR__ . '/../includes/bootstrap.php';
$user = api_user();
$uid  = (int)$user['user_id'];

try {
    $st = db()->prepare(
        "SELECT DATE(m.measured_at) AS day, m.value
         FROM measurements m JOIN measurement_types t ON t.type_id = m.type_id
         WHERE m.user_id = ? AND t.name = 'Weight' AND m.measured_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
         ORDER BY m.measured_at, m.measurement_id");
    $st->execute([$uid]);
    $points = array_map(fn($r) => ['day' => $r['day'], 'value' => (float)$r['value']], $st->fetchAll());

    $g = db()->prepare("SELECT target_value FROM goals WHERE user_id=? AND goal_type='weight' AND status='active' LIMIT 1");
    $g->execute([$uid]);
    $t = $g->fetchColumn();
    json_out(['ok' => true, 'points' => $points, 'target' => $t === false ? null : (float)$t]);
} catch (PDOException $e) {
    error_log('weight_history.php: ' . $e->getMessage());
    fail('Database error. Please try again.', 500);
}
