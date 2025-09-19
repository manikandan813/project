<?php
session_start();
require 'db.php';

// ✅ Allow only Admins
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// ✅ Handle Approve / Reject / Delete actions
if (isset($_GET['action'], $_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];

    if ($action === "approve") {
        $conn->query("UPDATE bookings SET status='approved' WHERE id=$id");
    } elseif ($action === "reject") {
        $conn->query("UPDATE bookings SET status='rejected' WHERE id=$id");
    } elseif ($action === "delete") {
        $conn->query("DELETE FROM bookings WHERE id=$id");
    }

    header("Location: manage_bookings.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'], $_POST['cancel_message'])) {
    $id = (int)$_POST['cancel_id'];
    $msg = trim($_POST['cancel_message']);
    if ($msg !== '') {
        $stmt = $conn->prepare("UPDATE bookings SET status='cancelled', notification=? WHERE id=?");
        $stmt->bind_param("si", $msg, $id);
        $stmt->execute();
    }
    header("Location: manage_bookings.php");
    exit();
}

// ✅ Fetch all bookings with user & ground names
$sql = "
    SELECT b.id, u.username, u.email, g.name AS ground, g.sport, 
           b.date, b.start_time, b.end_time, b.status,b.payment_id,b.amount
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN grounds g ON b.ground_id = g.id
    ORDER BY b.date DESC, b.start_time ASC
";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage Bookings - Admin</title>
  <link rel="stylesheet" href="style.css">
  <style>
    body { background: #001f3f; color: white; }
    .table-box {
      max-width: 1000px;
      margin: 50px auto;
      background: rgba(0,0,0,0.8);
      padding: 20px;
      border-radius: 12px;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 10px;
      background: white;
      color: black;
    }
    th, td {
      border: 1px solid #444;
      padding: 10px;
      text-align: center;
    }
    th {
      background: #004aad;
      color: white;
    }
    .btn {
      padding: 6px 12px;
      border-radius: 6px;
      text-decoration: none;
      font-weight: bold;
      color: white;
    }
    .approve { background: green; }
    .reject { background: red; }
    .delete { background: gray; }
    .approve:hover { opacity: 0.8; }
    .reject:hover { opacity: 0.8; }
    .delete:hover { opacity: 0.8; }
    h2 { text-align: center; margin-bottom: 15px; }
  </style>
</head>
<body>
  <nav class="navbar">
    <div class="logo">📋 Manage Bookings</div>
    <ul>
      <li><a href="admin_dashboard.php">Dashboard</a></li>
      <li><a href="manage_users.php">Manage Users</a></li>
      <li><a href="manage_grounds.php">Manage Grounds</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </nav>

  <div class="table-box">
    <h2>📅 All Ground Bookings</h2>
    <table>
      <tr>
        <th>ID</th>
        <th>User</th>
        <th>Email</th>
        <th>Ground</th>
        <th>Sport</th>
        <th>Date</th>
        <th>Time</th>
        <th>Status</th>
        <th>Payment ID</th>
        <th>Amount</th>
        <th>Action</th>
      </tr>
      <?php while($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= $row['id'] ?></td>
          <td><?= htmlspecialchars($row['username']) ?></td>
          <td><?= htmlspecialchars($row['email']) ?></td>
          <td><?= htmlspecialchars($row['ground']) ?></td>
          <td><?= htmlspecialchars($row['sport']) ?></td>
          
          <td><?= $row['date'] ?></td>
          <td><?= date("h:i A", strtotime($row['start_time'])) ?> - <?= date("h:i A", strtotime($row['end_time'])) ?></td>
          <td><?= ucfirst($row['status']) ?></td>
          <td><?= htmlspecialchars($row['payment_id']) ?></td>
          <td><?= htmlspecialchars($row['amount']) ?></td>
          <td>
            <?php if ($row['status'] === 'pending'): ?>
              <a href="?action=approve&id=<?= $row['id'] ?>" class="btn approve">Approve</a>
              <a href="?action=reject&id=<?= $row['id'] ?>" class="btn reject">Reject</a>
            <?php elseif ($row['status'] === 'approved'): ?>
              <form method="POST" style="margin-top:5px;display:inline-block;">
                <input type="hidden" name="cancel_id" value="<?= $row['id'] ?>">
                <input type="text" name="cancel_message" id="cancelMsg<?= $row['id'] ?>" placeholder="Cancel reason..." required style="padding:5px;border-radius:6px;border:1px solid #ccc;width:120px;">
                <button type="submit" class="btn reject" id="cancelBtn<?= $row['id'] ?>" disabled>Cancel</button>
              </form>
              <script>
                // Enable cancel button only if text is entered
                document.getElementById('cancelMsg<?= $row['id'] ?>').addEventListener('input', function() {
                  document.getElementById('cancelBtn<?= $row['id'] ?>').disabled = this.value.trim() === '';
                });
              </script>
            <?php endif; ?>
            <a href="?action=delete&id=<?= $row['id'] ?>" class="btn delete" onclick="return confirm('Delete this booking?');">Delete</a>
          </td>
        </tr>
      <?php endwhile; ?>
    </table>
  </div>
</body>
</html>
