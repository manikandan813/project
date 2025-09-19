<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

require 'db.php';

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_user'])) {
        $uid = intval($_POST['delete_user']);
        if ($uid !== $_SESSION['user_id']) { // Prevent self-delete
            $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
            $stmt->bind_param("i", $uid);
            $stmt->execute();
        }
    }
    if (isset($_POST['make_admin'])) {
        $uid = intval($_POST['make_admin']);
        $stmt = $conn->prepare("UPDATE users SET role='admin' WHERE id=?");
        $stmt->bind_param("i", $uid);
        $stmt->execute();
    }
    if (isset($_POST['make_user'])) {
        $uid = intval($_POST['make_user']);
        if ($uid !== $_SESSION['user_id']) { // Prevent self-demote
            $stmt = $conn->prepare("UPDATE users SET role='user' WHERE id=?");
            $stmt->bind_param("i", $uid);
            $stmt->execute();
        }
    }
}

// Fetch users and admins
$users = $conn->query("SELECT id, username, email, role FROM users WHERE role='user'");
$admins = $conn->query("SELECT id, username, email, role FROM users WHERE role='admin'");

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard - BookWise</title>
  <link rel="stylesheet" href="style.css">
  <style>
    body {
      margin: 0; 
      font-family: 'Segoe UI', sans-serif;
      background: linear-gradient(135deg, #141e30, #243b55);
      color: white;
    }
    .bg-video {
      position: fixed; top:0; left:0;
      width: 100%; height: 100%;
      object-fit: cover; z-index: -1;
      filter: brightness(0.4);
    }
    .navbar {
      display: flex; justify-content: space-between;
      align-items: center; padding: 20px 40px;
      background: rgba(0,0,0,0.6); backdrop-filter: blur(10px);
      position: fixed; top:0; width:100%; z-index:1000;
    }
    .navbar .logo { font-size: 24px; font-weight: bold; color: #00c6ff; }
    .navbar ul { list-style: none; display: flex; gap: 20px; }
    .navbar ul li a { color:white; text-decoration:none; transition:0.3s; }
    .navbar ul li a:hover { color:#00c6ff; }
    .dashboard {
      display: grid; 
      grid-template-columns: repeat(auto-fit,minmax(280px,1fr));
      gap: 25px; padding: 140px 40px;
    }
    .card {
      background: rgba(255,255,255,0.05); 
      backdrop-filter: blur(15px);
      padding: 35px; border-radius: 20px; text-align: center;
      box-shadow: 0 10px 30px rgba(0,0,0,0.6);
      transition: transform 0.3s, box-shadow 0.3s;
    }
    .card:hover { 
      transform: translateY(-8px); 
      box-shadow: 0 15px 40px rgba(0,0,0,0.7);
    }
    .card h2 { 
      margin-bottom: 20px; 
      color:#ff6ec7; 
      font-size: 22px;
    }
    .card a {
      display:inline-block; margin-top: 15px; padding:12px 25px;
      background: linear-gradient(45deg,#ff0080,#7928ca);
      color:white; border-radius:12px; text-decoration:none;
      font-weight: bold; transition:0.3s;
    }
    .card a:hover { opacity:0.9; }
  </style>
</head>
<body>
  <video autoplay muted loop class="bg-video">
    <source src="videos/admin.mp4" type="video/mp4">
  </video>

  <nav class="navbar">
    <div class="logo">⚙️ Admin Dashboard</div>
    <ul>
      <li><a href="admin_dashboard.php">Home</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </nav>

  <!-- User Management Section -->
  <div style="padding:40px;">
    <div class="card" style="margin-bottom:30px;">
      <h2>👥 All Users</h2>
      <table style="width:100%; background:rgba(255,255,255,0.07); border-radius:10px; color:white;">
        <thead>
          <tr style="background:rgba(0,198,255,0.15);">
            <th>ID</th>
            <th>Username</th>
            <th>Email</th>
            <th>Role</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php while($row = $users->fetch_assoc()): ?>
          <tr>
            <td><?= $row['id'] ?></td>
            <td><?= htmlspecialchars($row['username']) ?></td>
            <td><?= htmlspecialchars($row['email']) ?></td>
            <td><?= $row['role'] ?></td>
            <td>
              <form method="POST" style="display:inline;">
                <button type="submit" name="delete_user" value="<?= $row['id'] ?>" style="background:#ff0080;color:white;border:none;padding:7px 15px;border-radius:8px;cursor:pointer;">Delete</button>
              </form>
              <form method="POST" style="display:inline;">
                <button type="submit" name="make_admin" value="<?= $row['id'] ?>" style="background:#00c6ff;color:white;border:none;padding:7px 15px;border-radius:8px;cursor:pointer;">Make Admin</button>
              </form>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>

    <div class="card">
      <h2>🛡️ Admins</h2>
      <table style="width:100%; background:rgba(255,255,255,0.07); border-radius:10px; color:white;">
        <thead>
          <tr style="background:rgba(255,110,199,0.15);">
            <th>ID</th>
            <th>Username</th>
            <th>Email</th>
            <th>Role</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php while($row = $admins->fetch_assoc()): ?>
          <tr>
            <td><?= $row['id'] ?></td>
            <td><?= htmlspecialchars($row['username']) ?></td>
            <td><?= htmlspecialchars($row['email']) ?></td>
            <td><?= $row['role'] ?></td>
            <td>
              <?php if ($row['id'] != $_SESSION['user_id']): ?>
              <form method="POST" style="display:inline;">
                <button type="submit" name="make_user" value="<?= $row['id'] ?>" style="background:#7928ca;color:white;border:none;padding:7px 15px;border-radius:8px;cursor:pointer;">Set as User</button>
              </form>
              <form method="POST" style="display:inline;">
                <button type="submit" name="delete_user" value="<?= $row['id'] ?>" style="background:#ff0080;color:white;border:none;padding:7px 15px;border-radius:8px;cursor:pointer;">Delete</button>
              </form>
              <?php else: ?>
                <span style="color:#00c6ff;">(You)</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
