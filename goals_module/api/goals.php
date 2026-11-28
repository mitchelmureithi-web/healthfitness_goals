<?php
// User API for goals.   GET ?action=list   POST ?action=create|update|delete
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/goal_logic.php';

$user   = api_user();
$uid    = (int)$user['user_id'];
$action = $_GET['action'] ?? 'list';

try {
    switch ($action) {

    case 'list':
        $st = db()->prepare("SELECT * FROM goals WHERE user_id = ? AND status <> 'abandoned'
                             ORDER BY FIELD(status,'active','achieved'), goal_type, goal_id");
        $st->execute([$uid]);
        json_out(['ok' => true, 'goals' => array_map('with_progress', $st->fetchAll())]);

    case 'create':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Use POST.', 405);
        $b = json_body();
        $type = $b['goal_type'] ?? '';
        if (!isset(GOAL_TYPES[$type])) fail('Choose a goal type.');
        [$target, $err] = parse_target($b['target_value'] ?? null, $type);
        if ($err) fail($err);
        [$deadline, $err] = parse_deadline($b['deadline'] ?? null, $type === 'weight');
        if ($err) fail($err);

        // Only one ACTIVE goal per type, otherwise the progress rings would be ambiguous.
        $dup = db()->prepare("SELECT COUNT(*) FROM goals WHERE user_id=? AND goal_type=? AND status='active'");
        $dup->execute([$uid, $type]);
        if ($dup->fetchColumn() > 0) fail('You already have an active goal of this type. Edit or remove it first.', 409);

        $start = null;
        if ($type === 'weight') {
            $start = latest_weight($uid);
            if ($start === null) fail('Record your weight under Health measurements first, so we know your starting point.', 422);
            if (abs($start - $target) < 0.01) fail('Your target is the same as your current weight (' . fmt_num($start) . ' kg).');
        }
        $title = trim((string)($b['title'] ?? ''));
        if ($title === '') $title = auto_title($type, $target, $start);
        if (mb_strlen($title) > 100) fail('Title is too long (max 100 characters).');

        db()->prepare('INSERT INTO goals (user_id, goal_type, title, start_value, target_value, deadline) VALUES (?,?,?,?,?,?)')
            ->execute([$uid, $type, $title, $start, $target, $deadline]);
        $id = (int)db()->lastInsertId();
        $st = db()->prepare('SELECT * FROM goals WHERE goal_id = ?'); $st->execute([$id]);
        json_out(['ok' => true, 'goal' => with_progress($st->fetch())], 201);

    case 'update':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Use POST.', 405);
        $b = json_body();
        $st = db()->prepare('SELECT * FROM goals WHERE goal_id = ? AND user_id = ?');   // ownership check
        $st->execute([(int)($b['goal_id'] ?? 0), $uid]);
        $g = $st->fetch();
        if (!$g) fail('Goal not found.', 404);

        $target = (float)$g['target_value']; $deadline = $g['deadline']; $title = $g['title'];
        if (array_key_exists('target_value', $b)) {
            [$target, $err] = parse_target($b['target_value'], $g['goal_type']);
            if ($err) fail($err);
            if ($g['goal_type'] === 'weight' && abs((float)$g['start_value'] - $target) < 0.01) fail('Target cannot equal your starting weight.');
        }
        if (array_key_exists('deadline', $b)) {
            [$deadline, $err] = parse_deadline($b['deadline'], $g['goal_type'] === 'weight');
            if ($err) fail($err);
        }
        if (array_key_exists('title', $b)) {
            $title = trim((string)$b['title']);
            if ($title === '' || mb_strlen($title) > 100) fail('Title must be 1-100 characters.');
        }
        db()->prepare('UPDATE goals SET title=?, target_value=?, deadline=? WHERE goal_id=? AND user_id=?')
            ->execute([$title, $target, $deadline, $g['goal_id'], $uid]);
        $st->execute([$g['goal_id'], $uid]);
        json_out(['ok' => true, 'goal' => with_progress($st->fetch())]);

    case 'delete':     // soft delete: kept as 'abandoned' so reports/history still work
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Use POST.', 405);
        $b = json_body();
        $st = db()->prepare("UPDATE goals SET status='abandoned' WHERE goal_id=? AND user_id=? AND status<>'abandoned'");
        $st->execute([(int)($b['goal_id'] ?? 0), $uid]);
        if ($st->rowCount() === 0) fail('Goal not found.', 404);
        json_out(['ok' => true]);

    default:
        fail('Unknown action.', 400);
    }
} catch (PDOException $e) {
    error_log('goals.php: ' . $e->getMessage());
    fail('Database error. Please try again.', 500);
}
