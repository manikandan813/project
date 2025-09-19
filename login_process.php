<?php
// login_process.php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: login.php'); exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

$stmt = $conn->prepare("SELECT id, username, email, password, role FROM users WHERE email=? LIMIT 1");
if (!$stmt) { die("SQL error (prepare): ".$conn->error); }
$stmt->bind_param("s", $email);
$stmt->execute();
$res = $stmt->get_result();

if ($user = $res->fetch_assoc()) {
  $ok = password_verify($password, $user['password']) || md5($password) === $user['password']; // supports old MD5 admin
  if ($ok) {
    session_regenerate_id(true);
    $_SESSION['user_id']  = (int)$user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role']     = $user['role'];

    if ($user['role'] === 'admin') {
      header("Location: admin_dashboard.php"); exit;
    } else {
      header("Location: dashboard.php"); exit;
    }
  }
}

$_SESSION['error'] = 'Invalid email or password';
header("Location: login.php"); 
exit;
