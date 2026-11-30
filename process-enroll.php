<?php
// post, because member enrollment details are saved into the database and should not be exposed in the URL address bar.
$page_title = 'Enrollment Confirmed';
include 'includes/db.php';
include 'includes/header.php';

echo '<main>';

if (isset($_POST['first_name'], $_POST['last_name'], $_POST['phone'], $_POST['plan_id'], $_POST['fitness_goal'])) {
    $first = trim($_POST['first_name']);
    $last  = trim($_POST['last_name']);
    $phone = trim($_POST['phone']);
    $plan_id = (int)$_POST['plan_id'];
    $goal  = trim($_POST['fitness_goal']);

    // Insert enrollment into the database using prepared statements
    $stmt = mysqli_prepare($conn, "INSERT INTO workout_enrollments (first_name, last_name, phone, fitness_goal, plan_id) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssssi", $first, $last, $phone, $goal, $plan_id);
    mysqli_stmt_execute($stmt);

    // Fetch the chosen workout plan's title
    $plan_stmt = mysqli_prepare($conn, "SELECT title, days_per_week, duration_weeks FROM workout_plans WHERE plan_id = ?");
    mysqli_stmt_bind_param($plan_stmt, "i", $plan_id);
    mysqli_stmt_execute($plan_stmt);
    $plan_res = mysqli_stmt_get_result($plan_stmt);
    $plan_info = mysqli_fetch_assoc($plan_res);

    echo '<h2>Thank you, ' . htmlspecialchars($first) . ' ' . htmlspecialchars($last) . '</h2>';
    if ($plan_info) {
        echo '<p>You are now enrolled in <strong>' . htmlspecialchars($plan_info['title']) . '</strong> ('
           . (int)$plan_info['duration_weeks'] . ' weeks, ' . (int)$plan_info['days_per_week'] . ' days/week).</p>';
    }
    echo '<p>Your trainer will contact you on <strong>' . htmlspecialchars($phone) . '</strong> to track your goal: <em>' . htmlspecialchars($goal) . '</em>.</p>';

    echo '<h3>Submitted Record Summary</h3>';
    echo '<ul>';
    foreach ($_POST as $field => $value) {
        echo '<li><strong>' . htmlspecialchars($field) . ':</strong> ' . htmlspecialchars($value) . '</li>';
    }
    echo '</ul>';
    echo '<p><a href="index.php">Return to Workout Plans</a></p>';
} else {
    echo '<h2>No enrollment submitted</h2>';
    echo '<p>This page processes the workout enrollment form. ';
    echo '<a href="enroll.php">Fill in the enrollment form first.</a></p>';
}

echo '</main>';

include 'includes/footer.php';
?>
