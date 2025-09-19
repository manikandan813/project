<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}
require 'db.php';

$user_id = $_SESSION['user_id'];

// Fetch cancelled bookings with notification, newest first
$sql = "SELECT b.id, g.name AS ground, b.date, b.start_time, b.end_time, b.notification, b.status
        FROM bookings b
        JOIN grounds g ON b.ground_id = g.id
        WHERE b.user_id=? AND b.notification IS NOT NULL AND b.notification != ''
        ORDER BY b.id DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Notifications - BookWise</title>
  <link rel="stylesheet" href="style.css">
  <style>
    body {
      background: linear-gradient(135deg, #000428, #004e92);
      color: white;
      font-family: 'Segoe UI', sans-serif;
      margin: 0;
    }
    .navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 20px 40px;
      background: rgba(0,0,0,0.6);
      backdrop-filter: blur(10px);
      position: fixed;
      top: 0;
      width: 100%;
      z-index: 1000;
    }
    .navbar .logo {
      font-size: 24px;
      font-weight: bold;
      color: #00c6ff;
    }
    .navbar ul {
      list-style: none;
      display: flex;
      gap: 20px;
    }
    .navbar ul li a {
      color: white;
      text-decoration: none;
      transition: 0.3s;
    }
    .navbar ul li a:hover {
      color: #00c6ff;
    }
    .container {
      max-width: 700px;
      margin: 100px auto 0;
      padding: 24px;
    }
    .notification {
      background: rgba(220,53,69,0.13);
      border-left: 6px solid #dc3545;
      border-radius: 10px;
      margin-bottom: 22px;
      padding: 18px 22px;
      box-shadow: 0 2px 10px rgba(220,53,69,0.09);
      color: #dc3545;
      font-size: 1.08rem;
      position: relative;
      animation: fadeIn 0.7s;
    }
    .notification .details {
      color: #333;
      font-size: 0.98rem;
      margin-top: 8px;
      background: #fff3f3;
      border-radius: 6px;
      padding: 7px 12px;
      display: inline-block;
    }
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(-20px);}
      to { opacity: 1; transform: translateY(0);}
    }
  </style>
</head>
<body>
  <nav class="navbar">
    <div class="logo">🔔 Notifications</div>
    <ul>
      <li><a href="dashboard.php">Dashboard</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </nav>
  <div class="container">
    <h2 style="color:#dc3545;text-align:center;margin-bottom:28px;">Your Notifications</h2>
    <?php if ($res->num_rows > 0): ?>
      <?php while($row = $res->fetch_assoc()): ?>
        <div class="notification">
          <strong>❌ <?= htmlspecialchars($row['notification']) ?></strong>
          <div class="details">
            <b>Booking #<?= $row['id'] ?></b> |
            <b>Ground:</b> <?= htmlspecialchars($row['ground']) ?> |
            <b>Date:</b> <?= htmlspecialchars($row['date']) ?> |
            <b>Time:</b> <?= date("h:i A", strtotime($row['start_time'])) ?> - <?= date("h:i A", strtotime($row['end_time'])) ?> |
            <b>Status:</b> <?= ucfirst($row['status']) ?>
          </div>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <p style="text-align:center;color:#dc3545;font-size:1.1rem;">No notifications yet.</p>
    <?php endif; ?>
  </div>
</body>
</html>