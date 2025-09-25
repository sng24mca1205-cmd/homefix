<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.html");
    exit();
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

        .nav-item i {
            margin-right: 0.75rem;
            width: 20px;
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

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .action-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            border: 1px solid #f0f0f0;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        }

        .emergency-card {
            background: linear-gradient(135deg, #ff6b6b, #ff5252);
            color: white;
        }

        .emergency-card .card-icon {
            color: white;
        }

        .subscribe-card {
            background: linear-gradient(135deg, #4ecdc4, #44a08d);
            color: white;
        }

        .subscribe-card .card-icon {
            color: white;
        }

        .card-icon {
            font-size: 2.5rem;
            color: #2e86de;
            margin-bottom: 1rem;
        }

        .card-title {
            font-size: 1.2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }

        .card-description {
            opacity: 0.8;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }

        .card-button {
            background: rgba(255,255,255,0.2);
            color: currentColor;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
        }

        .card-button:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-2px);
        }

        .normal-card .card-button {
            background: #2e86de;
            color: white;
        }

        .normal-card .card-button:hover {
            background: #1458a6;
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

        /* Services Grid */
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 1rem;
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
        }

        .service-item:hover {
            background: #2e86de;
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(46, 134, 222, 0.3);
        }

        .service-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .service-name {
            font-weight: 600;
            font-size: 0.9rem;
        }

        /* Form Styling */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }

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

        /* Payment Button */
        .pay-button {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            font-size: 0.8rem;
            transition: all 0.3s ease;
        }

        .pay-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        /* Chat Section */
        .chat-container {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 1.5rem;
            margin-top: 1rem;
        }

        .chat-messages {
            background: white;
            border-radius: 8px;
            padding: 1rem;
            max-height: 200px;
            overflow-y: auto;
            margin-bottom: 1rem;
            border: 1px solid #e9ecef;
        }

        .chat-message {
            margin-bottom: 1rem;
            padding: 0.5rem;
        }

        .chat-message.agent {
            background: #e3f0fd;
            border-radius: 8px 8px 8px 2px;
        }

        .chat-message.user {
            background: #2e86de;
            color: white;
            border-radius: 8px 8px 2px 8px;
            margin-left: 2rem;
        }

        .chat-input-container {
            display: flex;
            gap: 1rem;
        }

        .chat-input {
            flex: 1;
            padding: 0.75rem;
            border: 2px solid #e9ecef;
            border-radius: 25px;
            outline: none;
        }

        .chat-send {
            background: #2e86de;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            cursor: pointer;
            font-weight: bold;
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

            .quick-actions {
                grid-template-columns: 1fr;
            }

            .services-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .app-header {
                padding: 1rem;
                flex-direction: column;
                gap: 1rem;
            }

            .welcome-section {
                padding: 1.5rem;
            }

            .content-section {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="app-header">
        <div class="logo">🏠 Home Fix</div>
        <div class="header-right">
            <div class="notification-badge">3</div>
            <div class="user-profile">
                <span>👤 <?php echo htmlspecialchars($_SESSION['username']); ?></span>
            </div>
        </div>
    </header>

    <div class="main-container">
        <!-- Sidebar -->
        <nav class="sidebar">
            <div class="nav-item active" onclick="showSection('dashboard')">
                <span>🏠 Dashboard</span>
            </div>
            <div class="nav-item" onclick="showSection('services')">
                <span>🛠️ Services</span>
            </div>
            <div class="nav-item" onclick="showSection('bookings')">
                <span>📅 My Bookings</span>
            </div>
            <div class="nav-item" onclick="showSection('profile')">
                <span>👤 Profile</span>
            </div>
            <div class="nav-item" onclick="showSection('reviews')">
                <span>⭐ Reviews</span>
            </div>
            <div class="nav-item" onclick="showSection('chat')">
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

            <!-- Quick Actions -->
            <div class="quick-actions">
                <div class="action-card emergency-card">
                    <div class="card-icon">🚨</div>
                    <div class="card-title">Emergency Service</div>
                    <div class="card-description">Need urgent help? Get priority booking</div>
                    <button class="card-button" onclick="window.location.href='emergency_service.php'">
                        Book Emergency
                    </button>
                </div>
                <div class="action-card subscribe-card">
                    <div class="card-icon">⭐</div>
                    <div class="card-title">Premium Subscription</div>
                    <div class="card-description">Save 20% on all services with monthly plan</div>
                    <form method="POST" action="subscribe_service.php" style="margin:0;">
                        <button name="subscribe" class="card-button">Subscribe Now</button>
                    </form>
                </div>
            </div>

            <!-- Dashboard Content Sections -->
            <div id="dashboard-section" class="section-content">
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
                        <div class="service-item" onclick="selectService('Cleaning')">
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
                    
                    <!-- Payment Process Information -->
                    <div class="info-box">
                        <div class="info-title">💡 How Payment Works:</div>
                        <div>• Request service for FREE (no upfront payment)</div>
                        <div>• Service provider will accept/reject your request</div>
                        <div>• After service completion, provider will process payment</div>
                        <div>• You'll receive payment link to complete transaction</div>
                    </div>

                    <form action="request_service.php" method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Service Type</label>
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
                                <label>Preferred Date & Time</label>
                                <input type="datetime-local" name="preferred_time" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" rows="4" placeholder="Describe your issue in detail..." required></textarea>
                        </div>
                        <div class="form-group">
                            <label>Contact Address</label>
                            <textarea name="address" rows="2" placeholder="Your full address for service..." required></textarea>
                        </div>
                        <div class="form-group">
                            <label>Contact Phone</label>
                            <input type="tel" name="phone" placeholder="Your phone number" required>
                        </div>
                        <button type="submit" class="submit-button">🚀 Request Service (FREE)</button>
                    </form>
                </div>
            </div>

            <!-- Booking History Section -->
            <div id="bookings-section" class="section-content" style="display: none;">
                <div class="content-section">
                    <h2 class="section-title">📅 My Service Requests & Bookings</h2>
                    
                    <!-- Status Information -->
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
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Example bookings array (amount removed from UI only; data may still exist server-side)
                            $bookings = isset($_SESSION['bookings']) ? $_SESSION['bookings'] : [
                                ['service'=>'Plumber','date'=>'2025-09-21 16:00','status'=>'Completed','provider'=>'John Smith','amount'=>'₹500'],
                                ['service'=>'Electrician','date'=>'2025-09-19 15:30','status'=>'Paid','provider'=>'Sarah Johnson','amount'=>'₹650'],
                                ['service'=>'AC Repair','date'=>'2025-09-25 11:00','status'=>'Accepted','provider'=>'Mike Wilson','amount'=>'₹700'],
                                ['service'=>'Painter','date'=>'2025-09-24 14:00','status'=>'Pending','provider'=>'TBD','amount'=>'TBD'],
                                ['service'=>'Carpenter','date'=>'2025-09-22 10:00','status'=>'In Progress','provider'=>'Alex Brown','amount'=>'₹800'],
                            ];
                            foreach ($bookings as $b) {
                                $statusClass = 'status-' . strtolower(str_replace(' ', '-', $b['status']));
                                echo '<tr>
                                    <td><strong>'.htmlspecialchars($b['service']).'</strong></td>
                                    <td>'.htmlspecialchars($b['date']).'</td>
                                    <td><span class="status-badge '.$statusClass.'">'.htmlspecialchars($b['status']).'</span></td>
                                    <td>'.htmlspecialchars($b['provider']).'</td>
                                    <td>';
                                
                                if ($b['status'] === 'Completed') {
                                    echo '<form method="POST" action="make_payment.php" style="display:inline;">
                                            <input type="hidden" name="service" value="'.htmlspecialchars($b['service']).'">
                                            <button type="submit" class="pay-button">💳 Pay Now</button>
                                          </form>';
                                } elseif ($b['status'] === 'Paid') {
                                    echo '<form method="POST" action="repeat_booking.php" style="display:inline;">
                                            <input type="hidden" name="service" value="'.htmlspecialchars($b['service']).'">
                                            <button type="submit" class="submit-button" style="padding:0.5rem 1rem;font-size:0.8rem;">🔄 Book Again</button>
                                          </form>';
                                } elseif ($b['status'] === 'Pending') {
                                    echo '<button class="submit-button" style="padding:0.5rem 1rem;font-size:0.8rem;background:#6c757d;" disabled>⏳ Waiting</button>';
                                } else {
                                    echo '<button class="submit-button" style="padding:0.5rem 1rem;font-size:0.8rem;background:#6c757d;" disabled>🔄 In Process</button>';
                                }
                                
                                echo '</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Profile Section -->
            <div id="profile-section" class="section-content" style="display: none;">
                <div class="content-section">
                    <h2 class="section-title">👤 Your Profile</h2>
                    <form action="update_profile.php" method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Name</label>
                                <input type="text" name="name" value="<?php echo htmlspecialchars($_SESSION['username']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" value="<?php echo htmlspecialchars(isset($_SESSION['email']) ? $_SESSION['email'] : ''); ?>" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="tel" name="phone" value="<?php echo htmlspecialchars(isset($_SESSION['phone']) ? $_SESSION['phone'] : ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Default Address</label>
                            <textarea name="address" rows="2" placeholder="Your default service address"><?php echo htmlspecialchars(isset($_SESSION['address']) ? $_SESSION['address'] : ''); ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Preferences</label>
                            <textarea name="preferences" rows="3" placeholder="E.g. preferred time, special instructions"><?php echo htmlspecialchars(isset($_SESSION['preferences']) ? $_SESSION['preferences'] : ''); ?></textarea>
                        </div>
                        <button type="submit" class="submit-button">💾 Update Profile</button>
                    </form>
                </div>
            </div>

            <!-- Reviews Section -->
            <div id="reviews-section" class="section-content" style="display: none;">
                <div class="content-section">
                    <h2 class="section-title">⭐ Leave a Review</h2>
                    <div class="info-box">
                        <div class="info-title">💡 Review Guidelines:</div>
                        <div>You can only review services that have been completed and paid for.</div>
                    </div>
                    <form action="submit_review.php" method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Completed Service</label>
                                <select name="review_service" required>
                                    <option value="">Select completed service to review</option>
                                    <option value="Electrician - Sarah Johnson">⚡ Electrician - Sarah Johnson (Sep 19)</option>
                                    <!-- Only show completed and paid services -->
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Rating</label>
                                <select name="rating" required>
                                    <option value="">Select rating</option>
                                    <option value="5">⭐⭐⭐⭐⭐ 5 - Excellent</option>
                                    <option value="4">⭐⭐⭐⭐ 4 - Good</option>
                                    <option value="3">⭐⭐⭐ 3 - Average</option>
                                    <option value="2">⭐⭐ 2 - Poor</option>
                                    <option value="1">⭐ 1 - Bad</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Feedback</label>
                            <textarea name="feedback" rows="4" placeholder="Share your experience with the service provider..." required></textarea>
                        </div>
                        <button type="submit" class="submit-button">📝 Submit Review</button>
                    </form>
                </div>
            </div>

            <!-- Chat Section -->
            <div id="chat-section" class="section-content" style="display: none;">
                <div class="content-section">
                    <h2 class="section-title">💬 Help & Support</h2>
                    <div class="chat-container">
                        <div class="chat-messages">
                            <div class="chat-message agent">
                                <strong>🤖 Support Agent:</strong> Hi! What can we help you with today?
                            </div>
                            <div class="chat-message user">
                                <strong>👤 You:</strong> My plumber request is still pending. When will it be accepted?
                            </div>
                            <div class="chat-message agent">
                                <strong>🤖 Support Agent:</strong> I can see your request from earlier today. Service providers typically respond within 2-4 hours. You'll get notified once someone accepts your request.
                            </div>
                        </div>
                        <form method="POST" action="send_message.php" class="chat-input-container">
                            <input type="text" name="message" class="chat-input" placeholder="Type your message..." required>
                            <button type="submit" class="chat-send">Send</button>
                        </form>
                    </div>
                </div>
            </div>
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

        function selectService(service) {
            document.getElementById('service_type').value = service;
            showSection('dashboard');
            document.querySelector('.nav-item[onclick="showSection(\'dashboard\')"]').classList.add('active');
        }

        // Show dashboard by default
        document.addEventListener('DOMContentLoaded', function() {
            showSection('dashboard');
        });
    </script>
</body>
</html>
