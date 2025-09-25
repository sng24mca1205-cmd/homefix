<?php
session_start();
if (!isset($_SESSION['loggedin']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.html");
    exit();
}
// Add emergency service booking form here
echo "Emergency Service Booking (to be implemented)";
?>
