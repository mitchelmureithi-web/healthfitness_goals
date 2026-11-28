<?php
// Shared helpers: database connection, session, JSON responses, auth guards, CSRF.

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $c = require __DIR__ . '/../config/config.php';
        $dsn = "mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4";
        try {
            $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,   // real prepared statements
            ]);
        } catch (PDOException $e) {
            // Never show the raw error (it can leak the DB username/host). Log it, answer politely.
            error_log('DB connection failed: ' . $e->getMessage());
            http_response_code(503);
            $wantsJson = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/');
            if ($wantsJson) { header('Content-Type: application/json'); echo json_encode(['ok' => false, 'error' => 'The database is not available. Is MySQL running?']); }
            else { echo 'The database is not available. Please start MySQL in XAMPP and reload.'; }
            exit;
        }
    }
    return $pdo;
}

function start_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
}

function json_out(array $payload, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}
function fail(string $message, int $code = 400, array $extra = []): never {
    json_out(['ok' => false, 'error' => $message] + $extra, $code);
}

/** Logged-in user row, re-checked against the DB every request so a blocked user is kicked out at once. */
function current_user(): ?array {
    start_session();
    if (empty($_SESSION['user_id'])) return null;
    $st = db()->prepare('SELECT user_id, full_name, email, role, status FROM users WHERE user_id = ?');
    $st->execute([$_SESSION['user_id']]);
    $u = $st->fetch();
    if (!$u || $u['status'] !== 'active') { $_SESSION = []; return null; }
    return $u;
}

function csrf_token(): string {
    start_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

/** For API endpoints: returns the user or ends with 401/403 JSON. Enforces CSRF on POST. */
function api_user(bool $adminOnly = false): array {
    $u = current_user();
    if (!$u) fail('Please log in first.', 401);
    if ($adminOnly && $u['role'] !== 'admin') fail('Admins only.', 403);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!hash_equals(csrf_token(), $sent)) fail('Security token missing or expired. Reload the page.', 403);
    }
    return $u;
}

/** For pages: redirect instead of JSON. */
function page_user(bool $adminOnly = false): array {
    $u = current_user();
    // Absolute path from this module's root, so it works from /public/ AND /admin/.
    if (!$u) { header('Location: ' . app_base() . '/public/login.php'); exit; }
    if ($adminOnly && $u['role'] !== 'admin') { http_response_code(403); exit('403 - Admins only.'); }
    return $u;
}

function json_body(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '[]', true);
    if (!is_array($data)) fail('Request body must be valid JSON.');
    return $data;
}

/** URL prefix of the module, e.g. "" on the dev server or "/healthfitness_goals" under XAMPP htdocs. */
function app_base(): string {
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));   // /healthfitness_goals/admin
    return rtrim(preg_replace('#/(public|admin|api)$#', '', $dir), '/');
}

function h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
