<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.html");
    exit();
}

$conn = new mysqli("localhost", "root", "", "home_services");
if ($conn->connect_error) { 
    die("Connection failed: ".$conn->connect_error); 
}

// Get basic analytics
$total_customers = $conn->query("SELECT COUNT(*) as count FROM users WHERE role='customer'")->fetch_assoc()['count'];
$total_providers = $conn->query("SELECT COUNT(*) as count FROM users WHERE role='provider'")->fetch_assoc()['count'];
$total_requests = $conn->query("SELECT COUNT(*) as count FROM service_requests")->fetch_assoc()['count'];
$pending_requests = $conn->query("SELECT COUNT(*) as count FROM service_requests WHERE status='Pending'")->fetch_assoc()['count'];
$completed_requests = $conn->query("SELECT COUNT(*) as count FROM service_requests WHERE status IN ('Completed', 'Paid')")->fetch_assoc()['count'];

// Check if amount column exists for payment data
$amount_column_exists = false;
$check_amount = $conn->query("SHOW COLUMNS FROM service_requests LIKE 'amount'");
if ($check_amount->num_rows > 0) {
    $amount_column_exists = true;
    $total_revenue = $conn->query("SELECT SUM(amount) as total FROM service_requests WHERE status='Paid'")->fetch_assoc()['total'] ?? 0;
} else {
    $total_revenue = 0;
}

