<?php
session_start();
require 'db.php';

// Check if user is logged in
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$payment_id = $_GET['payment_id'] ?? '';
$booking_id = $_GET['booking_id'] ?? '';
$booking_details = null;

// Fetch booking details based on payment_id or booking_id
if ($payment_id) {
    $stmt = $conn->prepare("
        SELECT b.*, g.name as ground_name, g.sport, g.location, u.username, u.email
        FROM bookings b 
        JOIN grounds g ON b.ground_id = g.id 
        JOIN users u ON b.user_id = u.id 
        WHERE b.payment_id = ? AND b.user_id = ?
        ORDER BY b.id DESC LIMIT 1
    ");
    $stmt->bind_param("si", $payment_id, $user_id);
    $stmt->execute();
    $booking_details = $stmt->get_result()->fetch_assoc();
} elseif ($booking_id) {
    $stmt = $conn->prepare("
        SELECT b.*, g.name as ground_name, g.sport, g.location, u.username, u.email
        FROM bookings b 
        JOIN grounds g ON b.ground_id = g.id 
        JOIN users u ON b.user_id = u.id 
        WHERE b.id = ? AND b.user_id = ?
    ");
    $stmt->bind_param("ii", $booking_id, $user_id);
    $stmt->execute();
    $booking_details = $stmt->get_result()->fetch_assoc();
} else {
    // If no specific booking, get the latest successful booking
    $stmt = $conn->prepare("
        SELECT b.*, g.name as ground_name, g.sport, g.location, u.username, u.email
        FROM bookings b 
        JOIN grounds g ON b.ground_id = g.id 
        JOIN users u ON b.user_id = u.id 
        WHERE b.user_id = ? AND b.status IN ('Approved', 'Pending') 
        ORDER BY b.id DESC LIMIT 1
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $booking_details = $stmt->get_result()->fetch_assoc();
}

// Calculate duration if booking details exist
$duration_hours = 0;
if ($booking_details) {
    $start_time = strtotime($booking_details['start_time']);
    $end_time = strtotime($booking_details['end_time']);
    $duration_hours = ($end_time - $start_time) / 3600;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Success - Ground Booking</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: Arial, sans-serif;
        }
        
        .success-container {
            max-width: 700px;
            margin: 50px auto;
            padding: 40px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            text-align: center;
            color: #333;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
        }
        
        .success-icon {
            font-size: 100px;
            color: #28a745;
            margin-bottom: 20px;
            animation: bounce 2s infinite;
        }
        
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0);
            }
            40% {
                transform: translateY(-10px);
            }
            60% {
                transform: translateY(-5px);
            }
        }
        
        .success-title {
            color: #28a745;
            font-size: 2.5em;
            margin-bottom: 10px;
            font-weight: bold;
        }
        
        .success-subtitle {
            font-size: 18px;
            color: #666;
            margin-bottom: 30px;
        }
        
        .booking-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 30px;
            border-radius: 15px;
            margin: 30px 0;
            color: white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .booking-card h3 {
            margin-bottom: 25px;
            font-size: 24px;
            border-bottom: 2px solid rgba(255,255,255,0.3);
            padding-bottom: 10px;
        }
        
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .detail-item {
            background: rgba(255,255,255,0.1);
            padding: 15px;
            border-radius: 10px;
            border-left: 4px solid #ffd700;
        }
        
        .detail-label {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.8;
            margin-bottom: 5px;
        }
        
        .detail-value {
            font-size: 16px;
            font-weight: bold;
        }
        
        .amount-highlight {
            font-size: 24px !important;
            color: #ffd700 !important;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }
        
        .action-buttons {
            margin-top: 40px;
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            justify-content: center;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 25px;
            text-decoration: none;
            border-radius: 25px;
            font-weight: bold;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn-primary {
            background: linear-gradient(45deg, #007bff, #00d4ff);
            color: white;
        }
        
        .btn-success {
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
        }
        
        .btn-info {
            background: linear-gradient(45deg, #17a2b8, #6f42c1);
            color: white;
        }
        
        .btn-secondary {
            background: linear-gradient(45deg, #6c757d, #495057);
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }
        
        .receipt-section {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
            margin: 30px 0;
            border: 2px dashed #dee2e6;
        }
        
        .receipt-header {
            text-align: center;
            margin-bottom: 20px;
            color: #495057;
        }
        
        .receipt-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        .receipt-table th,
        .receipt-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }
        
        .receipt-table th {
            background-color: #e9ecef;
            font-weight: bold;
            color: #495057;
        }
        
        .total-row {
            font-weight: bold;
            font-size: 16px;
            background-color: #e7f3ff !important;
        }
        
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .status-approved {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .footer-info {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #e9ecef;
            font-size: 12px;
            color: #6c757d;
            line-height: 1.6;
        }
        
        .qr-code {
            width: 100px;
            height: 100px;
            margin: 20px auto;
            background: #f8f9fa;
            border: 2px solid #dee2e6;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            color: #6c757d;
        }
        
        @media (max-width: 768px) {
            .success-container {
                margin: 20px;
                padding: 20px;
            }
            
            .detail-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
                max-width: 250px;
            }
        }
        
        @media print {
            .navbar, .action-buttons, .footer-info {
                display: none;
            }
            
            .success-container {
                box-shadow: none;
                margin: 0;
                background: white;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">🎉 Payment Success</div>
        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="my_bookings.php">My Bookings</a></li>
            <li><a href="book_ground.php">Book Again</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </nav>

    <div class="success-container">
        <div class="success-icon">✅</div>
        <h1 class="success-title">Payment Successful!</h1>
        <p class="success-subtitle">
            🎉 Congratulations! Your ground booking has been confirmed successfully.
        </p>

        <?php if ($booking_details): ?>
        
        <!-- Booking Details Card -->
        <div class="booking-card">
            <h3>📋 Booking Confirmation</h3>
            
            <div class="detail-grid">
                <div class="detail-item">
                    <div class="detail-label">🏟️ Ground</div>
                    <div class="detail-value"><?= htmlspecialchars($booking_details['ground_name']) ?></div>
                    <small>(<?= htmlspecialchars($booking_details['sport']) ?>)</small>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">📅 Date</div>
                    <div class="detail-value"><?= date('l, F j, Y', strtotime($booking_details['date'])) ?></div>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">⏰ Time Slot</div>
                    <div class="detail-value">
                        <?= date('g:i A', strtotime($booking_details['start_time'])) ?> - 
                        <?= date('g:i A', strtotime($booking_details['end_time'])) ?>
                    </div>
                    <small>(<?= $duration_hours ?> hour<?= $duration_hours != 1 ? 's' : '' ?>)</small>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">💵 Amount Paid</div>
                    <div class="detail-value amount-highlight">₹<?= number_format($booking_details['amount'] ?? 0, 2) ?></div>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">📊 Status</div>
                    <div class="detail-value">
                        <span class="status-badge <?= strtolower($booking_details['status']) == 'approved' ? 'status-approved' : 'status-pending' ?>">
                            <?= $booking_details['status'] ?>
                        </span>
                    </div>
                </div>
                
                <?php if (!empty($booking_details['payment_id'])): ?>
                <div class="detail-item">
                    <div class="detail-label">🔖 Payment ID</div>
                    <div class="detail-value" style="font-family: monospace; font-size: 12px;">
                        <?= htmlspecialchars($booking_details['payment_id']) ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Receipt Section -->
        <div class="receipt-section">
            <div class="receipt-header">
                <h3>🧾 Payment Receipt</h3>
                <p>Booking ID: #<?= $booking_details['id'] ?></p>
                <p>Date: <?= date('F j, Y \a\t g:i A') ?></p>
            </div>
            
            <table class="receipt-table">
                <tr>
                    <th>Description</th>
                    <th>Duration</th>
                    <th>Rate</th>
                    <th>Amount</th>
                </tr>
                <tr>
                    <td>
                        <?= htmlspecialchars($booking_details['ground_name']) ?> - <?= htmlspecialchars($booking_details['sport']) ?><br>
                        <small><?= date('M j, Y', strtotime($booking_details['date'])) ?> | 
                        <?= date('g:i A', strtotime($booking_details['start_time'])) ?> - 
                        <?= date('g:i A', strtotime($booking_details['end_time'])) ?></small>
                    </td>
                    <td><?= $duration_hours ?> hour<?= $duration_hours != 1 ? 's' : '' ?></td>
                    <td>₹500/hour</td>
                    <td>₹<?= number_format($booking_details['amount'] ?? 0, 2) ?></td>
                </tr>
                <tr class="total-row">
                    <td colspan="3"><strong>Total Amount Paid</strong></td>
                    <td><strong>₹<?= number_format($booking_details['amount'] ?? 0, 2) ?></strong></td>
                </tr>
            </table>
            
            <!-- QR Code placeholder -->
            <div class="qr-code">
                QR Code<br>
                <small>Booking #<?= $booking_details['id'] ?></small>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <a href="my_bookings.php" class="btn btn-primary">
                📋 View All Bookings
            </a>
            <a href="book_ground.php" class="btn btn-success">
                ➕ Book Another Ground
            </a>
            <button onclick="window.print()" class="btn btn-info">
                🖨️ Print Receipt
            </button>
            <a href="dashboard.php" class="btn btn-secondary">
                🏠 Go to Dashboard
            </a>
        </div>

        <?php else: ?>
        <!-- No booking details found -->
        <div style="background: #fff3cd; color: #856404; padding: 20px; border-radius: 10px; margin: 20px 0;">
            <h3>⚠️ Booking Details Not Found</h3>
            <p>We couldn't find the specific booking details, but your payment was processed successfully.</p>
            <p>Please check your bookings page for confirmation or contact support if you need assistance.</p>
        </div>
        
        <div class="action-buttons">
            <a href="my_bookings.php" class="btn btn-primary">
                📋 View My Bookings
            </a>
            <a href="dashboard.php" class="btn btn-secondary">
                🏠 Go to Dashboard
            </a>
        </div>
        <?php endif; ?>

        <!-- Footer Information -->
        <div class="footer-info">
            <p><strong>📧 Confirmation Email:</strong> A confirmation email has been sent to <?= htmlspecialchars($booking_details['email'] ?? $_SESSION['email'] ?? 'your registered email') ?></p>
            <p><strong>🔒 Security:</strong> Your payment was processed securely by Razorpay with end-to-end encryption</p>
            <p><strong>📞 Support:</strong> For any queries, contact us at support@yourwebsite.com or call +91-XXXXXXXXXX</p>
            <p><strong>📝 Terms:</strong> Please arrive 15 minutes before your booking time. Cancellations must be made 24 hours in advance.</p>
        </div>
    </div>

    <script>
        // Auto-redirect offer after 30 seconds
        let countdown = 30;
        const redirectTimer = setInterval(function() {
            countdown--;
            if (countdown <= 0) {
                clearInterval(redirectTimer);
                if (confirm("Would you like to view all your bookings now?")) {
                    window.location.href = 'my_bookings.php';
                }
            }
        }, 1000);
        
        // Add some animation when page loads
        document.addEventListener('DOMContentLoaded', function() {
            const container = document.querySelector('.success-container');
            container.style.opacity = '0';
            container.style.transform = 'translateY(20px)';
            
            setTimeout(function() {
                container.style.transition = 'all 0.6s ease';
                container.style.opacity = '1';
                container.style.transform = 'translateY(0)';
            }, 100);
        });
        
        // Confetti effect (optional)
        function createConfetti() {
            const colors = ['#ff6b6b', '#4ecdc4', '#45b7d1', '#96ceb4', '#ffeaa7'];
            
            for (let i = 0; i < 50; i++) {
                setTimeout(function() {
                    const confetti = document.createElement('div');
                    confetti.style.position = 'fixed';
                    confetti.style.width = '10px';
                    confetti.style.height = '10px';
                    confetti.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
                    confetti.style.left = Math.random() * window.innerWidth + 'px';
                    confetti.style.top = '-10px';
                    confetti.style.zIndex = '1000';
                    confetti.style.borderRadius = '50%';
                    confetti.style.pointerEvents = 'none';
                    
                    document.body.appendChild(confetti);
                    
                    let pos = 0;
                    const fall = setInterval(function() {
                        pos += 5;
                        confetti.style.top = pos + 'px';
                        
                        if (pos > window.innerHeight) {
                            clearInterval(fall);
                            document.body.removeChild(confetti);
                        }
                    }, 50);
                }, i * 100);
            }
        }
        
        // Trigger confetti on page load
        setTimeout(createConfetti, 500);
    </script>
</body>
</html>