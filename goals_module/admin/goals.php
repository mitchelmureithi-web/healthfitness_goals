<?php
// Step 5: Admin panel - Goals page. Only users whose role = 'admin' get in (see page_user(true)).
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = page_user(true);
?><!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= h(csrf_token()) ?>">
<title>Goals - Admin - Health &amp; Fitness</title>
<link href="../public/assets/vendor/bootstrap.min.css" rel="stylesheet">
<link href="admin.css" rel="stylesheet">
</head><body>
<div class="d-flex">
  <aside class="side p-3">
    <div class="fw-bold mb-4">Health &amp; Fitness <span class="badge-admin">Admin</span></div>
    <nav class="nav flex-column gap-1" aria-label="Admin">
      <a class="nav-link" href="#">Dashboard</a><a class="nav-link" href="#">Users</a><a class="nav-link" href="#">Exercises</a>
      <a class="nav-link" href="#">Metrics</a><a class="nav-link active" href="goals.php" aria-current="page">Goals</a>
      <a class="nav-link" href="#">Reports</a><a class="nav-link" href="#">Settings</a>
    </nav>
    <a class="small d-block mt-4" href="../public/logout.php">Log out (<?= h($admin['full_name']) ?>)</a>
  </aside>

  <main class="flex-grow-1 p-4">
    <h1 class="h4 fw-bold mb-3">Goals</h1>
    <div id="alertBox" role="alert" aria-live="polite"></div>

    <div class="row g-3 mb-4" id="stats">
      <div class="col-6 col-lg-3"><div class="stat s-blue"><small>All goals</small><b id="stTotal">–</b></div></div>
      <div class="col-6 col-lg-3"><div class="stat s-orange"><small>Active</small><b id="stActive">–</b></div></div>
      <div class="col-6 col-lg-3"><div class="stat s-purple"><small>Achieved</small><b id="stAchieved">–</b></div></div>
      <div class="col-6 col-lg-3"><div class="stat s-pink"><small>Users with goals</small><b id="stUsers">–</b></div></div>
    </div>

    <div class="panel">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h6 fw-bold mb-0">All user goals</h2>
        <label class="d-flex align-items-center gap-2 small">Show
          <select id="filter" class="form-select form-select-sm w-auto">
            <option value="">All</option><option value="active">Active</option>
            <option value="achieved">Achieved</option><option value="abandoned">Removed by user</option>
          </select></label>
      </div>
      <div class="table-responsive">
        <table class="table align-middle">
          <thead><tr><th>User</th><th>Goal</th><th>Progress</th><th>Status</th><th class="text-end">Action</th></tr></thead>
          <tbody id="rows"><tr><td colspan="5" class="text-center text-secondary py-4">Loading…</td></tr></tbody>
        </table>
      </div>
    </div>
  </main>
</div>
<script src="../public/assets/vendor/bootstrap.bundle.min.js"></script>
<script src="admin.js"></script>
</body></html>
