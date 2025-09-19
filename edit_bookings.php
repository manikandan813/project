<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// ✅ Fetch bookings with ground details
$stmt = $conn->prepare("SELECT b.id, g.name AS ground_name, g.sport, b.date, b.start_time, b.end_time, b.status 
                        FROM bookings b
                        JOIN grounds g ON b.ground_id = g.id
                        WHERE b.user_id=? 
                        ORDER BY b.date DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>My Bookings</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <nav class="navbar">
    <div class="logo">📖 My Bookings</div>
    <ul>
      <li><a href="dashboard.php">Dashboard</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </nav>

  <div class="table-box">
    <h2 style="color:white;">Your Bookings</h2>
    <table>
      <tr>
        <th>ID</th>
        <th>Ground</th>
        <th>Sport</th>
        <th>Date</th>
        <th>Time</th>
        <th>Status</th>
        <th>Action</th>
      </tr>
      <?php while($b=$res->fetch_assoc()): ?>
      <tr>
        <td><?= $b['id'] ?></td>
        <td><?= htmlspecialchars($b['ground_name']) ?></td>
        <td><?= htmlspecialchars($b['sport']) ?></td>
        <td><?= $b['date'] ?></td>
        <td><?= date("h:i A", strtotime($b['start_time'])) ?> - <?= date("h:i A", strtotime($b['end_time'])) ?></td>
        <td><?= $b['status'] ?></td>
        <td>
          <a href="edit_booking.php?id=<?= $b['id'] ?>" class="btn">✏️ Edit</a>
          <a href="my_bookings.php?delete=<?= $b['id'] ?>" class="btn" onclick="return confirm('Cancel this booking?')">❌ Cancel</a>
        </td>
      </tr>
      <?php endwhile; ?>
    </table>
  </div>
</body>
</html>
