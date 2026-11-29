<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = page_user();
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= h(csrf_token()) ?>">
  <title>Health measurements - Health &amp; Fitness</title>
  <link href="../../goals_module/public/assets/vendor/bootstrap.min.css" rel="stylesheet">
  <link href="../../goals_module/public/assets/css/app.css" rel="stylesheet">
  <link href="assets/css/measurements.css" rel="stylesheet">
</head>
<body class="bg-page">
<div class="phone">
  <header class="hero">
    <div class="d-flex justify-content-between align-items-start">
      <div>
        <h1 class="h4 fw-bold mb-1"><span aria-hidden="true">♡</span> Health measurements</h1>
        <p class="mb-0 opacity-90">Record and review your latest readings</p>
      </div>
      <a class="small text-white opacity-75" href="../../goals_module/public/logout.php">Log out</a>
    </div>
  </header>
  <main class="p-3 pb-5 mb-5">
    <div id="alertBox" role="alert" aria-live="polite"></div>
    <section class="cardx mb-3">
      <h2 class="h6 fw-bold">Add measurements</h2>
      <form id="measurementForm" novalidate>
        <div class="row g-2">
          <div class="col-6"><label class="form-label" for="height">Height (cm)</label><input id="height" class="form-control" type="number" step="0.1" min="30" max="300"></div>
          <div class="col-6"><label class="form-label" for="weight">Weight (kg)</label><input id="weight" class="form-control" type="number" step="0.1" min="1" max="500"></div>
          <div class="col-6"><label class="form-label" for="heartRate">Heart rate (bpm)</label><input id="heartRate" class="form-control" type="number" step="1" min="30" max="250"></div>
          <div class="col-6"><label class="form-label" for="systolic">Systolic (mmHg)</label><input id="systolic" class="form-control" type="number" step="1" min="50" max="300"></div>
          <div class="col-12"><label class="form-label" for="diastolic">Diastolic (mmHg)</label><input id="diastolic" class="form-control" type="number" step="1" min="30" max="200"></div>
        </div>
        <button class="btn btn-brand w-100 mt-3" type="submit">Save measurements</button>
      </form>
    </section>
    <section class="cardx mb-3">
      <h2 class="h6 fw-bold">Current summary</h2>
      <div id="summary" class="summary-grid"></div>
    </section>
    <section class="cardx">
      <h2 class="h6 fw-bold">Recent history</h2>
      <div id="history" class="table-responsive"></div>
    </section>
  </main>
  <nav class="bottom-nav" aria-label="Main">
    <a href="#"><span>⌂</span>Home</a>
    <a href="#"><span>🏃</span>Activity</a>
    <a href="measurements.php" class="active"><span>♡</span>Health</a>
    <a href="#"><span>🏋</span>Plan</a>
    <a href="../../goals_module/public/goals.php"><span>◎</span>Goals</a>
  </nav>
</div>
<script src="assets/js/measurements.js"></script>
</body>
</html>
