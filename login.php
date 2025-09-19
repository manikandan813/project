<?php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
        $user = $res->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin') {
                header("Location: admin_dashboard.php");
            } else {
                header("Location: dashboard.php");
            }
            exit();
        } else {
            $error = "❌ Invalid password!";
        }
    } else {
        $error = "❌ User not found!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login - BookWise</title>
<link rel="stylesheet" href="style.css">
<style>
html, body {
    height: 100%;
    margin: 0;
    padding: 0;
}
body {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    background: url('homephoto.jpg') no-repeat center center fixed;
    background-size: cover;
    font-family: 'Segoe UI', sans-serif;
}
.login-box {
    background: rgba(0, 0, 0, 0.75);
    backdrop-filter: blur(12px);
    padding: 40px;
    border-radius: 15px;
    width: 350px;
    max-width: 90%;
    text-align: center;
    color: white;
    box-shadow: 0 8px 25px rgba(0,0,0,0.5);
    animation: fadeIn 0.8s ease-in-out;
}
.login-box h2 {
    margin-bottom: 20px;
    font-size: 26px;
    color: #00c6ff;
}
.login-box input {
    width: 100%;
    padding: 12px;
    margin: 10px 0;
    border: none;
    border-radius: 8px;
    font-size: 15px;
    outline: none;
}
.login-box button {
    width: 100%;
    padding: 12px;
    margin-top: 15px;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: bold;
    background: linear-gradient(45deg, #ff0080, #7928ca);
    color: white;
    cursor: pointer;
    transition: 0.3s;
}
.login-box button:hover { opacity: 0.9; }
.error { color: #ff4d4d; margin-bottom: 10px; font-size: 14px; }
.register-link { margin-top: 15px; font-size: 14px; }
.register-link a { color: #00c6ff; text-decoration: none; }
.register-link a:hover { text-decoration: underline; }
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>
</head>
<body>
<div class="login-box">
    <h2>🔐 Login to BookWise</h2>
    <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>
    <form method="POST">
        <input type="email" name="email" placeholder="📧 Enter Email" required>
        <input type="password" name="password" placeholder="🔑 Enter Password" required>
        <button type="submit">Login</button>
    </form>
    <div class="register-link">
        Don’t have an account? <a href="register.php">Register</a>
    </div>
</div>
</body>
</html>
