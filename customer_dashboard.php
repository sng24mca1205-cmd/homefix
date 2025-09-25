<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.html");
    exit();
}

$conn = new mysqli("localhost", "root", "", "home_services");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get messages
$msg = $_GET['msg'] ?? '';
$error = $_GET['error'] ?? '';

// Get current user data
$user_id = $_SESSION['user_id'] ?? 1;
$user_sql = "SELECT * FROM users WHERE id = ?";
$user_stmt = $conn->prepare($user_sql);
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user_data = $user_result->fetch_assoc();

// Get customer bookings for display
$bookings_query = "SELECT sr.*, u.username as provider_name 
                   FROM service_requests sr 
                   LEFT JOIN users u ON sr.provider_id = u.id 
                   WHERE sr.customer_id = ? 
                   ORDER BY sr.created_at DESC";
$stmt = $conn->prepare($bookings_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$bookings_result = $stmt->get_result();

// Get customer statistics
$total_requests = $conn->query("SELECT COUNT(*) as count FROM service_requests WHERE customer_id = $user_id")->fetch_assoc()['count'];
$completed_services = $conn->query("SELECT COUNT(*) as count FROM service_requests WHERE customer_id = $user_id AND status IN ('Completed', 'Paid')")->fetch_assoc()['count'];
$pending_requests = $conn->query("SELECT COUNT(*) as count FROM service_requests WHERE customer_id = $user_id AND status = 'Pending'")->fetch_assoc()['count'];

// Check if amount column exists
$amount_column_exists = false;
$check_amount = $conn->query("SHOW COLUMNS FROM service_requests LIKE 'amount'");
if ($check_amount->num_rows > 0) {
    $amount_column_exists = true;
    $total_spent = $conn->query("SELECT SUM(amount) as total FROM service_requests WHERE customer_id = $user_id AND status='Paid'")->fetch_assoc()['total'] ?? 0;
} else {
    $total_spent = 0;
}

// FIXED: Check if created_at and updated_at columns exist
$created_at_exists = false;
$updated_at_exists = false;
$check_created = $conn->query("SHOW COLUMNS FROM users LIKE 'created_at'");
$check_updated = $conn->query("SHOW COLUMNS FROM users LIKE 'updated_at'");
if ($check_created->num_rows > 0) $created_at_exists = true;
if ($check_updated->num_rows > 0) $updated_at_exists = true;

// Get member since date
$member_since = 'Unknown';
$last_updated = 'Never';

if ($created_at_exists && isset($user_data['created_at']) && $user_data['created_at']) {
    $member_since = date('M d, Y', strtotime($user_data['created_at']));
} else {
    // Use first service request date if available
    $first_request = $conn->query("SELECT created_at FROM service_requests WHERE customer_id = $user_id ORDER BY created_at ASC LIMIT 1");
    if ($first_request && $first_request->num_rows > 0) {
        $first_date = $first_request->fetch_assoc()['created_at'];
        $member_since = date('M d, Y', strtotime($first_date));
    }
}

if ($updated_at_exists && isset($user_data['updated_at']) && $user_data['updated_at']) {
    $last_updated = date('M d, Y', strtotime($user_data['updated_at']));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - Home Fix</title>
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

        .notification-badge {
            background: #ff4757;
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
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

        /* Emergency Card Full Width */
        .emergency-section {
            margin-bottom: 2rem;
        }

        .emergency-card-full {
            background: linear-gradient(135deg, #ff6b6b, #ff5252, #e74c3c);
            color: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 8px 30px rgba(255, 107, 107, 0.3);
            transition: all 0.3s ease;
            border: 1px solid rgba(255,255,255,0.2);
            position: relative;
            overflow: hidden;
        }

        .emergency-card-full::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 150px;
            height: 150px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            transform: translate(50px, -50px);
        }

        .emergency-card-full:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(255, 107, 107, 0.4);
        }

        .emergency-content {
            display: grid;
            grid-template-columns: auto 1fr auto;
            align-items: center;
            gap: 2rem;
            position: relative;
            z-index: 1;
        }

        .emergency-card-full .card-icon {
            font-size: 3.5rem;
            color: white;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        .card-info .card-title {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .card-info .card-description {
            font-size: 1rem;
            opacity: 0.9;
            line-height: 1.4;
        }

        .card-button-large {
            background: rgba(255,255,255,0.2);
            color: white;
            border: 2px solid rgba(255,255,255,0.3);
            padding: 1rem 2rem;
            border-radius: 10px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            font-size: 1.1rem;
            white-space: nowrap;
        }

        .card-button-large:hover {
            background: rgba(255,255,255,0.3);
            border-color: rgba(255,255,255,0.5);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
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

        /* Hidden sections */
        .section-content {
            display: none;
        }

        .section-content.active {
            display: block;
        }

        /* Statistics Cards */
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
            text-align: center;
        }

        .stat-card:hover {
            transform: translateY(-3px);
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

        /* Profile Card */
        .profile-card {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .profile-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            transform: translate(30px, -30px);
        }

        .profile-avatar {
            width: 80px;
            height: 80px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin-bottom: 1rem;
        }

        .profile-name {
            font-size: 1.8rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .profile-email {
            opacity: 0.9;
            margin-bottom: 1rem;
        }

        .profile-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .profile-stat {
            text-align: center;
            padding: 1rem;
            background: rgba(255,255,255,0.1);
            border-radius: 8px;
        }

        .profile-stat-number {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 0.25rem;
        }

        .profile-stat-label {
            font-size: 0.8rem;
            opacity: 0.8;
        }

        /* Services Grid */
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .service-item {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 1.5rem 1rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .service-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(46, 134, 222, 0.2), transparent);
            transition: left 0.5s;
        }

        .service-item:hover::before {
            left: 100%;
        }

        .service-item:hover {
            background: #2e86de;
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(46, 134, 222, 0.3);
            border-color: #2e86de;
        }

        .service-icon {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 1;
        }

        .service-name {
            font-weight: 600;
            font-size: 0.9rem;
            position: relative;
            z-index: 1;
        }

        /* Form Styling */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
            position: relative;
        }

        .form-group label .required {
            color: #dc3545;
            margin-left: 3px;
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
            position: relative;
        }

        .submit-button:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(46, 134, 222, 0.3);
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

        .status-in-progress {
            background: #d4edda;
            color: #155724;
        }

        .status-completed {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-paid {
            background: #d4edda;
            color: #155724;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .status-rejected {
            background: #f5c6cb;
            color: #721c24;
        }

        .status-emergency {
            background: #ff6b6b;
            color: white;
        }

        /* Info Box */
        .info-box {
            background: #e3f0fd;
            border: 1px solid #2e86de;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            color: #1458a6;
        }

        .info-box .info-title {
            font-weight: bold;
            margin-bottom: 0.5rem;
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

            .form-grid {
                grid-template-columns: 1fr;
            }

            .services-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .emergency-content {
                grid-template-columns: 1fr;
                text-align: center;
                gap: 1.5rem;
            }
            
            .card-info .card-title {
                font-size: 1.3rem;
            }
            
            .card-info .card-description {
                font-size: 0.9rem;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .profile-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .app-header {
                padding: 1rem;
                flex-direction: column;
                gap: 1rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .profile-stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="app-header">
        <div class="logo">🏠 Home Fix</div>
        <div class="header-right">
            <div class="notification-badge">
                <?php echo $bookings_result->num_rows; ?>
            </div>
            <div class="user-profile">
                <span>👤 <?php echo htmlspecialchars($_SESSION['username']); ?></span>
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
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="nav-item active" data-section="dashboard">
                <span>🏠 Dashboard</span>
            </div>
            <div class="nav-item" data-section="services">
                <span>🛠️ Services</span>
            </div>
            <div class="nav-item" data-section="bookings">
                <span>📅 My Bookings</span>
            </div>
            <div class="nav-item" data-section="profile">
                <span>👤 Profile</span>
            </div>
            <div class="nav-item" data-section="reviews">
                <span>⭐ Reviews</span>
            </div>
            <div class="nav-item" data-section="support">
                <span>💬 Support</span>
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
                    <p>Ready to get your home fixed? Browse our services and book instantly.</p>
                </div>
            </div>

            <!-- Customer Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">📋</div>
                    <div class="stat-number"><?php echo $total_requests; ?></div>
                    <div class="stat-label">Total Requests</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">✅</div>
                    <div class="stat-number"><?php echo $completed_services; ?></div>
                    <div class="stat-label">Completed Services</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">⏳</div>
                    <div class="stat-number"><?php echo $pending_requests; ?></div>
                    <div class="stat-label">Pending Requests</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">💰</div>
                    <div class="stat-number">₹<?php echo number_format($total_spent); ?></div>
                    <div class="stat-label">Total Spent</div>
                </div>
            </div>

            <!-- Emergency Card Full Width -->
            <div class="emergency-section">
                <div class="emergency-card-full">
                    <div class="emergency-content">
                        <div class="card-icon">🚨</div>
                        <div class="card-info">
                            <div class="card-title">Emergency Service Available 24/7</div>
                            <div class="card-description">Need urgent help? Get priority booking with immediate response. Critical repairs handled within 30 minutes.</div>
                        </div>
                        <div class="card-action">
                            <a href="emergency_service.php" class="card-button-large">🚨 Book Emergency Now</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Dashboard Section -->
            <div id="dashboard-section" class="section-content active">
                <!-- Available Services -->
                <div class="content-section">
                    <h2 class="section-title">🛠️ Available Services</h2>
                    <div class="services-grid">
                        <div class="service-item" onclick="selectService('Plumber')">
                            <div class="service-icon">🔧</div>
                            <div class="service-name">Plumber</div>
                        </div>
                        <div class="service-item" onclick="selectService('Electrician')">
                            <div class="service-icon">⚡</div>
                            <div class="service-name">Electrician</div>
                        </div>
                        <div class="service-item" onclick="selectService('Painter')">
                            <div class="service-icon">🎨</div>
                            <div class="service-name">Painter</div>
                        </div>
                        <div class="service-item" onclick="selectService('Carpenter')">
                            <div class="service-icon">🔨</div>
                            <div class="service-name">Carpenter</div>
                        </div>
                        <div class="service-item" onclick="selectService('Mechanic')">
                            <div class="service-icon">🔧</div>
                            <div class="service-name">Mechanic</div>
                        </div>
                        <div class="service-item" onclick="selectService('AC Repair')">
                            <div class="service-icon">❄️</div>
                            <div class="service-name">AC Repair</div>
                        </div>
                        <div class="service-item" onclick="selectService('House Cleaning')">
                            <div class="service-icon">🧹</div>
                            <div class="service-name">Cleaning</div>
                        </div>
                        <div class="service-item" onclick="selectService('Gardening')">
                            <div class="service-icon">🌱</div>
                            <div class="service-name">Gardening</div>
                        </div>
                    </div>
                </div>

                <!-- Request Service Form -->
                <div class="content-section">
                    <h2 class="section-title">📋 Request a Service</h2>
                    
                    <div class="info-box">
                        <div class="info-title">💡 How Payment Works:</div>
                        <div>• Request service for FREE (no upfront payment)</div>
                        <div>• Service provider will accept/reject your request</div>
                        <div>• After service completion, provider will process payment</div>
                        <div>• You'll receive payment confirmation</div>
                    </div>

                    <form action="request_service.php" method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="service_type">Service Type <span class="required">*</span></label>
                                <select name="service_type" id="service_type" required>
                                    <option value="">Select service</option>
                                    <option value="Plumber">🔧 Plumber</option>
                                    <option value="Electrician">⚡ Electrician</option>
                                    <option value="Painter">🎨 Painter</option>
                                    <option value="Carpenter">🔨 Carpenter</option>
                                    <option value="Mechanic">🔧 Mechanic</option>
                                    <option value="AC Repair">❄️ AC Repair</option>
                                    <option value="House Cleaning">🧹 House Cleaning</option>
                                    <option value="Gardening">🌱 Gardening</option>
                                    <option value="Other">🛠️ Other</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="preferred_time">Preferred Date & Time <span class="required">*</span></label>
                                <input type="datetime-local" name="preferred_time" id="preferred_time" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="description">Description <span class="required">*</span></label>
                            <textarea name="description" id="description" rows="4" placeholder="Describe your issue in detail..." required minlength="10" maxlength="500"></textarea>
                        </div>
                        <div class="form-group">
                            <label for="address">Contact Address <span class="required">*</span></label>
                            <textarea name="address" id="address" rows="2" placeholder="Your full address for service..." required minlength="5" maxlength="200"></textarea>
                        </div>
                        <div class="form-group">
                            <label for="phone">Contact Phone <span class="required">*</span></label>
                            <input type="tel" name="phone" id="phone" placeholder="Your phone number" required pattern="[0-9]{10}" minlength="10" maxlength="10">
                        </div>
                        <button type="submit" class="submit-button">🚀 Request Service (FREE)</button>
                    </form>
                </div>
            </div>

            <!-- Services Section -->
            <div id="services-section" class="section-content">
                <div class="content-section">
                    <h2 class="section-title">🛠️ All Available Services</h2>
                    <div class="services-grid">
                        <div class="service-item" onclick="selectService('Plumber')">
                            <div class="service-icon">🔧</div>
                            <div class="service-name">Plumber</div>
                        </div>
                        <div class="service-item" onclick="selectService('Electrician')">
                            <div class="service-icon">⚡</div>
                            <div class="service-name">Electrician</div>
                        </div>
                        <div class="service-item" onclick="selectService('Painter')">
                            <div class="service-icon">🎨</div>
                            <div class="service-name">Painter</div>
                        </div>
                        <div class="service-item" onclick="selectService('Carpenter')">
                            <div class="service-icon">🔨</div>
                            <div class="service-name">Carpenter</div>
                        </div>
                        <div class="service-item" onclick="selectService('Mechanic')">
                            <div class="service-icon">🔧</div>
                            <div class="service-name">Mechanic</div>
                        </div>
                        <div class="service-item" onclick="selectService('AC Repair')">
                            <div class="service-icon">❄️</div>
                            <div class="service-name">AC Repair</div>
                        </div>
                        <div class="service-item" onclick="selectService('House Cleaning')">
                            <div class="service-icon">🧹</div>
                            <div class="service-name">Cleaning</div>
                        </div>
                        <div class="service-item" onclick="selectService('Gardening')">
                            <div class="service-icon">🌱</div>
                            <div class="service-name">Gardening</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Booking History Section -->
            <div id="bookings-section" class="section-content">
                <div class="content-section">
                    <h2 class="section-title">📅 My Service Requests & Bookings</h2>
                    
                    <div class="info-box">
                        <div class="info-title">📋 Request Status Guide:</div>
                        <div><span class="status-badge status-pending">Pending</span> - Waiting for service provider response</div>
                        <div><span class="status-badge status-accepted">Accepted</span> - Provider accepted your request</div>
                        <div><span class="status-badge status-in-progress">In Progress</span> - Service is being performed</div>
                        <div><span class="status-badge status-completed">Completed</span> - Service done, payment pending</div>
                        <div><span class="status-badge status-paid">Paid</span> - Service completed and paid</div>
                    </div>

                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Service</th>
                                <th>Date & Time</th>
                                <th>Status</th>
                                <th>Provider</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            mysqli_data_seek($bookings_result, 0);
                            
                            if ($bookings_result->num_rows > 0) {
                                while($booking = $bookings_result->fetch_assoc()) {
                                    $statusClass = 'status-' . strtolower(str_replace(' ', '-', $booking['status']));
                                    
                                    // Handle NULL preferred_time properly
                                    $dateDisplay = 'Not specified';
                                    if ($booking['preferred_time'] && $booking['preferred_time'] !== '0000-00-00 00:00:00') {
                                        $dateDisplay = date('M d, Y h:i A', strtotime($booking['preferred_time']));
                                    } elseif ($booking['created_at']) {
                                        $dateDisplay = date('M d, Y h:i A', strtotime($booking['created_at'])) . ' (Created)';
                                    }
                                    
                                    echo "<tr>
                                            <td><strong>".htmlspecialchars($booking['service_type'])."</strong><br>
                                                <small>".substr(htmlspecialchars($booking['description']), 0, 50)."...</small>
                                            </td>
                                            <td>$dateDisplay</td>
                                            <td><span class='status-badge $statusClass'>".htmlspecialchars($booking['status'])."</span></td>
                                            <td>".(($booking['provider_name']) ? htmlspecialchars($booking['provider_name']) : '<em>Not assigned yet</em>')."</td>
                                            <td>".(($booking['amount']) ? '₹'.number_format($booking['amount'], 2) : '<em>TBD</em>')."</td>
                                        </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5' style='text-align: center; color: #666; padding: 2rem;'>
                                        No service requests yet.<br>
                                        <small>Click on a service above to make your first booking!</small>
                                      </td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- FIXED: Profile Section -->
            <div id="profile-section" class="section-content">
                <!-- Profile Card -->
                <div class="profile-card">
                    <div class="profile-avatar">👤</div>
                    <div class="profile-name"><?php echo htmlspecialchars($user_data['username']); ?></div>
                    <div class="profile-email"><?php echo htmlspecialchars($user_data['email'] ?? 'No email provided'); ?></div>
                    <div class="profile-stats">
                        <div class="profile-stat">
                            <div class="profile-stat-number"><?php echo $total_requests; ?></div>
                            <div class="profile-stat-label">Total Services</div>
                        </div>
                        <div class="profile-stat">
                            <div class="profile-stat-number"><?php echo $completed_services; ?></div>
                            <div class="profile-stat-label">Completed</div>
                        </div>
                        <div class="profile-stat">
                            <div class="profile-stat-number">₹<?php echo number_format($total_spent); ?></div>
                            <div class="profile-stat-label">Total Spent</div>
                        </div>
                        <div class="profile-stat">
                            <div class="profile-stat-number"><?php 
                                echo $created_at_exists && isset($user_data['created_at']) && $user_data['created_at'] 
                                     ? date('M Y', strtotime($user_data['created_at'])) 
                                     : 'N/A'; 
                            ?></div>
                            <div class="profile-stat-label">Member Since</div>
                        </div>
                    </div>
                </div>

                <!-- Edit Profile Form -->
                <!-- Edit Profile Form with Enhanced Validation -->
<div class="content-section">
    <h2 class="section-title">✏️ Edit Profile Information</h2>
    <form id="profileUpdateForm" action="profile_handler.php" method="POST" novalidate>
        <input type="hidden" name="action" value="update_profile">
        <div class="form-grid">
            <div class="form-group">
                <label for="username">Username <span class="required">*</span></label>
                <input type="text" name="username" id="profile_username" value="<?php echo htmlspecialchars($user_data['username']); ?>" required minlength="3" maxlength="50">
            </div>
            <div class="form-group">
                <label for="email">Email Address <span class="required">*</span></label>
                <input type="email" name="email" id="profile_email" value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>" placeholder="your@email.com" required>
            </div>
        </div>
        <div class="form-group">
            <label for="phone">Phone Number <span class="required">*</span></label>
            <input type="tel" name="phone" id="profile_phone" value="<?php echo htmlspecialchars($user_data['phone'] ?? ''); ?>" placeholder="Your 10-digit phone number" required pattern="[0-9]{10}" minlength="10" maxlength="10">
        </div>
        <div class="form-group">
            <label for="address">Address</label>
            <textarea name="address" id="profile_address" rows="3" placeholder="Your full address" maxlength="300"><?php echo htmlspecialchars($user_data['address'] ?? ''); ?></textarea>
        </div>
        <div class="form-group">
            <label for="preferences">Service Preferences</label>
            <textarea name="preferences" id="profile_preferences" rows="2" placeholder="Any special preferences or notes for service providers" maxlength="500"><?php echo htmlspecialchars($user_data['preferences'] ?? ''); ?></textarea>
        </div>
        <button type="submit" id="profileSubmitBtn" class="submit-button">
            <span class="loading"><span class="spinner"></span></span>
            <span class="text">💾 Update Profile</span>
        </button>
    </form>
</div>
 

                <!-- FIXED: Account Information -->
                <div class="content-section">
                    <h2 class="section-title">📊 Account Information</h2>
                    <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px;">
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; font-size: 0.9rem;">
                            <div><strong>Account Status:</strong> <span style="color: #28a745;">✅ Active</span></div>
                            <div><strong>Account Type:</strong> Customer</div>
                            <div><strong>Member Since:</strong> <?php echo $member_since; ?></div>
                            <div><strong>Last Updated:</strong> <?php echo $last_updated; ?></div>
                            <div><strong>Total Bookings:</strong> <?php echo $total_requests; ?></div>
                            <div><strong>Success Rate:</strong> <?php echo $total_requests > 0 ? round(($completed_services / $total_requests) * 100, 1) : 0; ?>%</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Reviews Section -->
            <div id="reviews-section" class="section-content">
                <div class="content-section">
                    <h2 class="section-title">⭐ Service Reviews</h2>
                    
                    <div class="info-box">
                        <div class="info-title">💡 Review System:</div>
                        <div>• Rate completed services from 1-5 stars</div>
                        <div>• Help other customers make informed decisions</div>
                        <div>• Provide feedback to improve service quality</div>
                        <div>• Reviews are visible to service providers</div>
                    </div>

                    <div style="text-align: center; color: #666; padding: 2rem;">
                        <p>Complete a service to leave your first review!</p>
                        <small>Reviews will appear here after you rate completed services.</small>
                    </div>
                </div>
            </div>

            <!-- Support Section -->
            <div id="support-section" class="section-content">
                <div class="content-section">
                    <h2 class="section-title">💬 Help & Support</h2>
                    
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
                        <div style="background: white; border-radius: 12px; padding: 1.5rem; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center;">
                            <div style="font-size: 3rem; margin-bottom: 1rem; color: #2e86de;">📞</div>
                            <div style="font-size: 1.2rem; font-weight: bold; margin-bottom: 0.5rem;">Phone Support</div>
                            <div style="color: #666; margin-bottom: 1rem;">Get immediate help from our support team</div>
                            <a href="tel:+919876543210" style="background: #2e86de; color: white; padding: 0.5rem 1rem; border-radius: 6px; text-decoration: none; display: inline-block;">Call Now</a>
                        </div>
                        
                        <div style="background: white; border-radius: 12px; padding: 1.5rem; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #f0f0f0; text-align: center;">
                            <div style="font-size: 3rem; margin-bottom: 1rem; color: #2e86de;">📧</div>
                            <div style="font-size: 1.2rem; font-weight: bold; margin-bottom: 0.5rem;">Email Support</div>
                            <div style="color: #666; margin-bottom: 1rem;">Send us your questions via email</div>
                            <a href="mailto:support@homefix.com" style="background: #2e86de; color: white; padding: 0.5rem 1rem; border-radius: 6px; text-decoration: none; display: inline-block;">Send Email</a>
                        </div>
                    </div>
                    
                    <!-- FAQ Section -->
                    <div style="background: #f8f9fa; padding: 2rem; border-radius: 12px; margin-top: 2rem;">
                        <h3 style="margin-bottom: 1rem; color: #2e86de;">❓ Frequently Asked Questions</h3>
                        <div>
                            <details style="margin-bottom: 1rem;">
                                <summary style="font-weight: bold; cursor: pointer; padding: 0.5rem 0;">How do I cancel a service request?</summary>
                                <p style="padding: 0.5rem 0; color: #666;">You can cancel pending requests by contacting our support team. Once a provider accepts your request, cancellation may involve charges.</p>
                            </details>
                            <details style="margin-bottom: 1rem;">
                                <summary style="font-weight: bold; cursor: pointer; padding: 0.5rem 0;">When do I pay for services?</summary>
                                <p style="padding: 0.5rem 0; color: #666;">Payment is collected by the service provider after the work is completed. No upfront payment required for regular bookings.</p>
                            </details>
                            <details style="margin-bottom: 1rem;">
                                <summary style="font-weight: bold; cursor: pointer; padding: 0.5rem 0;">How do I track my service request?</summary>
                                <p style="padding: 0.5rem 0; color: #666;">Check the "My Bookings" section to see real-time status updates of all your service requests.</p>
                            </details>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- JavaScript -->
    <script>
        // Global function to show sections
        function showSection(sectionName) {
            // Hide all sections
            const allSections = document.querySelectorAll('.section-content');
            allSections.forEach(section => {
                section.classList.remove('active');
            });
            
            // Show target section
            const targetSection = document.getElementById(sectionName + '-section');
            if (targetSection) {
                targetSection.classList.add('active');
            }
            
            // Update navigation active state
            const navItems = document.querySelectorAll('.nav-item[data-section]');
            navItems.forEach(item => {
                item.classList.remove('active');
            });
            
            // Find and activate the correct nav item
            const activeNavItem = document.querySelector(`[data-section="${sectionName}"]`);
            if (activeNavItem) {
                activeNavItem.classList.add('active');
            }
        }

        // Global function to select service
        function selectService(serviceName) {
            // Switch to dashboard section
            showSection('dashboard');
            
            // Wait a moment for section to load
            setTimeout(() => {
                // Set the service in dropdown
                const serviceDropdown = document.getElementById('service_type');
                if (serviceDropdown) {
                    serviceDropdown.value = serviceName;
                }
                
                // Scroll to the form
                const bookingForm = document.querySelector('#dashboard-section .content-section:last-child');
                if (bookingForm) {
                    bookingForm.scrollIntoView({ 
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
                
            }, 150);
        }

        // Initialize dashboard when page loads
        document.addEventListener('DOMContentLoaded', function() {
            // Set up navigation click handlers
            const navItems = document.querySelectorAll('.nav-item[data-section]');
            navItems.forEach(item => {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    const section = this.getAttribute('data-section');
                    if (section) {
                        showSection(section);
                    }
                });
            });
            
            // Show dashboard by default
            showSection('dashboard');
            
            // Auto-hide system messages
            const messages = document.querySelectorAll('.message');
            messages.forEach(msg => {
                setTimeout(() => {
                    if (msg && msg.parentNode) {
                        msg.style.opacity = '0';
                        setTimeout(() => {
                            if (msg.parentNode) {
                                msg.remove();
                            }
                        }, 500);
                    }
                }, 5000);
            });
        });
    </script>
</body>
</html>

<?php
$conn->close();
?>
