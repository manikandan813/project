<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>User Dashboard - BookWise</title>
  <link rel="stylesheet" href="style.css">
  <style>
    body {
      margin: 0;
      font-family: 'Segoe UI', sans-serif;
      background: linear-gradient(135deg, #000428, #004e92);
      color: white;
    }
    .bg-video {
      position: fixed;
      top:0; left:0;
      width:100%; height:100%;
      object-fit:cover;
      z-index:-1;
      filter: brightness(0.4);
    }
    .navbar {
      display:flex;
      justify-content:space-between;
      align-items:center;
      padding:20px 40px;
      background:rgba(0,0,0,0.6);
      backdrop-filter:blur(10px);
      position:fixed;
      top:0;
      width:100%;
      z-index:1000;
    }
    .navbar .logo {
      font-size:24px;
      font-weight:bold;
      color:#00c6ff;
    }
    .navbar ul {
      list-style:none;
      display:flex;
      gap:20px;
    }
    .navbar ul li a {
      color:white;
      text-decoration:none;
      transition:0.3s;
    }
    .navbar ul li a:hover {
      color:#00c6ff;
    }
    .dashboard {
      display:grid;
      grid-template-columns:repeat(auto-fit,minmax(250px,1fr));
      gap:20px;
      padding:120px 40px;
    }
    .card {
      background:rgba(255,255,255,0.08);
      backdrop-filter:blur(12px);
      padding:30px;
      border-radius:15px;
      text-align:center;
      box-shadow:0 8px 25px rgba(0,0,0,0.5);
      transition:0.3s;
    }
    .card:hover {
      transform:translateY(-5px);
    }
    .card h2 {
      margin-bottom:15px;
      color:#00c6ff;
    }
    .card a {
      display:inline-block;
      margin-top:10px;
      padding:10px 20px;
      background:linear-gradient(45deg,#36d1dc,#5b86e5);
      color:white;
      border-radius:8px;
      text-decoration:none;
      transition:0.3s;
    }
    .card a:hover {
      opacity:0.9;
    }

    /* Toast Notification */
    #toast {
      visibility: hidden;
      min-width: 320px;
      max-width: 450px;
      background-color: #198754;
      color: white;
      text-align: center;
      border-radius: 8px;
      padding: 16px 20px;
      position: fixed;
      top: 30px;
      right: 30px;
      z-index: 1000;
      font-size: 1rem;
      box-shadow: 0 4px 12px rgba(0,0,0,0.2);
      transform: translateY(-50px);
      opacity: 0;
      transition: opacity 0.5s, transform 0.5s;
    }

    #toast.show {
      visibility: visible;
      opacity: 1;
      transform: translateY(0);
    }
  </style>
</head>
<body>

  <video autoplay muted loop class="bg-video">
    <source src="videos/user.mp4" type="video/mp4">
  </video>

  <nav class="navbar">
    <div class="logo">🎮 User Dashboard</div>
    <ul>
      <li><a href="homepage.php">Home</a></li>
            <li><a href="notifications.php">Notifications</a></li>

      <li><a href="logout.php">Logout</a></li>
    </ul>
  </nav>

  <div class="dashboard">
    <div class="card">
      <h2>📅 Book a Ground</h2>
      <a href="book_ground.php">Book Now</a>
    </div>

    <div class="card">
      <h2>📖 My Bookings</h2>
      <a href="my_bookings.php">View</a>
    </div>

    <div class="card">
      <h2>🔓 Logout</h2>
      <a href="logout.php">Sign Out</a>
    </div>
  </div>

  <!-- Toast Notification (Optional: shows after successful booking) -->
  <div id="toast">✅ Booking Successful!</div>

  <script>
    // Show toast after successful booking
    <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
      document.addEventListener('DOMContentLoaded', () => {
        const toast = document.getElementById('toast');
        toast.textContent = `✅ Booking Successful!`;
        toast.classList.add('show');
        setTimeout(() => {
          toast.classList.remove('show');
        }, 3500);
      });
    <?php endif; ?>
  </script>

</body>
</html>
