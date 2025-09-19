<?php
session_start();
require 'db.php';

// ✅ Check if user is logged in
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// ✅ Razorpay Configuration (Test Mode)
$razorpay_key_id = 'rzp_test_RIvOvFN04p7DQ0';  // Replace with your Razorpay Key ID
$razorpay_secret = '5iPOUaqJDT3FpjAG7W5TMOqv';  // Replace with your Razorpay Secret

// ✅ Fetch available grounds with pricing
$grounds = $conn->query("SELECT * FROM grounds");

// ✅ Fetch all booked slots (date + start & end times)
$booked_slots = [];
$booked = $conn->query("SELECT ground_id, date, start_time, end_time FROM bookings WHERE status IN ('Pending', 'Approved')");
while ($row = $booked->fetch_assoc()) {
    $booked_slots[$row['ground_id']][] = [
        'date' => $row['date'],
        'start' => $row['start_time'],
        'end' => $row['end_time']
    ];
}

// ✅ Handle payment verification with enhanced error handling
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['razorpay_payment_id'])) {
    $razorpay_payment_id = $_POST['razorpay_payment_id'];
    $razorpay_order_id = $_POST['razorpay_order_id'];
    $razorpay_signature = $_POST['razorpay_signature'];
    
    // Check if temp booking exists
    if (!isset($_SESSION['temp_booking'])) {
        echo "<script>alert('⚠️ Session expired. Please try booking again.'); window.location.href='book_ground.php';</script>";
        exit();
    }
    
    // Retrieve booking details from session
    $ground_id = $_SESSION['temp_booking']['ground_id'];
    $date = $_SESSION['temp_booking']['date'];
    $start_time = $_SESSION['temp_booking']['start_time'];
    $end_time = $_SESSION['temp_booking']['end_time'];
    $amount = $_SESSION['temp_booking']['amount'];
    
    // Verify payment signature
    $generated_signature = hash_hmac('sha256', $razorpay_order_id . "|" . $razorpay_payment_id, $razorpay_secret);
    
    // Log for debugging (remove in production)
    error_log("Payment Verification - Generated: " . $generated_signature);
    error_log("Payment Verification - Received: " . $razorpay_signature);
    
    if (hash_equals($generated_signature, $razorpay_signature)) {
        // Double-check slot availability before inserting
        $check_stmt = $conn->prepare("
            SELECT * FROM bookings 
            WHERE ground_id=? AND date=? AND status IN ('Pending','Approved') 
              AND (
                  (start_time < ? AND end_time > ?) OR
                  (start_time < ? AND end_time > ?) OR
                  (start_time >= ? AND end_time <= ?)
              )
        ");
        $check_stmt->bind_param("isssssss", 
            $ground_id, $date, 
            $end_time, $end_time,
            $start_time, $start_time,
            $start_time, $end_time
        );
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            echo "<script>alert('❌ Slot was booked by someone else during payment. Refund will be processed.'); window.location.href='book_ground.php';</script>";
            exit();
        }

        // Payment verified successfully, insert booking
        $stmt = $conn->prepare("INSERT INTO bookings (user_id, ground_id, date, start_time, end_time, status, payment_id, amount) VALUES (?,?,?,?,?, 'Approved', ?, ?)");
        $stmt->bind_param("iissssd", 
    $user_id, 
    $ground_id, 
    $date, 
    $start_time, 
    $end_time, 
    $razorpay_payment_id, 
    $amount
);

        
        if ($stmt->execute()) {
            unset($_SESSION['temp_booking']);
            echo "<script>alert('✅ Payment successful! Ground booked successfully!'); window.location.href='my_bookings.php';</script>";
            exit();
        } else {
            error_log("Database insertion failed: " . $conn->error);
            echo "<script>alert('❌ Error processing booking! Please contact support with Payment ID: " . $razorpay_payment_id . "');</script>";
        }
    } else {
        error_log("Payment verification failed - Signature mismatch");
        echo "<script>alert('❌ Payment verification failed! Please contact support.');</script>";
    }
}

