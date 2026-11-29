<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$admin = page_user(true);
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= h(csrf_token()) ?>">
  <title>Measurement types - Admin</title>
  <link href="../../goals_module/public/assets/vendor/bootstrap.min.css" rel="stylesheet">
  <link href="../../goals_module/admin/admin.css" rel="stylesheet">
</head>
<body>
<div class="d-flex">
  <aside class="side p-3">
    <div class="fw-bold mb-4">Health &amp; Fitness <span class="badge-admin">Admin</span></div>
    <nav class="nav flex-column gap-1">
      <a class="nav-link" href="#">Dashboard</a>
      <a class="nav-link" href="#">Users</a>
      <a class="nav-link" href="#">Exercises</a>
      <a class="nav-link active" href="measurements.php">Metrics</a>
      <a class="nav-link" href="../../goals_module/admin/goals.php">Goals</a>
    </nav>
    <a class="small d-block mt-4" href="../../goals_module/public/logout.php">Log out (<?= h($admin['full_name']) ?>)</a>
  </aside>
  <main class="flex-grow-1 p-4">
    <h1 class="h4 fw-bold mb-3">Health measurement types</h1>
    <div id="alertBox" role="alert" aria-live="polite"></div>
    <div class="panel mb-3">
      <h2 class="h6 fw-bold">Add type</h2>
      <form id="typeForm" class="row g-2">
        <div class="col-md-5"><input id="typeName" class="form-control" maxlength="50" placeholder="Type name"></div>
        <div class="col-md-3"><input id="typeUnit" class="form-control" maxlength="15" placeholder="Unit"></div>
        <div class="col-md-2"><button class="btn btn-brand w-100" type="submit">Add</button></div>
      </form>
    </div>
    <div class="panel">
      <div class="table-responsive">
        <table class="table align-middle">
          <thead><tr><th>Name</th><th>Unit</th><th>Usage</th><th class="text-end">Action</th></tr></thead>
          <tbody id="typeRows"></tbody>
        </table>
      </div>
    </div>
  </main>
</div>
<script src="../../goals_module/public/assets/vendor/bootstrap.bundle.min.js"></script>
<script src="assets/js/measurements-admin.js"></script>
</body>
</html>
