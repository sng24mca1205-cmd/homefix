<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'provider') {
    header("Location: login.html");
    exit();
}

$conn = new mysqli("localhost", "root", "", "home_services");
if ($conn->connect_error) { 
    die("Connection failed: ".$conn->connect_error); 
}

$provider_username = $_SESSION['username'];

// Get provider ID
$sql = "SELECT id FROM users WHERE username=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $provider_username);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$provider_id = $row['id'];

// Check if new columns exist
$amount_column_exists = false;
$provider_id_column_exists = false;

$check_amount = $conn->query("SHOW COLUMNS FROM service_requests LIKE 'amount'");
if ($check_amount->num_rows > 0) {
    $amount_column_exists = true;
}

$check_provider_id = $conn->query("SHOW COLUMNS FROM service_requests LIKE 'provider_id'");
if ($check_provider_id->num_rows > 0) {
    $provider_id_column_exists = true;
}

// Get dashboard stats with proper column checking
$pending_requests = $conn->query("SELECT COUNT(*) as count FROM service_requests WHERE status='Pending'")->fetch_assoc()['count'];

if ($provider_id_column_exists) {
    $today_jobs_query = "SELECT COUNT(*) as count FROM service_requests WHERE provider_id=$provider_id AND DATE(created_at) = CURDATE()";
    $completed_jobs_query = "SELECT COUNT(*) as count FROM service_requests WHERE provider_id=$provider_id AND status='Completed'";
    
    $today_jobs = $conn->query($today_jobs_query)->fetch_assoc()['count'];
    $completed_jobs = $conn->query($completed_jobs_query)->fetch_assoc()['count'];
} else {
    // Fallback when provider_id column doesn't exist
    $today_jobs = 0;
    $completed_jobs = $conn->query("SELECT COUNT(*) as count FROM service_requests WHERE status='Completed'")->fetch_assoc()['count'];
}

