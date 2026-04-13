<?php
session_start();
include '../db_connect.php';
require '../lang.php';

// Security Check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../index.php");
    exit();
}

$session_user = $_SESSION['user'];
$stmt = $conn->prepare("SELECT Staff_ID, Role, Full_name FROM staff WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

$user_role = $user_data['Role'];
$user_id   = $user_data['Staff_ID']; 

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
    <link rel="stylesheet" href="staff.css">
    <title>Make Announcement</title>
</head>
<body>
    <div id="mySidebar" class="sidebar">
    <button onclick="w3_close()" class="close-btn">&times;</button>
    <a href="main.php"><?php echo $text['home']; ?></a>
    <?php if ($user_role == 'Admin'): ?>
        <a href="staff.php"><?php echo $text['stafflist']; ?></a>
    <?php else: ?>
        <a href="staff_details.php?id=<?php echo $user_id; ?>"><?php echo $text['profile']; ?></a>
    <?php endif; ?>
    <a href="schedule.php"><?php echo $text['schedule']; ?></a>
</div>

<div class="header">
    <div class="header-left">
        <button class="open-btn" onclick="w3_open()">☰</button>
        <h1><?php echo $text['markattn']; ?></h1>
    </div>

    <div class="header-right">
        <div class="dropdown-wrapper">
            <select name="lang" id="lang" onchange="changeLang(this.value)">
                <option value="en" <?php if($lang=='en') echo 'selected'; ?>>EN</option>
                <option value="ms" <?php if($lang=='ms') echo 'selected'; ?>>BM</option>
                <option value="cn" <?php if($lang=='cn') echo 'selected'; ?>>中文</option>
            </select>
        </div>
        <a href="../logout.php"><?php echo $text['logout']; ?></a>
    </div>
</div>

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
    <script>
function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
function changeLang(lang) { window.location.href = '?id=<?php echo $class_id; ?>&lang=' + lang; }
</script>

</body>
</html>