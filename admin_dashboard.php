<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard - BookWise</title>
  <link rel="stylesheet" href="style.css">
  <style>
    body {
      margin: 0; font-family: 'Segoe UI', sans-serif;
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
      display: grid; grid-template-columns: repeat(auto-fit,minmax(250px,1fr));
      gap: 20px; padding: 120px 40px;
    }
    .card {
      background: rgba(255,255,255,0.08); backdrop-filter: blur(12px);
      padding: 30px; border-radius: 15px; text-align: center;
      box-shadow: 0 8px 25px rgba(0,0,0,0.5);
      transition: 0.3s;
    }
    .card:hover { transform: translateY(-5px); }
    .card h2 { margin-bottom: 15px; color:#00c6ff; }
    .card a {
      display:inline-block; margin-top:10px; padding:10px 20px;
      background:linear-gradient(45deg,#ff0080,#7928ca);
      color:white; border-radius:8px; text-decoration:none;
      transition:0.3s;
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

  <div class="dashboard">
    <div class="card">
      <h2>📅 Manage Bookings</h2>
      <a href="manage_bookings.php">Open</a>
    </div>
    <div class="card">
      <h2>👥 Manage Users</h2>
      <a href="manage_users.php">Open</a>
    </div>
    <div class="card">
      <h2>⚽ Manage Grounds</h2>
      <a href="manage_grounds.php">Open</a>
    </div>
  </div>
</body>
</html>
