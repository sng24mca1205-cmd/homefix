<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'provider') {
    header("Location: login.html");
    exit();
}

$conn = new mysqli("localhost", "root", "", "home_services");
$request_id = $_GET['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = $_POST['amount'];
    $payment_method = $_POST['payment_method'];
    
    // Update with payment information - CHANGED STATUS TO 'Paid'
    $sqlUpdate = "UPDATE service_requests SET amount=?, payment_method=?, status='Paid' WHERE id=?";
    $stmt = $conn->prepare($sqlUpdate);
    $stmt->bind_param("dsi", $amount, $payment_method, $request_id);
    
    if ($stmt->execute()) {
        header("Location: provider_dashboard.php?msg=Payment processed successfully!");
        exit();
    }
}

// Show payment form
?>
<!DOCTYPE html>
<html>
<head>
    <title>Process Payment</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            max-width: 500px; 
            margin: 50px auto; 
            padding: 20px; 
            background: #f8f9fa;
        }
        .form-container {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        h2 {
            color: #2e86de;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .form-group { margin-bottom: 1.5rem; }
        label { 
            display: block; 
            margin-bottom: 0.5rem; 
            font-weight: 600;
            color: #333;
        }
        input, select { 
            width: 100%; 
            padding: 0.75rem; 
            border: 2px solid #e9ecef; 
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        input:focus, select:focus {
            outline: none;
            border-color: #2e86de;
            box-shadow: 0 0 0 3px rgba(46, 134, 222, 0.1);
        }
        .button-group {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }
        button { 
            background: linear-gradient(135deg, #2e86de, #4facfe);
            color: white; 
            padding: 0.75rem 2rem; 
            border: none; 
            border-radius: 8px; 
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(46, 134, 222, 0.3);
        }
        .cancel-btn {
            background: #6c757d;
            color: white;
            padding: 0.75rem 2rem;
            text-decoration: none;
            border-radius: 8px;
            display: inline-block;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        .cancel-btn:hover {
            background: #545b62;
            transform: translateY(-2px);
        }
        .info-box {
            background: #e3f0fd;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border-left: 4px solid #2e86de;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h2>💳 Process Payment</h2>
        
        <div class="info-box">
            <strong>💡 Payment Processing:</strong><br>
            After collecting payment from customer, enter the amount and payment method to complete the service.
        </div>
        
        <form method="POST">
            <div class="form-group">
                <label>💰 Service Amount (₹)</label>
                <input type="number" name="amount" required placeholder="Enter total service cost" min="1" step="0.01">
            </div>
            <div class="form-group">
                <label>💳 Payment Method</label>
                <select name="payment_method" required>
                    <option value="">Select payment method</option>
                    <option value="Cash">💵 Cash</option>
                    <option value="UPI">📱 UPI (PhonePe/GPay/Paytm)</option>
                    <option value="Card">💳 Credit/Debit Card</option>
                    <option value="Bank Transfer">🏦 Bank Transfer</option>
                </select>
            </div>
            <div class="button-group">
                <button type="submit">✅ Process Payment</button>
                <a href="provider_dashboard.php" class="cancel-btn">❌ Cancel</a>
            </div>
        </form>
    </div>
</body>
</html>
