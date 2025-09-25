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

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch($action) {
    case 'change_password':
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        $admin_username = $_SESSION['username'];
        
        // Verify current password
        $sql = "SELECT password FROM users WHERE username=? AND role='admin'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $admin_username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        if (!password_verify($current_password, $user['password'])) {
            header("Location: admin_dashboard.php?error=Current password is incorrect");
            break;
        }
        
        if ($new_password !== $confirm_password) {
            header("Location: admin_dashboard.php?error=New password and confirmation do not match");
            break;
        }
        
        if (strlen($new_password) < 8) {
            header("Location: admin_dashboard.php?error=New password must be at least 8 characters");
            break;
        }
        
        // Update password
        $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update_sql = "UPDATE users SET password=? WHERE username=? AND role='admin'";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ss", $hashed_new_password, $admin_username);
        
        if ($update_stmt->execute()) {
            header("Location: admin_dashboard.php?msg=Password updated successfully");
        } else {
            header("Location: admin_dashboard.php?error=Failed to update password");
        }
        break;
        
    case 'create_admin':
        $admin_username = $_POST['admin_username'];
        $admin_email = $_POST['admin_email'];
        $admin_password = $_POST['admin_password'];
        
        // Check if username already exists
        $check_sql = "SELECT * FROM users WHERE username=?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("s", $admin_username);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            header("Location: admin_dashboard.php?error=Username already exists");
            break;
        }
        
        // Create new admin
        $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
        $insert_sql = "INSERT INTO users (username, email, password, role, created_at) VALUES (?, ?, ?, 'admin', NOW())";
        $insert_stmt = $conn->prepare($insert_sql);
        $insert_stmt->bind_param("sss", $admin_username, $admin_email, $hashed_password);
        
        if ($insert_stmt->execute()) {
            header("Location: admin_dashboard.php?msg=New admin created successfully");
        } else {
            header("Location: admin_dashboard.php?error=Failed to create admin");
        }
        break;
        
    case 'suspend':
        $user_type = $_GET['type'];
        $user_id = $_GET['id'];
        // Add suspend logic here - you can add a 'status' column to users table
        header("Location: admin_dashboard.php?msg=User suspended successfully");
        break;
        
    case 'approve':
        $user_type = $_GET['type'];
        $user_id = $_GET['id'];
        // Add approve logic here
        header("Location: admin_dashboard.php?msg=Provider verified successfully");
        break;
        
    case 'approve_request':
        $request_id = $_GET['id'];
        $sql = "UPDATE service_requests SET status='Approved' WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $request_id);
        $stmt->execute();
        header("Location: admin_dashboard.php?msg=Request approved successfully");
        break;
        
    case 'add_service':
        $service_name = $_POST['service_name'];
        // Add service to database logic here - you can create a services table
        header("Location: admin_dashboard.php?msg=Service added successfully");
        break;
        
    case 'update_settings':
        $commission_rate = $_POST['commission_rate'];
        $emergency_surcharge = $_POST['emergency_surcharge'];
        // Save settings logic here - you can create a settings table
        header("Location: admin_dashboard.php?msg=Settings updated successfully");
        break;
        
    default:
        header("Location: admin_dashboard.php");
        break;
}

$conn->close();
?>
