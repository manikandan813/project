<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (isset($_GET['id'])) {
    $booking_id = (int)$_GET['id'];
    $user_id = $_SESSION['user_id'];

    // ✅ Cancel only if it's user’s booking & still pending
    $stmt = $conn->prepare("UPDATE bookings SET status='cancelled' WHERE id=? AND user_id=? AND status='pending'");
    $stmt->bind_param("ii", $booking_id, $user_id);
    $stmt->execute();

    header("Location: my_bookings.php");
    exit;
} else {
    header("Location: my_bookings.php");
    exit;
}
?>
