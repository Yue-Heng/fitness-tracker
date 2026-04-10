<?php
session_start();
include '../db_connect.php';
require '../lang.php';

// Security Check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../index.php");
    exit();
}

$class_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$staff_user = $_SESSION['user'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = $_POST['title'];
    $message = $_POST['message'];
    $date = date('Y-m-d H:i:s');

    $stmt = $conn->prepare("INSERT INTO announcement (Class_ID, Title, Message, Created_By, Date_Created) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $class_id, $title, $content, $staff_user, $date);
    
    if ($stmt->execute()) {
        header("Location: main.php?msg=Annoucement+Sent");
    } else {
        $error = "Failed to post announcement.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="../main.css">
    <title>Make Announcement</title>
</head>
<body>
    <div class="container">
        <h2>Post Announcement to Class</h2>
        <?php if(isset($error)) echo "<p style='color:red;'>$error</p>"; ?>
        
        <form method="POST">
            <label>Announcement Title:</label>
            <input type="text" name="title" required placeholder="e.g., Training Schedule Change">
            
            <label>Message Content:</label>
            <textarea name="message" rows="5" required placeholder="Type your message here..."></textarea>
            
            <button type="submit" class="btn-action btn-announcement">Post to Class</button>
            <a href="main.php" style="margin-left:10px;">Cancel</a>
        </form>
    </div>
</body>
</html>