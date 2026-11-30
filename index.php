<?php
$page_title = 'Workout Plans';
include 'includes/db.php';
include 'includes/header.php';

// Optional category filter from GET query string
$selected_category = isset($_GET['category']) ? $_GET['category'] : 'All';

if ($selected_category !== 'All') {
    $stmt = mysqli_prepare($conn, "SELECT * FROM workout_plans WHERE category = ? ORDER BY plan_id DESC");
    mysqli_stmt_bind_param($stmt, "s", $selected_category);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, "SELECT * FROM workout_plans ORDER BY plan_id DESC");
}
?>

  <main>
    <section>
      <h2>Browse Structured Workout Programs</h2>
      <p>Select a training category below to filter plans fetched live from the MySQL database.</p>

      <form method="get" action="index.php" class="filter-bar">
        <label for="category">Filter by Category:</label>
        <select id="category" name="category" onchange="this.form.submit()">
          <option value="All" <?php if ($selected_category === 'All') echo 'selected'; ?>>All Categories</option>
          <option value="Strength" <?php if ($selected_category === 'Strength') echo 'selected'; ?>>Strength</option>
          <option value="Cardio" <?php if ($selected_category === 'Cardio') echo 'selected'; ?>>Cardio</option>
          <option value="HIIT" <?php if ($selected_category === 'HIIT') echo 'selected'; ?>>HIIT</option>
          <option value="Flexibility" <?php if ($selected_category === 'Flexibility') echo 'selected'; ?>>Flexibility</option>
        </select>
        <noscript><button type="submit">Filter</button></noscript>
      </form>
    </section>

    <section>
      <ul class="plan-cards">
        <?php while ($plan = mysqli_fetch_assoc($result)) : ?>
          <li>
            <span class="badge"><?php echo htmlspecialchars($plan['category']); ?> · <?php echo htmlspecialchars($plan['difficulty_level']); ?></span>
            <h3><?php echo htmlspecialchars($plan['title']); ?></h3>
            <p><?php echo htmlspecialchars($plan['coach_notes']); ?></p>
            <p class="meta">
              <strong>Duration:</strong> <?php echo (int)$plan['duration_weeks']; ?> weeks |
              <strong>Schedule:</strong> <?php echo (int)$plan['days_per_week']; ?> days/wk |
              <strong>Target Burn:</strong> <?php echo (int)$plan['calories_per_session']; ?> kcal
            </p>
            <p><a class="btn-link" href="enroll.php?plan_id=<?php echo (int)$plan['plan_id']; ?>">Enroll in this plan</a></p>
          </li>
        <?php endwhile; ?>
      </ul>
    </section>
  </main>

<?php include 'includes/footer.php'; ?>
