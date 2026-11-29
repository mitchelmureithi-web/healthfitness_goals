<?php
// TEMPORARY login so the Goals module can be tested on its own.
// Keisha's Account Profile module replaces this file; keep the session keys the same ($_SESSION['user_id']).
require_once __DIR__ . '/../includes/bootstrap.php';
start_session();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    if ($email === '' || $pass === '') {
        $error = 'Enter your email and password.';
    } else {
        $st = db()->prepare('SELECT user_id, password_hash, role, status FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        if (!$u || !password_verify($pass, $u['password_hash'])) {
            $error = 'Wrong email or password.';
        } elseif ($u['status'] !== 'active') {
            $error = 'This account has been blocked. Contact the administrator.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$u['user_id'];
            header('Location: ' . ($u['role'] === 'admin'
                ? '../../measurements_module/admin/measurements.php'
                : '../../measurements_module/public/measurements.php'));
            exit;
        }
    }
}
?><!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Log in - Health &amp; Fitness</title>
<link href="assets/vendor/bootstrap.min.css" rel="stylesheet">
<link href="assets/css/app.css" rel="stylesheet">
</head><body class="bg-page">
<main class="phone d-flex flex-column justify-content-center p-4" style="min-height:100vh">
  <h1 class="h3 fw-bold mb-1">Welcome back</h1>
  <p class="text-secondary mb-4">Log in to see your goals.</p>
  <?php if ($error): ?><div class="alert alert-danger py-2" role="alert"><?= h($error) ?></div><?php endif; ?>
  <form method="post" novalidate>
    <label class="form-label" for="email">Email</label>
    <input class="form-control mb-3" id="email" name="email" type="email" value="<?= h($_POST['email'] ?? '') ?>" autocomplete="username">
    <label class="form-label" for="password">Password</label>
    <input class="form-control mb-4" id="password" name="password" type="password" autocomplete="current-password">
    <button class="btn btn-brand w-100">Log in</button>
  </form>
</main></body></html>
