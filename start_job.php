<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'provider') {
    header("Location: login.html");
    exit();
}

$conn = new mysqli("localhost", "root", "", "home_services");
$request_id = $_GET['id'];

// Update job status to In Progress
$sqlUpdate = "UPDATE service_requests SET status='In Progress', started_at=NOW() WHERE id=? AND status='Accepted'";
$stmt = $conn->prepare($sqlUpdate);
$stmt->bind_param("i", $request_id);

if ($stmt->execute()) {
    header("Location: provider_dashboard.php?msg=Job started successfully!");
} else {
    header("Location: provider_dashboard.php?error=Failed to start job");
}

$conn->close();
exit();
?>
