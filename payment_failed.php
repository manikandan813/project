<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

$error_code = $_GET['error_code'] ?? '';
$error_description = $_GET['error_description'] ?? 'Payment failed';

// Clear temp booking if exists
if (isset($_SESSION['temp_booking'])) {
    $temp_booking = $_SESSION['temp_booking'];
    unset($_SESSION['temp_booking']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Failed</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .failure-container {
            max-width: 600px;
            margin: 100px auto;
            padding: 40px;
            background: rgba(0,0,0,0.9);
            border-radius: 15px;
            text-align: center;
            color: white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        .failure-icon {
            font-size: 80px;
            color: #dc3545;
            margin-bottom: 20px;
        }
        .error-details {
            background: rgba(220, 53, 69, 0.1);
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            border-left: 4px solid #dc3545;
        }
        .btn {
            display: inline-block;
            padding: 12px 25px;
            margin: 10px;
            background: linear-gradient(45deg, #007bff, #00d4ff);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,123,255,0.3);
        }
        .retry-btn {
            background: linear-gradient(45deg, #28a745, #20c997);
        }
        .help-section {
            background: rgba(255,255,255,0.05);
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            text-align: left;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">❌ Payment Failed</div>
        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="book_ground.php">Book Ground</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </nav>

    <div class="failure-container">
        <div class="failure-icon">❌</div>
        <h1>Payment Failed!</h1>
        <p style="font-size: 18px; color: #dc3545; margin: 20px 0;">
            Unfortunately, your payment could not be processed.
        </p>

        <div class="error-details">
            <h3>❌ Error Details</h3>
            <p><strong>Error:</strong> <?= htmlspecialchars($error_description) ?></p>
            <?php if ($error_code): ?>
            <p><strong>Error Code:</strong> <?= htmlspecialchars($error_code) ?></p>
            <?php endif; ?>
        </div>

        <?php if (isset($temp_booking)): ?>
        <div class="help-section">
            <h3>📋 Your Booking Details</h3>
            <p><strong>Ground:</strong> <?= htmlspecialchars($temp_booking['ground_name'] ?? 'N/A') ?></p>
            <p><strong>Date:</strong> <?= htmlspecialchars($temp_booking['date'] ?? 'N/A') ?></p>
            <p><strong>Time:</strong> <?= htmlspecialchars($temp_booking['start_time'] ?? 'N/A') ?> - <?= htmlspecialchars($temp_booking['end_time'] ?? 'N/A') ?></p>
            <p><strong>Amount:</strong> ₹<?= number_format($temp_booking['amount'] ?? 0, 2) ?></p>
        </div>
        <?php endif; ?>

        <div class="help-section">
            <h3>🔧 What went wrong?</h3>
            <ul style="text-align: left; margin: 15px 0;">
                <li>📱 <strong>UPI/Google Pay:</strong> Check if your UPI app is updated and your account has sufficient balance</li>
                <li>💳 <strong>Card Payment:</strong> Verify card details, expiry date, and available balance</li>
                <li>🏦 <strong>Net Banking:</strong> Ensure your internet banking is active and you have sufficient funds</li>
                <li>📶 <strong>Network:</strong> Check your internet connection</li>
                <li>🔒 <strong>Security:</strong> Your bank may have declined the transaction for security reasons</li>
            </ul>
        </div>

        <div class="help-section">
            <h3>💡 What can you do?</h3>
            <ul style="text-align: left; margin: 15px 0;">
                <li>✅ Try a different payment method</li>
                <li>✅ Check your account balance</li>
                <li>✅ Contact your bank if needed</li>
                <li>✅ Try again after a few minutes</li>
            </ul>
        </div>

        <div style="margin-top: 30px;">
            <a href="book_ground.php" class="btn retry-btn">🔄 Try Again</a>
            <a href="dashboard.php" class="btn">🏠 Go to Dashboard</a>
            <a href="my_bookings.php" class="btn">📋 View My Bookings</a>
        </div>

        <div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid rgba(255,255,255,0.2); font-size: 12px; color: #999;">
            <p>💰 <strong>No money has been deducted from your account</strong></p>
            <p>🔒 All transactions are secured by Razorpay</p>
            <p>📞 Need help? Contact support: support@yourwebsite.com</p>
        </div>
    </div>

    <script>
        // Auto redirect offer after 15 seconds
        setTimeout(function() {
            if (confirm("Would you like to try booking again?")) {
                window.location.href = 'book_ground.php';
            }
        }, 15000);
    </script>
</body>
</html>
