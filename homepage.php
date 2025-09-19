<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>🏏 BookWise | Sports & Games Booking</title>
  <link rel="stylesheet" href="style.css">
  <style>
    body {
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', sans-serif;
      background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
      color: white;
    }

    .bg-video {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      object-fit: cover;
      z-index: -1;
      filter: brightness(0.5);
    }

    .navbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 20px 40px;
      background: rgba(0, 0, 0, 0.6);
      backdrop-filter: blur(10px);
      position: fixed;
      top: 0;
      width: 100%;
      z-index: 1000;
    }

    .navbar .logo {
      font-size: 26px;
      font-weight: bold;
      color: #00c6ff;
    }

    .navbar ul {
      list-style: none;
      display: flex;
      gap: 25px;
    }

    .navbar ul li a {
      text-decoration: none;
      color: white;
      font-weight: 500;
      transition: 0.3s;
    }

    .navbar ul li a:hover {
      color: #00c6ff;
    }

    .hero {
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      height: 100vh;
      text-align: center;
      padding: 20px;
    }

    .hero h1 {
      font-size: 3rem;
      margin-bottom: 15px;
      color: #fff;
      text-shadow: 2px 2px 8px rgba(0, 0, 0, 0.7);
    }

    .hero p {
      font-size: 1.2rem;
      margin-bottom: 30px;
      color: #e0e0e0;
    }

    .hero .btn {
      padding: 12px 30px;
      background: linear-gradient(45deg, #ff0080, #7928ca);
      color: white;
      border: none;
      border-radius: 8px;
      font-size: 16px;
      font-weight: bold;
      cursor: pointer;
      text-decoration: none;
      transition: 0.3s;
    }

    .hero .btn:hover {
      opacity: 0.9;
    }

    section {
      padding: 80px 20px;
      text-align: center;
    }

    .content-box {
      max-width: 900px;
      margin: auto;
      background: rgba(255, 255, 255, 0.08);
      backdrop-filter: blur(12px);
      padding: 40px;
      border-radius: 15px;
      color: white;
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.5);
      margin-bottom: 50px;
    }

    h2 {
      color: #00c6ff;
      margin-bottom: 20px;
    }

    ul {
      list-style: none;
      padding: 0;
    }

    ul li {
      margin-bottom: 10px;
    }

    .facility-img {
      width: 100%;
      max-width: 300px;
      border-radius: 15px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.5);
      margin-bottom: 15px;
    }

    .ground-gallery {
      display: flex;
      justify-content: center;
      flex-wrap: wrap;
      gap: 25px;
      margin-top: 30px;
    }

    .ground-gallery img {
      width: 300px;
      height: 200px;
      object-fit: cover;
      border-radius: 12px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.5);
      transition: transform 0.3s;
    }

    .ground-gallery img:hover {
      transform: scale(1.05);
    }

    footer {
      background: rgba(0, 0, 0, 0.7);
      padding: 20px;
      text-align: center;
      color: #aaa;
    }
  </style>
</head>

<body>
  <video autoplay muted loop class="bg-video">
    <source src="video1.mp4" type="video/mp4">
    Your browser does not support the video tag.
  </video>

  <!-- Navbar -->
  <nav class="navbar">
    <div class="logo">🏏 BookWise</div>
    <ul>
      <li><a href="#home">Home</a></li>
      <li><a href="#about">About</a></li>
      <li><a href="#features">Features</a></li>
      <li><a href="#facilities">Facilities</a></li>
      <li><a href="#gallery">Ground Photos</a></li>
      <li><a href="#payment">Payment</a></li>
      <li><a href="login.php">Login</a></li>
      <li><a href="register.php">Register</a></li>
    </ul>
  </nav>

  <!-- Hero -->
  <section class="hero" id="home">
    <h1>🎮 Welcome to BookWise</h1>
    <p>⚽ Book Football, 🏸 Badminton, 🎾 Tennis, and more — anytime, anywhere!</p>
    <?php if (!isset($_SESSION['role'])): ?>
      <a href="login.php" class="btn">🔐 Login to Book</a>
    <?php else: ?>
      <a href="<?= $_SESSION['role']==='admin' ? 'admin_dashboard.php' : 'dashboard.php' ?>" class="btn">Go to Dashboard</a>
    <?php endif; ?>
  </section>

  <!-- About -->
  <section id="about">
    <div class="content-box">
      <h2>ℹ️ About Us</h2>
      <p>We connect sports lovers with playgrounds and arenas at the click of a button. Whether it’s Football, Badminton, or Tennis — BookWise makes booking simple, fast, and fun.</p>
    </div>
  </section>

  <!-- Features -->
  <section id="features">
    <div class="content-box">
      <h2>🚀 Features</h2>
      <ul>
        <li>✔️ Easy online booking</li>
        <li>✔️ Real-time availability</li>
        <li>✔️ User & Admin dashboards</li>
        <li>✔️ Secure login system</li>
        <li>✔️ Mobile-friendly design</li>
      </ul>
    </div>
  </section>

  <!-- Facilities -->
  <section id="facilities">
    <div class="content-box">
      <h2>🏟️ Our Facilities</h2>

      <div>
        <img src="images/cricket_ground.jpg" alt="Cricket Ground" class="facility-img">
        <h3>🏏 Cricket Grounds</h3>
        <p>Spacious and well-maintained cricket pitches with proper floodlights and seating for players and spectators.</p>
      </div>

      <div>
        <img src="images/football_ground.jpg" alt="Football Ground" class="facility-img">
        <h3>⚽ Football Grounds</h3>
        <p>High-quality football fields designed for both amateur and professional matches, equipped with proper goalposts and turf maintenance.</p>
      </div>

      <div>
        <img src="images/tennis_court.jpg" alt="Tennis Court" class="facility-img">
        <h3>🎾 Tennis Courts</h3>
        <p>Modern synthetic and clay tennis courts available for practice or competitive matches, supported by professional-grade net systems and seating.</p>
      </div>
    </div>
  </section>

  <!-- Ground Photos Gallery -->
  <section id="gallery">
    <div class="content-box">
      <h2>📸 Ground Photos</h2>
      <div class="ground-gallery">
        <img src="images/gallery_football.jpg" alt="Football Ground Photo">
        <img src="cricket2.jpg" alt="Cricket Ground Photo">
        <img src="images/gallery_tennis.jpg" alt="Tennis Ground Photo">
      </div>
    </div>
  </section>

  <!-- Payment Process -->
  <section id="payment">
    <div class="content-box">
      <h2>💳 Payment Process</h2>
      <ul>
        <li>1️⃣ Choose your sport & time slot.</li>
        <li>2️⃣ Confirm the booking details.</li>
        <li>3️⃣ Pay securely via integrated payment gateway.</li>
        <li>4️⃣ Receive instant confirmation with booking receipt.</li>
        <li>5️⃣ Enjoy your game hassle-free!</li>
      </ul>
    </div>
  </section>

  <!-- Footer -->
  <footer>
    <p>© 2025 BookWise — Sports & Games Booking | Made with ❤️</p>
  </footer>
</body>

</html>
