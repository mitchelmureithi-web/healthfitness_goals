<?php
// Database connection file shared by both the Front-End and the Admin Panel
$db_host = 'localhost';
$db_user = 'root';
$db_pass = ''; // Default XAMPP MySQL password is empty
$db_name = 'health_fitness_db';

$conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}
mysqli_set_charset($conn, 'utf8mb4');
?>