if ($amount_column_exists && $provider_id_column_exists) {
    $earnings_query = "SELECT SUM(amount) as total FROM service_requests WHERE provider_id=$provider_id AND status='Paid'";
    $total_earnings = $conn->query($earnings_query)->fetch_assoc()['total'] ?? 0;
} else {
    $total_earnings = 0; // Default when columns don't exist
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Provider Dashboard - Home Fix</title>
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

        .online-status {
            background: #00d26a;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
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

        /* Action Buttons */
        .accept-btn {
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

        .accept-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        .reject-btn {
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
        }

        .reject-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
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

        /* Database Setup Button */
        .setup-btn {
            background: linear-gradient(135deg, #2e86de, #4facfe);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            display: inline-block;
            margin: 1rem 0;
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
        <div class="logo">🏠 Home Fix Provider</div>
        <div class="header-right">
            <div class="online-status">Online</div>
            <div class="notification-badge"><?php echo $pending_requests; ?></div>
            <div class="user-profile">
                <span>👨‍🔧 <?php echo htmlspecialchars($_SESSION['username']); ?></span>
            </div>
        </div>
    </header>

    <div class="main-container">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="nav-item active" onclick="showSection('dashboard')">
                <span>🏠 Dashboard</span>
            </div>
            <div class="nav-item" onclick="showSection('requests')">
                <span>📋 New Requests</span>
            </div>
            <div class="nav-item" onclick="showSection('jobs')">
                <span>⚒️ My Jobs</span>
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
                    <p>Ready to serve customers and grow your business today.</p>
                </div>
            </div>

            <?php if (!$amount_column_exists || !$provider_id_column_exists): ?>
            <!-- Database Setup Alert -->
            <div class="alert-box">
                <strong>⚠️ Database Setup Required:</strong> 
                To unlock all provider features (earnings tracking, job management, etc.), please update your database.
                <br><br>
                <strong>Run these SQL commands in phpMyAdmin:</strong>
                <br>
                <code style="background: #f8f9fa; padding: 0.5rem; border-radius: 4px; display: block; margin: 0.5rem 0;">
                    ALTER TABLE service_requests ADD COLUMN provider_id INT DEFAULT NULL;<br>
                    ALTER TABLE service_requests ADD COLUMN amount DECIMAL(10,2) DEFAULT NULL;<br>
                    ALTER TABLE service_requests ADD COLUMN accepted_at TIMESTAMP NULL;<br>
                    ALTER TABLE service_requests ADD COLUMN preferred_time DATETIME DEFAULT NULL;<br>
                    ALTER TABLE service_requests ADD COLUMN address TEXT DEFAULT NULL;<br>
                    ALTER TABLE service_requests ADD COLUMN phone VARCHAR(20) DEFAULT NULL;
                </code>
            </div>
            <?php else: ?>
            <div class="alert-box info">
                <strong>✅ Database Ready:</strong> All features are available!
            </div>
            <?php endif; ?>

            <!-- Stats Dashboard -->
            <div id="dashboard-section" class="section-content">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">📋</div>
                        <div class="stat-number"><?php echo $pending_requests; ?></div>
                        <div class="stat-label">New Requests</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">⚒️</div>
                        <div class="stat-number"><?php echo $today_jobs; ?></div>
                        <div class="stat-label"><?php echo $provider_id_column_exists ? "Today's Jobs" : "Accepted Jobs"; ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">✅</div>
                        <div class="stat-number"><?php echo $completed_jobs; ?></div>
                        <div class="stat-label">Completed Jobs</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">💰</div>
                        <div class="stat-number">₹<?php echo number_format($total_earnings); ?></div>
                        <div class="stat-label"><?php echo ($amount_column_exists && $provider_id_column_exists) ? "Total Earnings" : "Earnings (Setup DB)"; ?></div>
                    </div>
                </div>

                <!-- Available Requests -->
                <div class="content-section">
                    <h2 class="section-title">📋 Available Service Requests</h2>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Service</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT sr.id, u.username AS customer_name, sr.service_type, sr.description, sr.status
                                    FROM service_requests sr 
                                    JOIN users u ON sr.customer_id = u.id 
                                    WHERE sr.status='Pending'
                                    ORDER BY sr.created_at DESC";
                            
                            $result = $conn->query($sql);
                            if ($result && $result->num_rows > 0) {
                                while($row = $result->fetch_assoc()){
                                    echo "<tr>
                                            <td><strong>".htmlspecialchars($row['customer_name'])."</strong></td>
                                            <td>".htmlspecialchars($row['service_type'])."</td>
                                            <td>".htmlspecialchars($row['description'])."</td>
                                            <td><span class='status-badge status-pending'>".htmlspecialchars($row['status'])."</span></td>
                                            <td>
                                                <a href='accept_request.php?id=".$row['id']."' class='accept-btn'>✅ Accept</a>
                                                <a href='reject_request.php?id=".$row['id']."' class='reject-btn' onclick='return confirm(\"Are you sure you want to reject this request?\")'>❌ Reject</a>
                                            </td>
                                        </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5' style='text-align: center; color: #666; padding: 2rem;'>
                                        <div style='font-size: 3rem; margin-bottom: 1rem;'>📭</div>
                                        <div>No pending requests at the moment.</div>
                                        <div style='font-size: 0.9rem; color: #999; margin-top: 0.5rem;'>New requests will appear here when customers book services.</div>
                                      </td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- New Requests Section -->
            <div id="requests-section" class="section-content" style="display: none;">
                <div class="content-section">
                    <h2 class="section-title">📋 All New Requests</h2>
                    <p style="margin-bottom: 1rem; color: #666;">
                        Accept requests that match your skills and availability. Response time affects your ratings.
                    </p>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Service Type</th>
                                <th>Full Description</th>
                                <th>Requested Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT sr.id, u.username AS customer_name, sr.service_type, sr.description, sr.created_at
                                    FROM service_requests sr 
                                    JOIN users u ON sr.customer_id = u.id 
                                    WHERE sr.status='Pending'
                                    ORDER BY sr.created_at DESC";
                            
                            $result = $conn->query($sql);
                            if ($result && $result->num_rows > 0) {
                                while($row = $result->fetch_assoc()){
                                    echo "<tr>
                                            <td><strong>".htmlspecialchars($row['customer_name'])."</strong></td>
                                            <td>
                                                <span style='background: #e3f0fd; color: #2e86de; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem;'>
                                                    ".htmlspecialchars($row['service_type'])."
                                                </span>
                                            </td>
                                            <td>".htmlspecialchars($row['description'])."</td>
                                            <td>".date('M d, Y h:i A', strtotime($row['created_at']))."</td>
                                            <td>
                                                <a href='accept_request.php?id=".$row['id']."' class='accept-btn'>✅ Accept Request</a>
                                                <a href='reject_request.php?id=".$row['id']."' class='reject-btn' onclick='return confirm(\"Are you sure you want to reject this request?\")'>❌ Decline</a>
                                            </td>
                                        </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5' style='text-align: center; color: #666; padding: 3rem;'>
                                        <div style='font-size: 4rem; margin-bottom: 1rem;'>📋</div>
                                        <div style='font-size: 1.2rem; font-weight: bold; margin-bottom: 0.5rem;'>No New Requests</div>
                                        <div>Check back later for new service requests from customers.</div>
                                      </td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- My Jobs Section -->
            <div id="jobs-section" class="section-content" style="display: none;">
                <div class="content-section">
                    <h2 class="section-title">⚒️ My Accepted Jobs</h2>
                    <?php if (!$provider_id_column_exists): ?>
                        <div class="alert-box">
                            <strong>⚠️ Feature Unavailable:</strong> Job tracking requires database update. Please run the SQL commands shown above.
                        </div>
                    <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Service</th>
                                <th>Status</th>
                                <th>Date Accepted</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT sr.id, u.username AS customer_name, sr.service_type, sr.status, sr.accepted_at
                                    FROM service_requests sr 
                                    JOIN users u ON sr.customer_id = u.id 
                                    WHERE sr.provider_id = $provider_id AND sr.status IN ('Accepted', 'In Progress', 'Completed')
                                    ORDER BY sr.accepted_at DESC";
                            
                            $result = $conn->query($sql);
                            if ($result && $result->num_rows > 0) {
                                while($row = $result->fetch_assoc()){
                                    $statusClass = 'status-' . strtolower(str_replace(' ', '-', $row['status']));
                                    echo "<tr>
                                            <td><strong>".htmlspecialchars($row['customer_name'])."</strong></td>
                                            <td>".htmlspecialchars($row['service_type'])."</td>
                                            <td><span class='status-badge $statusClass'>".htmlspecialchars($row['status'])."</span></td>
                                            <td>".($row['accepted_at'] ? date('M d, Y h:i A', strtotime($row['accepted_at'])) : 'N/A')."</td>
                                            <td>";
                                    
                                    if($row['status'] == 'Accepted') {
                                        echo "<a href='start_job.php?id=".$row['id']."' class='accept-btn'>🚀 Start Job</a>";
                                    } elseif($row['status'] == 'In Progress') {
                                        echo "<a href='complete_job.php?id=".$row['id']."' class='accept-btn'>✅ Mark Complete</a>";
                                    } else {
                                        echo "<span style='color: #666; font-size: 0.8rem;'>Job Completed</span>";
                                    }
                                    
                                    echo "</td>
                                        </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5' style='text-align: center; color: #666; padding: 3rem;'>
                                        <div style='font-size: 4rem; margin-bottom: 1rem;'>⚒️</div>
                                        <div style='font-size: 1.2rem; font-weight: bold; margin-bottom: 0.5rem;'>No Accepted Jobs</div>
                                        <div>Accept requests from the 'New Requests' section to see them here.</div>
                                      </td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            </div>

            <a class="logout-btn" href="logout.php">🚪 Logout</a>
        </main>
    </div>

    <script>
        function showSection(section) {
            // Hide all sections
            const sections = document.querySelectorAll('.section-content');
            sections.forEach(s => s.style.display = 'none');
            
            // Show selected section
            document.getElementById(section + '-section').style.display = 'block';
            
            // Update nav active state
            const navItems = document.querySelectorAll('.nav-item');
            navItems.forEach(item => item.classList.remove('active'));
            event.target.closest('.nav-item').classList.add('active');
        }

        // Show dashboard by default
        document.addEventListener('DOMContentLoaded', function() {
            showSection('dashboard');
        });
    </script>
</body>
</html>

<?php
$conn->close();
?>