// ✅ Handle form submission for booking with enhanced error handling
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['razorpay_payment_id'])) {
    $ground_id = $_POST['ground_id'];
    $date = $_POST['date'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];

    // Validate time order
    if (strtotime($end_time) <= strtotime($start_time)) {
        echo "<script>alert('❌ End time must be after Start time!');</script>";
    } else {
        // ✅ Check if any existing booking overlaps
        $stmt = $conn->prepare("
            SELECT * FROM bookings 
            WHERE ground_id=? AND date=? AND status IN ('Pending','Approved') 
              AND (
                  (start_time < ? AND end_time > ?) OR
                  (start_time < ? AND end_time > ?) OR
                  (start_time >= ? AND end_time <= ?)
              )
        ");
        $stmt->bind_param("isssssss", 
            $ground_id, $date, 
            $end_time, $end_time,
            $start_time, $start_time,
            $start_time, $end_time
        );
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            echo "<script>alert('❌ This time slot is already booked!');</script>";
        } else {
            // ✅ Calculate booking amount (₹500 per hour)
            $start_timestamp = strtotime($start_time);
            $end_timestamp = strtotime($end_time);
            $duration_hours = ($end_timestamp - $start_timestamp) / 3600;
            $amount = $duration_hours * 500; // ₹500 per hour
            
            // Get ground details
            $ground_stmt = $conn->prepare("SELECT name, sport FROM grounds WHERE id = ?");
            $ground_stmt->bind_param("i", $ground_id);
            $ground_stmt->execute();
            $ground_result = $ground_stmt->get_result();
            $ground = $ground_result->fetch_assoc();
            
            if (!$ground) {
                echo "<script>alert('❌ Invalid ground selected!');</script>";
            } else {
                // Store booking details in session for payment processing
                $_SESSION['temp_booking'] = [
                    'ground_id' => $ground_id,
                    'date' => $date,
                    'start_time' => $start_time,
                    'end_time' => $end_time,
                    'amount' => $amount,
                    'ground_name' => $ground['name'],
                    'sport' => $ground['sport']
                ];
                
                // Enhanced Razorpay order creation
                $order_data = [
                    'receipt' => 'booking_' . $user_id . '_' . time(),
                    'amount' => (int)($amount * 100), // Ensure integer, amount in paise
                    'currency' => 'INR',
                    'payment_capture' => 1, // Auto capture payment
                    'notes' => [
                        'ground_id' => (string)$ground_id,
                        'user_id' => (string)$user_id,
                        'booking_date' => $date,
                        'ground_name' => $ground['name']
                    ]
                ];
                
                $ch = curl_init('https://api.razorpay.com/v1/orders');
                curl_setopt($ch, CURLOPT_USERPWD, $razorpay_key_id . ':' . $razorpay_secret);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($order_data));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                curl_setopt($ch, CURLOPT_TIMEOUT, 30);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Only for testing
                
                $response = curl_exec($ch);
                $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curl_error = curl_error($ch);
                curl_close($ch);
                
                // Enhanced error logging
                error_log("Razorpay API Response: " . $response);
                error_log("HTTP Code: " . $http_code);
                if ($curl_error) {
                    error_log("CURL Error: " . $curl_error);
                }
                
                if ($response === false || $http_code !== 200) {
                    echo "<script>alert('❌ Error connecting to payment gateway! Please try again.');</script>";
                } else {
                    $order = json_decode($response, true);
                    
                    if (isset($order['id'])) {
                        $razorpay_order_id = $order['id'];
                        $_SESSION['temp_booking']['order_id'] = $razorpay_order_id;
                        $show_payment = true;
                    } else {
                        error_log("Razorpay order creation failed: " . json_encode($order));
                        $error_msg = isset($order['error']['description']) ? $order['error']['description'] : 'Unknown error occurred';
                        echo "<script>alert('❌ Error creating payment order: " . $error_msg . "');</script>";
                    }
                }
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Book Ground</title>
  <link rel="stylesheet" href="style.css">
  <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
  <style>
    .form-box {
      max-width: 500px;
      margin: 80px auto;
      padding: 25px;
      background: rgba(0,0,0,0.8);
      color: white;
      border-radius: 12px;
      text-align: center;
    }
    .form-box input, .form-box select, .form-box button {
      width: 100%;
      padding: 12px;
      margin: 8px 0;
      border-radius: 8px;
      border: none;
      font-size: 16px;
      box-sizing: border-box;
    }
    .form-box button {
      background: linear-gradient(45deg, #007bff, #00d4ff);
      color: white;
      cursor: pointer;
      transition: opacity 0.3s;
    }
    .form-box button:hover {
      opacity: 0.9;
    }
    label {
      display: block;
      text-align: left;
      margin: 10px 0 5px 0;
      font-weight: bold;
    }
    .payment-summary {
      background: rgba(255,255,255,0.1);
      padding: 20px;
      border-radius: 10px;
      margin: 20px 0;
      text-align: left;
    }
    .price-info {
      background: rgba(0,255,0,0.1);
      padding: 15px;
      border-radius: 8px;
      margin: 15px 0;
      font-size: 14px;
      border: 1px solid rgba(0,255,0,0.3);
    }
    .payment-methods {
      background: rgba(40, 167, 69, 0.1);
      border: 1px solid #28a745;
      color: #28a745;
      padding: 15px;
      border-radius: 8px;
      margin: 15px 0;
      text-align: left;
    }
    .payment-methods h4 {
      margin: 0 0 10px 0;
      color: #28a745;
    }
    .payment-methods ul {
      margin: 10px 0;
      padding-left: 20px;
    }
    .payment-error {
      background: rgba(220, 53, 69, 0.1);
      border: 1px solid #dc3545;
      color: #dc3545;
      padding: 15px;
      border-radius: 8px;
      margin: 15px 0;
      text-align: left;
    }
    .razorpay-payment-button {
      background: linear-gradient(45deg, #528FF0, #2e5bba) !important;
      color: white !important;
      padding: 15px 30px !important;
      border: none !important;
      border-radius: 8px !important;
      font-size: 16px !important;
      cursor: pointer !important;
      transition: opacity 0.3s !important;
    }
    .razorpay-payment-button:hover {
      opacity: 0.9 !important;
    }
    .debug-info {
      background: rgba(255,165,0,0.1);
      border: 1px solid #ff6600;
      color: #ff6600;
      padding: 10px;
      border-radius: 5px;
      margin: 10px 0;
      font-size: 12px;
      text-align: left;
    }
  </style>
</head>
<body>
  <nav class="navbar">
    <div class="logo">📅 Book Ground</div>
    <ul>
      <li><a href="dashboard.php">Dashboard</a></li>
      <li><a href="my_bookings.php">My Bookings</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </nav>

  <?php if (!isset($show_payment)): ?>
  <div class="form-box">
    <h2>Book a Ground</h2>
    <div class="price-info">
      💰 Pricing: ₹500 per hour
    </div>
    
    <?php if ($razorpay_key_id === 'YOUR_RAZORPAY_KEY_ID'): ?>
    <div class="payment-error">
      <strong>⚠️ CONFIGURATION REQUIRED:</strong><br>
      Please update your Razorpay credentials in the code!<br>
      1. Login to <a href="https://dashboard.razorpay.com" target="_blank">Razorpay Dashboard</a><br>
      2. Get your Key ID and Secret from Settings → API Keys<br>
      3. Replace YOUR_RAZORPAY_KEY_ID and YOUR_RAZORPAY_SECRET in the code
    </div>
    <?php endif; ?>
    
    <form method="POST" id="bookingForm">
      <!-- Ground Dropdown -->
      <label for="ground_id">Select Ground:</label>
      <select name="ground_id" required>
        <option value="">-- Choose Ground --</option>
        <?php 
        $grounds->data_seek(0); // Reset pointer
        while($g = $grounds->fetch_assoc()): ?>
          <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['name']) ?> (<?= htmlspecialchars($g['sport']) ?>)</option>
        <?php endwhile; ?>
      </select>

      <!-- Date Picker -->
      <label for="date">Choose Date:</label>
      <input type="date" name="date" required min="<?= date('Y-m-d') ?>">

      <!-- Time Picker -->
      <label for="start_time">Start Time:</label>
      <input type="time" name="start_time" required>

      <label for="end_time">End Time:</label>
      <input type="time" name="end_time" required>

      <div id="duration-display" style="margin: 15px 0; color: #00d4ff; font-weight: bold;"></div>

      <button type="submit">Proceed to Payment</button>
    </form>
  </div>
  <?php else: ?>
  <div class="form-box">
    <h2>💳 Payment</h2>
    <div class="payment-summary">
      <h3>Booking Summary</h3>
      <p><strong>Ground:</strong> <?= htmlspecialchars($_SESSION['temp_booking']['ground_name']) ?> (<?= htmlspecialchars($_SESSION['temp_booking']['sport']) ?>)</p>
      <p><strong>Date:</strong> <?= date('F j, Y', strtotime($_SESSION['temp_booking']['date'])) ?></p>
      <p><strong>Time:</strong> <?= date('g:i A', strtotime($_SESSION['temp_booking']['start_time'])) ?> - <?= date('g:i A', strtotime($_SESSION['temp_booking']['end_time'])) ?></p>
      <p><strong>Amount:</strong> ₹<?= number_format($_SESSION['temp_booking']['amount'], 2) ?></p>
    </div>
    
    <div class="payment-methods">
      <h4>💳 Accepted Payment Methods:</h4>
      <ul>
        <li>✅ Indian Credit/Debit Cards (Visa, MasterCard, RuPay)</li>
        <li>✅ Net Banking (All major Indian banks)</li>
        <li>✅ UPI (Google Pay, PhonePe, Paytm, BHIM)</li>
        <li>✅ Digital Wallets (Paytm, MobiKwik, etc.)</li>
      </ul>
      <p><strong>Note:</strong> International cards may require special activation.</p>
    </div>
    
    <button id="payButton" class="razorpay-payment-button">Pay ₹<?= number_format($_SESSION['temp_booking']['amount'], 2) ?> Now</button>
    
    <form id="paymentForm" method="POST" style="display: none;">
      <input type="hidden" name="razorpay_payment_id" id="razorpay_payment_id">
      <input type="hidden" name="razorpay_order_id" id="razorpay_order_id">
      <input type="hidden" name="razorpay_signature" id="razorpay_signature">
    </form>
  </div>
  <?php endif; ?>

  <script>
    var options = {
  "key": "<?= $razorpay_key_id ?>",
  "amount": "<?= $_SESSION['temp_booking']['amount'] * 100 ?>",
  "currency": "INR",
  "name": "Sports Ground Booking",
  "description": "<?= htmlspecialchars($_SESSION['temp_booking']['ground_name']) ?> - <?= $_SESSION['temp_booking']['date'] ?>",
  "order_id": "<?= $razorpay_order_id ?>",
  "handler": function (response) {
    document.getElementById('razorpay_payment_id').value = response.razorpay_payment_id;
    document.getElementById('razorpay_order_id').value = response.razorpay_order_id;
    document.getElementById('razorpay_signature').value = response.razorpay_signature;
    document.getElementById('paymentForm').submit();
  },
  "prefill": {
    "name": "<?= $_SESSION['username'] ?? 'Customer' ?>",
    "email": "<?= $_SESSION['email'] ?? 'customer@example.com' ?>",
    "contact": "+919876543210"
  },
  "theme": { "color": "#528FF0" }
};
var rzp = new Razorpay(options);
  rzp.open();

    // Pass PHP booked slots to JS
    const bookedSlots = <?= json_encode($booked_slots) ?>;

    const groundSelect = document.querySelector('select[name="ground_id"]');
    const dateInput = document.querySelector('input[name="date"]');
    const startInput = document.querySelector('input[name="start_time"]');
    const endInput = document.querySelector('input[name="end_time"]');
    const durationDisplay = document.getElementById('duration-display');

    function isOverlap(start1, end1, start2, end2) {
      return (start1 < end2 && end1 > start2);
    }

    function calculateDuration() {
      if (startInput.value && endInput.value) {
        const start = new Date('1970-01-01T' + startInput.value + ':00');
        const end = new Date('1970-01-01T' + endInput.value + ':00');
        const diff = (end - start) / (1000 * 60 * 60);
        
        if (diff > 0) {
          const amount = diff * 500;
          durationDisplay.innerHTML = `⏱️ Duration: ${diff} hour(s) | 💰 Total Amount: ₹${amount.toFixed(2)}`;
        } else {
          durationDisplay.innerHTML = '❌ End time must be after start time';
        }
      }
    }

    function checkSlot() {
      const groundId = groundSelect.value;
      const date = dateInput.value;
      const start = startInput.value;
      const end = endInput.value;

      if (groundId && date && start && end && bookedSlots[groundId]) {
        for (let slot of bookedSlots[groundId]) {
          if (slot.date === date && isOverlap(start, end, slot.start, slot.end)) {
            alert(`❌ Time slot already booked: ${slot.start} - ${slot.end}`);
            startInput.value = '';
            endInput.value = '';
            durationDisplay.innerHTML = '';
            return;
          }
        }
      }
      calculateDuration();
    }

    if (startInput && endInput) {
      startInput.addEventListener('change', checkSlot);
      endInput.addEventListener('change', checkSlot);
    }

    <?php if (isset($show_payment) && $show_payment): ?>
    // Enhanced Razorpay Payment Integration
    document.getElementById('payButton').addEventListener('click', function() {
      console.log('Payment initiated');
      console.log('Order ID: <?= $razorpay_order_id ?>');
      console.log('Amount: <?= $_SESSION['temp_booking']['amount'] * 100 ?>');
      
      var options = {
        "key": "<?= $razorpay_key_id ?>",
        "amount": "<?= $_SESSION['temp_booking']['amount'] * 100 ?>",
        "currency": "INR",
        "name": "Sports Ground Booking",
        "description": "<?= htmlspecialchars($_SESSION['temp_booking']['ground_name']) ?> - <?= $_SESSION['temp_booking']['date'] ?>",
        "order_id": "<?= $razorpay_order_id ?>",
       "config": {
  "display": {
    "blocks": {
      "utib": { // UPI
        "name": "Pay using UPI",
        "instruments": [
          { "method": "upi" }
        ]
      },
      "other": { // Cards, Net Banking
        "name": "Other Payment Methods", 
        "instruments": [
          { "method": "card" },
          { "method": "netbanking" }
        ]
      }
    },
    "sequence": ["block.utib", "block.other"],
    "preferences": {
      "show_default_blocks": true
    }
  }
},

        "handler": function (response) {
          console.log('Payment successful:', response);
          document.getElementById('razorpay_payment_id').value = response.razorpay_payment_id;
          document.getElementById('razorpay_order_id').value = response.razorpay_order_id;
          document.getElementById('razorpay_signature').value = response.razorpay_signature;
          
          // Show processing message
          document.getElementById('payButton').innerHTML = 'Processing...';
          document.getElementById('payButton').disabled = true;
          
          document.getElementById('paymentForm').submit();
        },
        "prefill": {
          "name": "<?= $_SESSION['username'] ?? 'Customer' ?>",
          "email": "<?= $_SESSION['email'] ?? 'customer@example.com' ?>",
          "contact": "+919876543210" // Default Indian number for testing
        },
        "notes": {
          "ground_id": "<?= $_SESSION['temp_booking']['ground_id'] ?>",
          "user_id": "<?= $user_id ?>",
          "booking_date": "<?= $_SESSION['temp_booking']['date'] ?>"
        },
        "theme": {
          "color": "#528FF0",
          "backdrop_color": "rgba(0,0,0,0.8)"
        },
        "modal": {
          "ondismiss": function() {
            console.log("Payment cancelled by user");
            alert("Payment cancelled. You can try again with different payment method.");
          }
        },
        "retry": {
          "enabled": true,
          "max_count": 3
        },
        "timeout": 300 // 5 minutes timeout
      };
      
      try {
        var rzp = new Razorpay(options);
        
        // Enhanced error handling
        rzp.on('payment.failed', function (response) {
          console.error('Payment failed:', response.error);
          
          let errorMessage = '❌ Payment Failed: ';
          
          if (response.error.code === 'BAD_REQUEST_ERROR') {
            if (response.error.description.includes('International')) {
              errorMessage += 'International cards are not enabled for this merchant. Please try:\n\n';
              errorMessage += '• UPI (Google Pay, PhonePe, etc.)\n';
              errorMessage += '• Net Banking\n';
              errorMessage += '• Indian Debit/Credit Cards\n';
              errorMessage += '• Digital Wallets';
            } else {
              errorMessage += response.error.description;
            }
          } else if (response.error.code === 'NETWORK_ERROR') {
            errorMessage += 'Network error. Please check your internet connection and try again.';
          } else if (response.error.code === 'GATEWAY_ERROR') {
            errorMessage += 'Payment gateway error. Please try again with a different payment method.';
          } else {
            errorMessage += response.error.description || 'An unknown error occurred.';
          }
          
          alert(errorMessage);
        });
        
        rzp.open();
      } catch (error) {
        console.error('Error initializing Razorpay:', error);
        alert('❌ Error opening payment gateway: ' + error.message + '\n\nPlease refresh the page and try again.');
      }
    });
    <?php endif; ?>
  </script>
</body>
</html>