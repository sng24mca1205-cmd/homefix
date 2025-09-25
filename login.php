<?php
session_start();
$conn = new mysqli("localhost", "root", "", "home_services");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$username = trim($_POST['username']);
$password = trim($_POST['password']);

// Check user in DB
$sql = "SELECT * FROM users WHERE username=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $row = $result->fetch_assoc();
    
    if (password_verify($password, $row['password'])) {
        // Correct password: set session
        $_SESSION['username'] = $username;
        $_SESSION['role'] = $row['role'];
        $_SESSION['loggedin'] = true;

        // Redirect based on role
        if ($row['role'] === 'customer') {
            header("Location: customer_dashboard.php");
        } elseif ($row['role'] === 'provider') {
            header("Location: provider_dashboard.php");
        } elseif ($row['role'] === 'admin') {
            header("Location: admin_dashboard.php");
        }
        exit();
    } else {
        echo "Incorrect password! <a href='login.html'>Try again</a>";
    }
} else {
    echo "No user found! <a href='register.html'>Register</a>";
}

$conn->close();
?>
