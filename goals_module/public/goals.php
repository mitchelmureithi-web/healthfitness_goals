<?php
// Step 4: "Goals and progress" screen (Figure 13). Data comes from api/goals.php and api/weight_history.php.
require_once __DIR__ . '/../includes/bootstrap.php';
$user = page_user();
?><!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= h(csrf_token()) ?>">
<title>Goals and progress - Health &amp; Fitness</title>
<link href="assets/vendor/bootstrap.min.css" rel="stylesheet">
<link href="assets/css/app.css" rel="stylesheet">
</head><body class="bg-page">
<div class="phone">
  <header class="hero">
    <div class="d-flex justify-content-between align-items-start">
      <div>
        <h1 class="h4 fw-bold mb-1"><span aria-hidden="true">◎</span> Goals and progress</h1>
        <p class="mb-0 opacity-90">See how close you are to each target</p>
      </div>
      <a class="small text-white opacity-75" href="logout.php">Log out</a>
    </div>
  </header>

  <main class="p-3 pb-5 mb-5">
    <div id="alertBox" role="alert" aria-live="polite"></div>
    <div id="goalList" aria-busy="true"><div class="text-center text-secondary py-4">Loading your goals…</div></div>

    <section class="cardx mb-3">
      <div class="d-flex justify-content-between align-items-baseline mb-2">
        <h2 class="h6 fw-bold mb-0">Weight over time</h2><span class="text-secondary small">kg</span>
      </div>
      <div style="position:relative;height:190px"><canvas id="weightChart" aria-label="Weight over time chart" role="img"></canvas></div>
      <p id="chartEmpty" class="text-secondary small text-center my-3 d-none">No weight readings yet. Add one under Health measurements.</p>
    </section>

    <div class="row g-2">
      <div class="col-6"><button class="btn btn-brand w-100" data-bs-toggle="modal" data-bs-target="#goalModal" id="btnNew">＋ New goal</button></div>
      <div class="col-6"><a class="btn btn-outline-brand w-100" href="../api/export.php">⇩ Export</a></div>
    </div>
  </main>

  <nav class="bottom-nav" aria-label="Main">
    <a href="#"><span>⌂</span>Home</a><a href="#"><span>🏃</span>Activity</a>    <a href="measurements.php"><span>♡</span>Health</a>
    <a href="#"><span>🏋</span>Plan</a><a href="goals.php" class="active"><span>◎</span>Goals</a>
  </nav>
</div>

<!-- New / edit goal dialog -->
<div class="modal fade" id="goalModal" tabindex="-1" aria-labelledby="goalModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><form class="modal-content" id="goalForm" novalidate>
    <div class="modal-header"><h2 class="modal-title h5" id="goalModalTitle">New goal</h2>
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body">
      <div id="formError" class="alert alert-danger py-2 d-none" role="alert"></div>
      <input type="hidden" id="goalId">
      <label class="form-label" for="goalType">Goal type</label>
      <select class="form-select mb-3" id="goalType">
        <option value="weight">Reach a target weight (kg)</option>
        <option value="weekly_distance">Distance per week (km)</option>
        <option value="weekly_active_minutes">Active minutes per week</option>
      </select>
      <label class="form-label" for="goalTarget" id="targetLabel">Target weight (kg)</label>
      <input class="form-control mb-3" id="goalTarget" type="number" step="0.1" inputmode="decimal">
      <div id="deadlineWrap">
        <label class="form-label" for="goalDeadline">Deadline</label>
        <input class="form-control mb-3" id="goalDeadline" type="date">
      </div>
      <label class="form-label" for="goalTitle">Name <span class="text-secondary">(optional)</span></label>
      <input class="form-control" id="goalTitle" type="text" maxlength="100" placeholder="Leave empty for an automatic name">
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-brand" id="saveBtn">Save goal</button></div>
  </form></div>
</div>

<script src="assets/vendor/bootstrap.bundle.min.js"></script>
<script src="assets/vendor/chart.umd.js"></script>
<script src="assets/js/goals.js"></script>
</body></html>
