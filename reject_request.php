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

$request_id = $_GET['id'];

// Simple rejection - just update status
$sqlUpdate = "UPDATE service_requests SET status='Rejected' WHERE id=? AND status='Pending'";
$stmt = $conn->prepare($sqlUpdate);
$stmt->bind_param("i", $request_id);

if ($stmt->execute()) {
    header("Location: provider_dashboard.php?msg=Request rejected");
} else {
    header("Location: provider_dashboard.php?error=Failed to reject request");
}

$conn->close();
exit();
?>
