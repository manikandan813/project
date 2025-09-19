<?php
session_start();
require 'db.php';

// ✅ Only admin can access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// ✅ Add new ground
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'])) {
    $name = trim($_POST['name']);
    $sport = trim($_POST['sport']);
    if ($name !== "" && $sport !== "") {
        $stmt = $conn->prepare("INSERT INTO grounds (name, sport) VALUES (?, ?)");
        $stmt->bind_param("ss", $name, $sport);
        $stmt->execute();
        header("Location: manage_grounds.php");
        exit();
    }
}

// ✅ Delete ground
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM grounds WHERE id=$id");
    header("Location: manage_grounds.php");
    exit();
}

// ✅ Fetch all grounds
$result = $conn->query("SELECT id, name, sport FROM grounds ORDER BY id ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage Grounds - Admin</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .form-box, .table-box {
      max-width: 1000px;
      margin: 40px auto;
      padding: 20px;
      background: rgba(0,0,0,0.85);
      border-radius: 12px;
      color: white;
    }
    form input, form select, form button {
      padding: 10px;
      margin: 8px 0;
      width: 100%;
      border: none;
      border-radius: 6px;
      font-size: 14px;
    }
    form input, form select {
      background: #222;
      color: white;
    }
    form button {
      background: #00c6ff;
      color: white;
      cursor: pointer;
      font-weight: bold;
    }
    form button:hover {
      background: #0099cc;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 15px;
    }
    table th, table td {
      padding: 12px;
      border: 1px solid #555;
      text-align: center;
    }
    table th {
      background: linear-gradient(45deg, #28a745, #00c851);
      color: white;
    }
    .btn {
      padding: 6px 12px;
      border-radius: 6px;
      font-size: 13px;
      text-decoration: none;
      margin: 2px;
      display: inline-block;
    }
    .btn-delete { background: #dc3545; color: white; }
    .btn-delete:hover { background: #a71d2a; }
  </style>
</head>
<body>
  <nav class="navbar">
    <div class="logo">⚽ Admin - Manage Grounds</div>
    <ul>
      <li><a href="admin_dashboard.php">Dashboard</a></li>
      <li><a href="manage_bookings.php">Bookings</a></li>
      <li><a href="manage_users.php">Users</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </nav>

  <!-- Add Ground Form -->
  <div class="form-box">
    <h2>Add New Ground</h2>
    <form method="POST">
      <input type="text" name="name" placeholder="Ground Name (e.g., Chennai Stadium)" required>
      <select name="sport" required>
        <option value="">Select Sport</option>
        <option value="Football">⚽ Football</option>
        <option value="Badminton">🏸 Badminton</option>
        <option value="Cricket">🏏 Cricket</option>
        <option value="Tennis">🎾 Tennis</option>
        <option value="Hockey">🏑 Hockey</option>
      </select>
      <button type="submit">➕ Add Ground</button>
    </form>
  </div>

  <!-- Grounds Table -->
  <div class="table-box">
    <h2>Available Grounds</h2>
    <table>
      <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Sport</th>
        <th>Actions</th>
      </tr>
      <?php if ($result && $result->num_rows > 0): ?>
        <?php while($g = $result->fetch_assoc()): ?>
          <tr>
            <td><?= $g['id'] ?></td>
            <td><?= htmlspecialchars($g['name']) ?></td>
            <td><?= htmlspecialchars($g['sport']) ?></td>
            <td>
              <a class="btn btn-delete" href="manage_grounds.php?delete=<?= $g['id'] ?>" onclick="return confirm('Delete this ground?');">Delete</a>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr><td colspan="4">No grounds found.</td></tr>
      <?php endif; ?>
    </table>
  </div>
</body>
</html>