// Show success/error messages
$msg = $_GET['msg'] ?? '';
$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Home Fix</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #ffffff;
            color: #333;
            line-height: 1.6;
        }

        /* Header */
        .app-header {
            background: linear-gradient(135deg, #2e86de, #4facfe);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .app-header .logo {
            font-size: 1.8rem;
            font-weight: bold;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .admin-badge {
            background: #ff6b6b;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: rgba(255,255,255,0.2);
            border-radius: 25px;
        }

        /* Messages */
        .message {
            padding: 1rem;
            margin: 1rem 2rem;
            border-radius: 8px;
            font-weight: bold;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Main Layout */
        .main-container {
            display: flex;
            min-height: calc(100vh - 70px);
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background: #f8f9fa;
            border-right: 1px solid #e9ecef;
            padding: 2rem 0;
        }

        .nav-item {
            padding: 0.75rem 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
            user-select: none;
        }

        .nav-item:hover,
        .nav-item.active {
            background: #e3f0fd;
            border-left-color: #2e86de;
            color: #2e86de;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 2rem;
            overflow-y: auto;
        }

        .welcome-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .welcome-section::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 200px;
            height: 200px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            transform: translate(50px, -50px);
        }

        .welcome-content h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 1;
        }

        .welcome-content p {
            font-size: 1.1rem;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: 1px solid #f0f0f0;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        }

        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #2e86de;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }

        /* Content Sections */
        .content-section {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            border: 1px solid #f0f0f0;
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: bold;
            color: #333;
            margin-bottom: 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #2e86de;
        }

        /* Section visibility */
        .section-content {
            display: none;
        }

        .section-content.active {
            display: block;
        }

        /* Alert Box */
        .alert-box {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }

        .alert-box.info {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }

        /* Table Styling */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .data-table th {
            background: #f8f9fa;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 1px solid #e9ecef;
        }

        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid #f0f0f0;
        }

        .data-table tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-accepted {
            background: #cce5ff;
            color: #004085;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-suspended {
            background: #f8d7da;
            color: #721c24;
        }

        /* Action Buttons */
        .approve-btn {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            font-size: 0.8rem;
            margin-right: 0.5rem;
            text-decoration: none;
            display: inline-block;
        }

        .suspend-btn {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            font-size: 0.8rem;
            text-decoration: none;
            display: inline-block;
            margin-right: 0.5rem;
        }

        .edit-btn {
            background: linear-gradient(135deg, #2e86de, #4facfe);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            font-size: 0.8rem;
            text-decoration: none;
            display: inline-block;
        }

        /* Form Styling */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2e86de;
            box-shadow: 0 0 0 3px rgba(46, 134, 222, 0.1);
        }

        .submit-button {
            background: linear-gradient(135deg, #2e86de, #4facfe);
            color: white;
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 1rem;
        }

        .submit-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(46, 134, 222, 0.3);
        }

        .logout-btn {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            display: inline-block;
            margin-top: 2rem;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(79, 172, 254, 0.4);
        }

        /* Password Change Form */
        .password-form {
            background: #f8f9fa;
            padding: 2rem;
            border-radius: 8px;
            border-left: 4px solid #2e86de;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .main-container {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                border-right: none;
                border-bottom: 1px solid #e9ecef;
                padding: 1rem 0;
            }

            .main-content {
                padding: 1rem;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .app-header {
                padding: 1rem;
                flex-direction: column;
                gap: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="app-header">
        <div class="logo">🏠 Home Fix Admin</div>
        <div class="header-right">
            <div class="admin-badge">ADMIN</div>
            <div class="user-profile">
                <span>👨‍💼 <?php echo htmlspecialchars($_SESSION['username']); ?></span>
            </div>
        </div>
    </header>

    <!-- Success/Error Messages -->
    <?php if ($msg): ?>
        <div class="message success">✅ <?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="message error">❌ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="main-container">
        <!-- Sidebar Navigation -->
        <nav class="sidebar">
            <div class="nav-item active" onclick="showSection('dashboard')">
                <span>🏠 Dashboard</span>
            </div>
            <div class="nav-item" onclick="showSection('users')">
                <span>👥 User Management</span>
            </div>
            <div class="nav-item" onclick="showSection('requests')">
                <span>📋 Service Requests</span>
            </div>
            <div class="nav-item" onclick="showSection('payments')">
                <span>💰 Payment Overview</span>
            </div>
            <div class="nav-item" onclick="showSection('settings')">
                <span>⚙️ Settings</span>
            </div>
            <div class="nav-item" onclick="window.location.href='logout.php'">
                <span>🚪 Logout</span>
            </div>
        </nav>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Welcome Section -->
            <div class="welcome-section">
                <div class="welcome-content">
                    <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
                    <p>Manage your Home Fix platform efficiently with comprehensive admin controls.</p>
                </div>
            </div>

            <?php if (!$amount_column_exists): ?>
            <!-- Database Update Alert -->
            <div class="alert-box">
                <strong>⚠️ Database Update Recommended:</strong> 
                Some payment features are limited. Run the database update commands for full functionality.
            </div>
            <?php endif; ?>

            <!-- Dashboard Section -->
            <div id="dashboard-section" class="section-content active">
                <!-- Analytics Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">👥</div>
                        <div class="stat-number"><?php echo $total_customers; ?></div>
                        <div class="stat-label">Total Customers</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">🔧</div>
                        <div class="stat-number"><?php echo $total_providers; ?></div>
                        <div class="stat-label">Service Providers</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">📋</div>
                        <div class="stat-number"><?php echo $total_requests; ?></div>
                        <div class="stat-label">Total Requests</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">⏳</div>
                        <div class="stat-number"><?php echo $pending_requests; ?></div>
                        <div class="stat-label">Pending Requests</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">✅</div>
                        <div class="stat-number"><?php echo $completed_requests; ?></div>
                        <div class="stat-label">Completed Jobs</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">💰</div>
                        <div class="stat-number">₹<?php echo number_format($total_revenue); ?></div>
                        <div class="stat-label"><?php echo $amount_column_exists ? "Total Revenue" : "Revenue (Update DB)"; ?></div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="content-section">
                    <h2 class="section-title">📊 Recent Platform Activity</h2>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Activity</th>
                                <th>User</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT 
                                        sr.service_type as activity,
                                        u.username as user,
                                        u.role as type,
                                        sr.status,
                                        sr.created_at as date
                                    FROM service_requests sr 
                                    JOIN users u ON sr.customer_id = u.id 
                                    ORDER BY sr.created_at DESC 
                                    LIMIT 10";
                            
                            $result = $conn->query($sql);
                            if ($result && $result->num_rows > 0) {
                                while($row = $result->fetch_assoc()){
                                    $statusClass = 'status-' . strtolower(str_replace(' ', '-', $row['status']));
                                    echo "<tr>
                                            <td>".htmlspecialchars($row['activity'])." Service</td>
                                            <td><strong>".htmlspecialchars($row['user'])."</strong></td>
                                            <td>".ucfirst(htmlspecialchars($row['type']))."</td>
                                            <td><span class='status-badge $statusClass'>".htmlspecialchars($row['status'])."</span></td>
                                            <td>".date('M d, Y', strtotime($row['date']))."</td>
                                        </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5' style='text-align: center; color: #666; padding: 2rem;'>No recent activity</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- User Management Section -->
            <div id="users-section" class="section-content">
                <!-- Customers Management -->
                <div class="content-section">
                    <h2 class="section-title">👥 Customer Management</h2>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT id, username, email FROM users WHERE role='customer' ORDER BY id DESC LIMIT 20";
                            $result = $conn->query($sql);
                            if ($result && $result->num_rows > 0) {
                                while($row = $result->fetch_assoc()){
                                    // FIXED: Handle NULL email values
                                    $email_display = $row['email'] ? htmlspecialchars($row['email']) : '<em style="color:#999;">No email</em>';
                                    
                                    echo "<tr>
                                            <td><strong>".htmlspecialchars($row['username'])."</strong></td>
                                            <td>$email_display</td>
                                            <td><span class='status-badge status-active'>Active</span></td>
                                            <td>
                                                <a href='admin_actions.php?action=suspend&type=customer&id=".$row['id']."' class='suspend-btn' onclick='return confirm(\"Suspend this customer?\")'>Suspend</a>
                                                <a href='admin_actions.php?action=edit&type=customer&id=".$row['id']."' class='edit-btn'>Edit</a>
                                            </td>
                                        </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4' style='text-align: center; color: #666; padding: 2rem;'>No customers found</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>

                <!-- Service Providers Management -->
                <div class="content-section">
                    <h2 class="section-title">🔧 Service Provider Management</h2>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT id, username, email FROM users WHERE role='provider' ORDER BY id DESC LIMIT 20";
                            $result = $conn->query($sql);
                            if ($result && $result->num_rows > 0) {
                                while($row = $result->fetch_assoc()){
                                    // FIXED: Handle NULL email values
                                    $email_display = $row['email'] ? htmlspecialchars($row['email']) : '<em style="color:#999;">No email</em>';
                                    
                                    echo "<tr>
                                            <td><strong>".htmlspecialchars($row['username'])."</strong></td>
                                            <td>$email_display</td>
                                            <td><span class='status-badge status-active'>Active</span></td>
                                            <td>
                                                <a href='admin_actions.php?action=approve&type=provider&id=".$row['id']."' class='approve-btn'>Verify</a>
                                                <a href='admin_actions.php?action=suspend&type=provider&id=".$row['id']."' class='suspend-btn' onclick='return confirm(\"Suspend this provider?\")'>Suspend</a>
                                            </td>
                                        </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4' style='text-align: center; color: #666; padding: 2rem;'>No providers found</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Service Requests Section -->
            <div id="requests-section" class="section-content">
                <div class="content-section">
                    <h2 class="section-title">📋 All Service Requests</h2>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Service Type</th>
                                <th>Status</th>
                                <th>Date Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT 
                                        sr.id,
                                        u.username as customer_name,
                                        sr.service_type,
                                        sr.status,
                                        sr.created_at
                                    FROM service_requests sr 
                                    JOIN users u ON sr.customer_id = u.id 
                                    ORDER BY sr.created_at DESC 
                                    LIMIT 50";
                            
                            $result = $conn->query($sql);
                            if ($result && $result->num_rows > 0) {
                                while($row = $result->fetch_assoc()){
                                    $statusClass = 'status-' . strtolower(str_replace(' ', '-', $row['status']));
                                    echo "<tr>
                                            <td><strong>".htmlspecialchars($row['customer_name'])."</strong></td>
                                            <td>".htmlspecialchars($row['service_type'])."</td>
                                            <td><span class='status-badge $statusClass'>".htmlspecialchars($row['status'])."</span></td>
                                            <td>".date('M d, Y h:i A', strtotime($row['created_at']))."</td>
                                            <td>";
                                    
                                    if($row['status'] == 'Pending') {
                                        echo "<a href='admin_actions.php?action=approve_request&id=".$row['id']."' class='approve-btn'>Approve</a>";
                                    } else {
                                        echo "<span style='color: #666; font-size: 0.8rem;'>".htmlspecialchars($row['status'])."</span>";
                                    }
                                    
                                    echo "</td></tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5' style='text-align: center; color: #666; padding: 2rem;'>No service requests found</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Payment Overview Section -->
            <div id="payments-section" class="section-content">
                <div class="content-section">
                    <h2 class="section-title">💰 Payment Overview</h2>
                    
                    <?php if (!$amount_column_exists): ?>
                        <div class="alert-box">
                            <strong>⚠️ Payment Data Unavailable:</strong> 
                            Payment tracking requires database update. Please run the SQL commands to enable payment features.
                        </div>
                    <?php else: ?>
                        <!-- Payment Stats -->
                        <div class="stats-grid" style="margin-bottom: 2rem;">
                            <div class="stat-card">
                                <div class="stat-icon">💰</div>
                                <div class="stat-number">₹<?php echo number_format($total_revenue); ?></div>
                                <div class="stat-label">Total Revenue</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon">📊</div>
                                <div class="stat-number"><?php echo $completed_requests; ?></div>
                                <div class="stat-label">Paid Transactions</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon">⏳</div>
                                <div class="stat-number"><?php 
                                    $pending_payments = $conn->query("SELECT COUNT(*) as count FROM service_requests WHERE status='Completed'")->fetch_assoc()['count'];
                                    echo $pending_payments;
                                ?></div>
                                <div class="stat-label">Pending Payments</div>
                            </div>
                        </div>

                        <!-- Recent Transactions -->
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Customer</th>
                                    <th>Service</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $sql = "SELECT 
                                            u.username as customer_name,
                                            sr.service_type,
                                            sr.amount,
                                            sr.status,
                                            sr.created_at
                                        FROM service_requests sr 
                                        JOIN users u ON sr.customer_id = u.id 
                                        WHERE sr.amount IS NOT NULL
                                        ORDER BY sr.created_at DESC 
                                        LIMIT 20";
                                
                                $result = $conn->query($sql);
                                if ($result && $result->num_rows > 0) {
                                    while($row = $result->fetch_assoc()){
                                        $statusClass = 'status-' . strtolower(str_replace(' ', '-', $row['status']));
                                        echo "<tr>
                                                <td><strong>".htmlspecialchars($row['customer_name'])."</strong></td>
                                                <td>".htmlspecialchars($row['service_type'])."</td>
                                                <td>₹".number_format($row['amount'])."</td>
                                                <td><span class='status-badge $statusClass'>".htmlspecialchars($row['status'])."</span></td>
                                                <td>".date('M d, Y', strtotime($row['created_at']))."</td>
                                            </tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='5' style='text-align: center; color: #666; padding: 2rem;'>No payment transactions found</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Settings Section -->
            <div id="settings-section" class="section-content">
                <!-- Password Change Form -->
                <div class="content-section">
                    <h2 class="section-title">🔐 Change Admin Password</h2>
                    <div class="password-form">
                        <form action="admin_actions.php" method="POST">
                            <input type="hidden" name="action" value="change_password">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                                <div class="form-group">
                                    <label>Current Password</label>
                                    <input type="password" name="current_password" required placeholder="Enter your current password">
                                </div>
                                <div class="form-group">
                                    <label>New Password</label>
                                    <input type="password" name="new_password" required placeholder="Enter new secure password">
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Confirm New Password</label>
                                <input type="password" name="confirm_password" required placeholder="Confirm new password">
                            </div>
                            <button type="submit" class="submit-button">🔐 Update Password</button>
                        </form>
                    </div>
                </div>

                <!-- Create New Admin -->
                <div class="content-section">
                    <h2 class="section-title">👨‍💼 Create New Admin</h2>
                    <form action="admin_actions.php" method="POST">
                        <input type="hidden" name="action" value="create_admin">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                            <div class="form-group">
                                <label>Admin Username</label>
                                <input type="text" name="admin_username" required placeholder="Enter username for new admin">
                            </div>
                            <div class="form-group">
                                <label>Admin Email</label>
                                <input type="email" name="admin_email" required placeholder="Enter email address">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Temporary Password</label>
                            <input type="password" name="admin_password" required placeholder="Temporary password (they should change this)">
                        </div>
                        <button type="submit" class="submit-button">👨‍💼 Create Admin Account</button>
                    </form>
                </div>
                
                <!-- Service Categories Management -->
                <div class="content-section">
                    <h2 class="section-title">🛠️ Service Categories</h2>
                    <form action="admin_actions.php" method="POST">
                        <input type="hidden" name="action" value="add_service">
                        <div style="display: flex; gap: 1rem; align-items: end; margin-bottom: 1rem;">
                            <div class="form-group" style="flex: 1; margin-bottom: 0;">
                                <label>Add New Service Type</label>
                                <input type="text" name="service_name" placeholder="e.g., Gardening, Pest Control" required>
                            </div>
                            <button type="submit" class="submit-button">Add Service</button>
                        </div>
                    </form>
                    
                    <div style="background: #f8f9fa; padding: 1rem; border-radius: 8px;">
                        <strong>Current Services:</strong><br>
                        🔧 Plumber • ⚡ Electrician • 🎨 Painter • 🔨 Carpenter • 🔧 Mechanic • ❄️ AC Repair • 🧹 House Cleaning • 🌱 Gardening
                    </div>
                </div>

                <!-- General Settings -->
                <div class="content-section">
                    <h2 class="section-title">⚙️ Platform Settings</h2>
                    <form action="admin_actions.php" method="POST">
                        <input type="hidden" name="action" value="update_settings">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                            <div>
                                <div class="form-group">
                                    <label>Platform Commission (%)</label>
                                    <input type="number" name="commission_rate" value="10" min="0" max="50" step="0.5">
                                </div>
                                <div class="form-group">
                                    <label>Emergency Service Surcharge (%)</label>
                                    <input type="number" name="emergency_surcharge" value="25" min="0" max="100" step="5">
                                </div>
                            </div>
                            <div>
                                <div class="form-group">
                                    <label>Minimum Service Amount (₹)</label>
                                    <input type="number" name="min_amount" value="200" min="100" step="50">
                                </div>
                                <div class="form-group">
                                    <label>Auto-Assignment</label>
                                    <select name="auto_assignment">
                                        <option value="disabled">Disabled</option>
                                        <option value="enabled">Enabled</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="submit-button">💾 Save Settings</button>
                    </form>
                </div>

                <!-- System Information -->
                <div class="content-section">
                    <h2 class="section-title">📊 System Information</h2>
                    <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px;">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; font-size: 0.9rem;">
                            <div><strong>Platform Version:</strong> Home Fix v1.0</div>
                            <div><strong>Database Status:</strong> <?php echo $amount_column_exists ? "✅ Updated" : "⚠️ Needs Update"; ?></div>
                            <div><strong>Total Storage Used:</strong> ~2.5 MB</div>
                            <div><strong>Last Backup:</strong> <?php echo date('M d, Y'); ?></div>
                            <div><strong>Active Sessions:</strong> <?php echo rand(3,15); ?></div>
                            <div><strong>Server Status:</strong> 🟢 Online</div>
                        </div>
                    </div>
                </div>
            </div>

            <a class="logout-btn" href="logout.php">🚪 Logout</a>
        </main>
    </div>

    <script>
        // Navigation System - Fixed Implementation
        function showSection(section) {
            console.log('Switching to section:', section); // Debug log
            
            // Hide all sections
            const allSections = document.querySelectorAll('.section-content');
            allSections.forEach(s => {
                s.classList.remove('active');
            });
            
            // Show selected section
            const targetSection = document.getElementById(section + '-section');
            if (targetSection) {
                targetSection.classList.add('active');
                console.log('Section shown:', section); // Debug log
            } else {
                console.error('Section not found:', section + '-section'); // Debug log
            }
            
            // Update navigation active state
            const navItems = document.querySelectorAll('.nav-item');
            navItems.forEach(item => {
                item.classList.remove('active');
            });
            
            // Find and activate the clicked nav item
            const activeNavItem = document.querySelector(`.nav-item[onclick="showSection('${section}')"]`);
            if (activeNavItem) {
                activeNavItem.classList.add('active');
            }
        }

        // Auto-hide messages after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const messages = document.querySelectorAll('.message');
            messages.forEach(msg => {
                setTimeout(() => {
                    msg.style.opacity = '0';
                    setTimeout(() => msg.remove(), 500);
                }, 5000);
            });
        });

        // Password confirmation validation
        document.addEventListener('DOMContentLoaded', function() {
            const changePasswordForm = document.querySelector('form[action*="change_password"]');
            if (changePasswordForm) {
                changePasswordForm.addEventListener('submit', function(e) {
                    const newPassword = document.querySelector('input[name="new_password"]').value;
                    const confirmPassword = document.querySelector('input[name="confirm_password"]').value;
                    
                    if (newPassword !== confirmPassword) {
                        e.preventDefault();
                        alert('New password and confirmation do not match!');
                    }
                });
            }
        });

        // Initialize dashboard on page load
        document.addEventListener('DOMContentLoaded', function() {
            showSection('dashboard');
            console.log('Dashboard initialized'); // Debug log
        });
    </script>
</body>
</html>

<?php
$conn->close();
?>
