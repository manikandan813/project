<?php
session_start();
require 'db.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch bookings
$sql = "SELECT b.id, g.name AS ground_name, b.date, b.start_time, b.end_time, b.status
        FROM bookings b
        JOIN grounds g ON b.ground_id = g.id
        WHERE b.user_id = ?
        ORDER BY b.date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>My Bookings - BookWise</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <nav class="navbar">
    <div class="logo">📅 My Bookings</div>
    <ul>
      <li><a href="dashboard.php">Dashboard</a></li>
      <li><a href="book_ground.php">Book Ground</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </nav>

  <div class="table-box">
    <h2>Your Bookings</h2>
    <table>
      <tr>
        <th>ID</th>
        <th>Ground</th>
        <th>Date</th>
        <th>Time</th>
        <th>Status</th>
        <th>Action</th>
      </tr>
      <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= $row['id'] ?></td>
            <td><?= htmlspecialchars($row['ground_name']) ?></td>
            <td><?= date("d M Y", strtotime($row['date'])) ?></td>
            <td>
              <?= date("h:i A", strtotime($row['start_time'])) ?> - 
              <?= date("h:i A", strtotime($row['end_time'])) ?>
            </td>
            <td><?= htmlspecialchars($row['status']) ?></td>
            <td>
              <a class="btn" href="edit_booking.php?id=<?= $row['id'] ?>">Edit</a>
              <a class="btn" href="cancel_booking.php?id=<?= $row['id'] ?>" onclick="return confirm('Cancel this booking?');">Cancel</a>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr><td colspan="6">No bookings found.</td></tr>
      <?php endif; ?>
    </table>
  </div>
</body>
</html>
