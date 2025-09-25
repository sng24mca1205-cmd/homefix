<?php
session_start();
$conn = new mysqli("localhost", "root", "", "home_services");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$username = trim($_POST['username']);
$password = trim($_POST['password']);
$role = $_POST['role'];

// 🔒 ADD THIS SECURITY CHECK FIRST
if ($role === 'admin') {
    die("Admin registration not allowed through public form!");
}

// Check if username already exists
$sqlCheck = "SELECT * FROM users WHERE username=?";
$stmtCheck = $conn->prepare($sqlCheck);
$stmtCheck->bind_param("s", $username);
$stmtCheck->execute();
$resultCheck = $stmtCheck->get_result();

if ($resultCheck->num_rows > 0) {
    echo "Username already taken! <a href='register.html'>Try again</a>";
    exit();
}

// Hash password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Insert user
$sql = "INSERT INTO users (username, password, role) VALUES (?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("sss", $username, $hashedPassword, $role);

if ($stmt->execute()) {
    echo "Registration successful! <a href='login.html'>Login now</a>";
} else {
    echo "Error: " . $stmt->error;
}

$conn->close();
?>
