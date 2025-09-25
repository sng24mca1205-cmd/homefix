<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.html");
    exit();
}

$conn = new mysqli("localhost", "root", "", "home_services");
if ($conn->connect_error) { die("Connection failed: ".$conn->connect_error); }

$customer_username = $_SESSION['username'];
$service_type = $_POST['service_type'];
$description = $_POST['description'];

// Get customer ID
$sql = "SELECT id FROM users WHERE username=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $customer_username);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$customer_id = $row['id'];

// Insert request
$sqlInsert = "INSERT INTO service_requests (customer_id, service_type, description) VALUES (?, ?, ?)";
$stmt2 = $conn->prepare($sqlInsert);
$stmt2->bind_param("iss", $customer_id, $service_type, $description);
if ($stmt2->execute()) {
    echo "Service requested successfully! <a href='customer_dashboard.php'>Back</a>";
} else {
    echo "Error: ".$stmt2->error;
}

$conn->close();
?>
