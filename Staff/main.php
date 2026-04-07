<?php
session_start();
include '../db_connect.php'; // You need the DB connection to fetch the role

if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

// Get the username from session
$session_user = $_SESSION['user'];

// Fetch the full user details from the database
$stmt = $conn->prepare("SELECT Staff_ID, Role, Full_name FROM staff WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

$user_role = $user_data['Role'];
$user_id   = $user_data['Staff_ID'];
$full_name = $user_data['Full_name'];

require '../lang.php';
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <title><?php echo $text['home']; ?></title>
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
    <a href="#"><?php echo $text['testing']; ?></a>
</div>

<div class="header">
     <div class="header-left">
        <button class="open-btn" onclick="w3_open()">☰</button>
        <h1><?php echo $text['home']; ?></h1> 
    </div>

    <div class="header-right">
        <div class="dropdown-wrapper">
            <select name="lang" id="lang" onchange="changeLang(this.value)">
                <option value="en" <?php if($lang=='en') echo 'selected'; ?>>EN</option>
                <option value="ms" <?php if($lang=='ms') echo 'selected'; ?>>BM</option>
                <option value="cn" <?php if($lang=='cn') echo 'selected'; ?>>中文</option>
            </select>
        </div>

        <a href="../logout.php">
            <?php echo $text['logout']; ?>
        </a>
    </div>
</div>

<div style="padding:20px;">
    <p><?php echo $text['testing']; ?></p>
</div>

<script>
function w3_open() {
    document.getElementById("mySidebar").classList.add("active");
}
function w3_close() {
    document.getElementById("mySidebar").classList.remove("active");
}
function changeLang(lang) {
    window.location.href = 'main.php?lang=' + lang;
}
</script>

</body>
</html>