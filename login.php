<?php
include "db_connect.php";

if (!isset($_POST['username']) || !isset($_POST['password'])) {
    header("Location: login.html");
    exit();
}

$username = $_POST['username'];
$password = $_POST['password'];

// 1. Check the 'user' table
$stmt = $conn->prepare("SELECT password FROM user WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    // Verify the typed password against the hashed password in DB
    if (password_verify($password, $row['password'])) {
        header("Location: User/main.html");
        exit();
    }
}

// 2. Check the 'staff' table (if user wasn't found or password didn't match)
$stmt = $conn->prepare("SELECT password FROM staff WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    // Verify for staff
    if (password_verify($password, $row['password'])) {
        header("Location: smain.html");
        exit();
    }
}

// If we reach here, either username doesn't exist or password was wrong
header("Location: login.html?error=1");
exit();
?>