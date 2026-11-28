<?php
// "Export" button: downloads the user's goals and progress as a CSV that opens in Excel.
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/goal_logic.php';
$user = api_user();

/** Stops spreadsheet formula injection (a goal title like =HYPERLINK(...) would otherwise run in Excel). */
function csv_safe(string $s): string { return preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s; }

try {
    $st = db()->prepare("SELECT * FROM goals WHERE user_id = ? AND status <> 'abandoned' ORDER BY goal_id");
    $st->execute([$user['user_id']]);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="my-goals-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");   // BOM so Excel reads UTF-8
    fputcsv($out, ['Goal', 'Type', 'Target', 'Unit', 'Current', 'Progress %', 'Deadline', 'Status']);
    foreach ($st->fetchAll() as $row) {
        $g = with_progress($row);
        fputcsv($out, [csv_safe($g['title']), GOAL_TYPES[$g['goal_type']]['label'], $g['target_value'], $g['unit'],
                       $g['current_value'], $g['percent'], $g['deadline'] ?? '', $g['status']]);
    }
    fclose($out);
} catch (PDOException $e) {
    error_log('export.php: ' . $e->getMessage());
    http_response_code(500); echo 'Database error.';
}
