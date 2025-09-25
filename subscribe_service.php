<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.html");
    exit();
}
// Add subscription logic here
header("Location: customer_dashboard.php?msg=Subscription feature coming soon!");
?>
