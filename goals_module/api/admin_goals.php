<?php
// Admin API (step 5). Every request is checked: logged in AND role = admin.
//   GET  ?action=list[&status=active|achieved|abandoned]   GET ?action=stats
//   POST ?action=set_status {goal_id, status}              POST ?action=delete {goal_id}
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/goal_logic.php';

$admin  = api_user(true);
$action = $_GET['action'] ?? 'list';

try {
    switch ($action) {

    case 'stats':
        $r = db()->query("SELECT COUNT(*) total,
                                 SUM(status='active') active_goals,
                                 SUM(status='achieved') achieved,
                                 SUM(status='abandoned') abandoned,
                                 COUNT(DISTINCT user_id) users_with_goals FROM goals")->fetch();
        json_out(['ok' => true, 'stats' => array_map('intval', array_map(fn($v) => $v ?? 0, $r))]);

    case 'list':
        $status = $_GET['status'] ?? '';
        $sql = "SELECT g.*, u.full_name, u.email, u.status AS user_status FROM goals g JOIN users u ON u.user_id = g.user_id";
        $args = [];
        if (in_array($status, ['active', 'achieved', 'abandoned'], true)) { $sql .= ' WHERE g.status = ?'; $args[] = $status; }
        $st = db()->prepare($sql . ' ORDER BY g.goal_id DESC');
        $st->execute($args);
        json_out(['ok' => true, 'goals' => array_map('with_progress', $st->fetchAll())]);

    case 'set_status':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Use POST.', 405);
        $b = json_body();
        $status = $b['status'] ?? '';
        if (!in_array($status, ['active', 'achieved', 'abandoned'], true)) fail('Invalid status.');
        $st = db()->prepare("UPDATE goals SET status = ?, achieved_at = IF(? = 'achieved', NOW(), NULL) WHERE goal_id = ?");
        $st->execute([$status, $status, (int)($b['goal_id'] ?? 0)]);
        $chk = db()->prepare('SELECT COUNT(*) FROM goals WHERE goal_id = ?');
        $chk->execute([(int)($b['goal_id'] ?? 0)]);
        if (!$chk->fetchColumn()) fail('Goal not found.', 404);
        json_out(['ok' => true]);

    case 'delete':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Use POST.', 405);
        $b = json_body();
        $st = db()->prepare('DELETE FROM goals WHERE goal_id = ?');
        $st->execute([(int)($b['goal_id'] ?? 0)]);
        if ($st->rowCount() === 0) fail('Goal not found.', 404);
        json_out(['ok' => true]);

    default:
        fail('Unknown action.');
    }
} catch (PDOException $e) {
    error_log('admin_goals.php: ' . $e->getMessage());
    fail('Database error. Please try again.', 500);
}
