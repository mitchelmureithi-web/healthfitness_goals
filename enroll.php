<?php
$page_title = 'Enroll in a Workout Plan';
include 'includes/db.php';
include 'includes/header.php';

$preselected_plan = isset($_GET['plan_id']) ? (int)$_GET['plan_id'] : 0;
$plans_result = mysqli_query($conn, "SELECT plan_id, title, category, difficulty_level FROM workout_plans ORDER BY title ASC");
?>

  <main>
    <h2>Member Workout Enrollment Form</h2>
    <p>Choose your workout program below. Your enrollment is saved directly to the database.</p>

    <form id="enroll-form" action="process-enroll.php" method="post">
      <label for="first_name">First name</label>
      <input type="text" id="first_name" name="first_name" required>

      <label for="last_name">Last name</label>
      <input type="text" id="last_name" name="last_name" required>

      <label for="phone">Phone number</label>
      <input type="tel" id="phone" name="phone" placeholder="0720 000 000" required>
      <p id="phone-message" class="message" aria-live="polite"></p>

      <label for="plan_id">Select workout plan</label>
      <select id="plan_id" name="plan_id" required>
        <option value="">Choose a workout plan</option>
        <?php while ($row = mysqli_fetch_assoc($plans_result)) : ?>
          <option value="<?php echo (int)$row['plan_id']; ?>" <?php if ($preselected_plan === (int)$row['plan_id']) echo 'selected'; ?>>
            <?php echo htmlspecialchars($row['title'] . ' (' . $row['category'] . ' - ' . $row['difficulty_level'] . ')'); ?>
          </option>
        <?php endwhile; ?>
      </select>

      <label for="fitness_goal">Primary fitness goal</label>
      <input type="text" id="fitness_goal" name="fitness_goal" placeholder="e.g., Run 10K under 60 mins / Build upper body strength" required>

      <button type="submit">Confirm Enrollment</button>
    </form>
  </main>

<?php include 'includes/footer.php'; ?>
