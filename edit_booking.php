<?php
session_start();
require 'db.php';

// ✅ Check if user is logged in
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// ✅ Fetch booking to edit
$stmt = $conn->prepare("SELECT * FROM bookings WHERE id=? AND user_id=?");
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if (!$booking) {
    echo "❌ Booking not found!";
    exit();
}

// ✅ Fetch available grounds
$grounds = $conn->query("SELECT * FROM grounds");

// ✅ Handle form update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ground_id = $_POST['ground_id'];
    $date = $_POST['date'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];

    $update = $conn->prepare("UPDATE bookings SET ground_id=?, date=?, start_time=?, end_time=?, status='Pending' WHERE id=? AND user_id=?");
    $update->bind_param("isssii", $ground_id, $date, $start_time, $end_time, $id, $user_id);

    if ($update->execute()) {
        header("Location: my_bookings.php");
        exit();
    } else {
        echo "❌ Error updating booking!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Booking</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .form-box {
      max-width: 500px;
      margin: 80px auto;
      padding: 25px;
      background: rgba(0,0,0,0.8);
      color: white;
      border-radius: 12px;
      text-align: center;
    }
    .form-box input, .form-box select, .form-box button {
      width: 100%;
      padding: 12px;
      margin: 8px 0;
      border-radius: 8px;
      border: none;
      font-size: 16px;
    }
    .form-box button {
      background: linear-gradient(45deg, #ff0080, #7928ca);
      color: white;
      cursor: pointer;
    }
    .form-box button:hover {
      opacity: 0.9;
    }
  </style>
</head>
<body>
  <nav class="navbar">
    <div class="logo">✏️ Edit Booking</div>
    <ul>
      <li><a href="dashboard.php">Dashboard</a></li>
      <li><a href="my_bookings.php">My Bookings</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </nav>

  <div class="form-box">
    <h2>Edit Your Booking</h2>
    <form method="POST">

      <!-- Ground Dropdown -->
      <select name="ground_id" required>
        <option value="">-- Select Ground --</option>
        <?php while($g = $grounds->fetch_assoc()): ?>
          <option value="<?= $g['id'] ?>" <?= ($g['id']==$booking['ground_id']) ? "selected" : "" ?>>
            <?= htmlspecialchars($g['name']) ?> (<?= htmlspecialchars($g['sport']) ?>)
          </option>
        <?php endwhile; ?>
      </select>

      <!-- Date Picker -->
      <input type="date" name="date" value="<?= $booking['date'] ?>" required min="<?= date('Y-m-d') ?>">

      <!-- Time Slots -->
      <label style="float:left;margin-top:10px;">Start Time:</label>
      <input type="time" name="start_time" value="<?= $booking['start_time'] ?>" required>

      <label style="float:left;margin-top:10px;">End Time:</label>
      <input type="time" name="end_time" value="<?= $booking['end_time'] ?>" required>

      <button type="submit">Update Booking</button>
    </form>
  </div>
</body>
</html>
