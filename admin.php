<?php
$page_title = 'Admin Panel — Manage Workout Plans';
include 'includes/db.php';

$status_msg = '';

// 1. Handle Create New Workout Plan (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_plan') {
    $title      = trim($_POST['title']);
    $category   = $_POST['category'];
    $difficulty = $_POST['difficulty_level'];
    $weeks      = (int)$_POST['duration_weeks'];
    $days       = (int)$_POST['days_per_week'];
    $calories   = (int)$_POST['calories_per_session'];
    $notes      = trim($_POST['coach_notes']);

    if ($title !== '' && $weeks > 0 && $days >= 1 && $days <= 7 && $calories > 0) {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO workout_plans (title, category, difficulty_level, duration_weeks, days_per_week, calories_per_session, coach_notes)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, "sssiiis", $title, $category, $difficulty, $weeks, $days, $calories, $notes);
        mysqli_stmt_execute($stmt);
        $status_msg = 'Workout plan "' . htmlspecialchars($title) . '" added to the database.';
    } else {
        $status_msg = 'Error: Please provide valid duration, days per week (1-7), and calories (>0).';
    }
}

// 2. Handle Delete Workout Plan (GET delete_id)
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    $del_stmt = mysqli_prepare($conn, "DELETE FROM workout_plans WHERE plan_id = ?");
    mysqli_stmt_bind_param($del_stmt, "i", $delete_id);
    mysqli_stmt_execute($del_stmt);
    $status_msg = 'Workout plan #' . $delete_id . ' deleted from the database.';
}

include 'includes/header.php';

// 3. Query all workout plans with enrolled member counts
$plans_query = "
    SELECT wp.*, COUNT(we.enrollment_id) AS member_count
    FROM workout_plans wp
    LEFT JOIN workout_enrollments we ON wp.plan_id = we.plan_id
    GROUP BY wp.plan_id
    ORDER BY wp.plan_id DESC
";
$plans_result = mysqli_query($conn, $plans_query);

// 4. Query recent member enrollments
$enrollments_query = "
    SELECT we.*, wp.title AS plan_title
    FROM workout_enrollments we
    JOIN workout_plans wp ON we.plan_id = wp.plan_id
    ORDER BY we.enrolled_at DESC
";
$enrollments_result = mysqli_query($conn, $enrollments_query);
?>

  <main>
    <?php if ($status_msg !== '') : ?>
      <p class="status-banner"><?php echo $status_msg; ?></p>
    <?php endif; ?>

    <section>
      <h2>Add a New Workout Plan</h2>
      <form id="admin-plan-form" action="admin.php" method="post">
        <input type="hidden" name="action" value="create_plan">

        <label for="title">Plan Title</label>
        <input type="text" id="title" name="title" placeholder="e.g., 5K Speed Intervals" required>

        <label for="category">Category</label>
        <select id="category" name="category" required>
          <option value="Strength">Strength</option>
          <option value="Cardio">Cardio</option>
          <option value="HIIT">HIIT</option>
          <option value="Flexibility">Flexibility</option>
        </select>

        <label for="difficulty_level">Difficulty Level</label>
        <select id="difficulty_level" name="difficulty_level" required>
          <option value="Beginner">Beginner</option>
          <option value="Intermediate">Intermediate</option>
          <option value="Advanced">Advanced</option>
        </select>

        <label for="duration_weeks">Duration (Weeks)</label>
        <input type="number" id="duration_weeks" name="duration_weeks" min="1" max="52" required>

        <label for="days_per_week">Days per Week (1–7)</label>
        <input type="number" id="days_per_week" name="days_per_week" min="1" max="7" required>
        <p id="days-message" class="message" aria-live="polite"></p>

        <label for="calories_per_session">Target Calories per Session (kcal)</label>
        <input type="number" id="calories_per_session" name="calories_per_session" min="50" required>

        <label for="coach_notes">Coach Notes &amp; Exercise Breakdown</label>
        <textarea id="coach_notes" name="coach_notes" rows="3" required></textarea>

        <button type="submit">Save Workout Plan to Database</button>
      </form>
    </section>

    <section>
      <h2>Existing Workout Plans in Database</h2>
      <div class="table-scroll">
        <table>
          <caption>All Workout Plans (Connected to MySQL Database)</caption>
          <thead>
            <tr>
              <th scope="col">ID</th>
              <th scope="col">Title</th>
              <th scope="col">Category</th>
              <th scope="col">Difficulty</th>
              <th scope="col">Schedule</th>
              <th scope="col">Enrolled</th>
              <th scope="col">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = mysqli_fetch_assoc($plans_result)) : ?>
              <tr>
                <td>#<?php echo (int)$row['plan_id']; ?></td>
                <td><?php echo htmlspecialchars($row['title']); ?></td>
                <td><?php echo htmlspecialchars($row['category']); ?></td>
                <td><?php echo htmlspecialchars($row['difficulty_level']); ?></td>
                <td><?php echo (int)$row['duration_weeks']; ?> wks (<?php echo (int)$row['days_per_week']; ?> d/wk)</td>
                <td><?php echo (int)$row['member_count']; ?></td>
                <td>
                  <a href="admin.php?delete_id=<?php echo (int)$row['plan_id']; ?>"
                     onclick="return confirm('Delete this workout plan?');">Delete</a>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section>
      <h2>Enrolled Members</h2>
      <div class="table-scroll">
        <table>
          <caption>Member Enrollments Recorded from Front-End</caption>
          <thead>
            <tr>
              <th scope="col">Member Name</th>
              <th scope="col">Phone</th>
              <th scope="col">Workout Plan</th>
              <th scope="col">Fitness Goal</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($enr = mysqli_fetch_assoc($enrollments_result)) : ?>
              <tr>
                <td><?php echo htmlspecialchars($enr['first_name'] . ' ' . $enr['last_name']); ?></td>
                <td><?php echo htmlspecialchars($enr['phone']); ?></td>
                <td><?php echo htmlspecialchars($enr['plan_title']); ?></td>
                <td><?php echo htmlspecialchars($enr['fitness_goal']); ?></td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </section>
  </main>

<?php include 'includes/footer.php'; ?>
