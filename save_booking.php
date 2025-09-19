<?php
session_start();
require 'db.php'; // Database connection

$user_id = $_SESSION['user_id'];
$ground = $_POST['ground'];
$date = $_POST['date'];
$time = $_POST['time'];

// Prevent duplicate booking
$check = mysqli_query($conn, "SELECT * FROM bookings WHERE date='$date' AND time='$time'");
if (mysqli_num_rows($check) > 0) {
    header("Location: book_ground.php?error=slot_taken");
    exit();
}

$stmt = $conn->prepare("INSERT INTO bookings (user_id, ground, date, time) VALUES (?, ?, ?, ?)");
$stmt->bind_param('isss', $user_id, $ground, $date, $time);
$stmt->execute();
$stmt->close();

header("Location: book_ground.php?success=1");
exit();
?>
