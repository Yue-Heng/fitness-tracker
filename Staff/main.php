<?php
session_start();

/* If user not logged in → redirect */
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

/* Prevent back button cache */
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require '../lang.php';
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="../main.css">
    <title><?php echo $text['home']; ?></title>
</head>

<body>

<!-- ✅ Sidebar -->
<div id="mySidebar" class="sidebar">
    <button onclick="w3_close()" class="close-btn">&times;</button>

    <a href="main.php"><?php echo $text['home']; ?></a>
    <a href="staff.php"><?php echo $text['stafflist']; ?></a>
    <a href="#"><?php echo $text['testing']; ?></a>
    <a href="#"><?php echo $text['testing']; ?></a>
</div>

<!-- ✅ Header -->
<div class="header">
    <!-- Open Sidebar Button -->
     <div class="header-left">
        <button class="open-btn" onclick="w3_open()">☰</button>

        <h1><?php echo $text['home']; ?></h1> 
    </div>

    <div class="header-right">

        <!-- Language Dropdown -->
        <div class="dropdown-wrapper">
            <select name="lang" id="lang" onchange="changeLang(this.value)">
                <option value="en" <?php if($lang=='en') echo 'selected'; ?>>EN</option>
                <option value="ms" <?php if($lang=='ms') echo 'selected'; ?>>BM</option>
                <option value="cn" <?php if($lang=='cn') echo 'selected'; ?>>中文</option>
            </select>
        </div>

        <!-- Logout -->
        <a href="../logout.php">
            <?php echo $text['logout']; ?>
        </a>

    </div>
</div>

<!-- ✅ Page Content -->
<p><?php echo $text['testing']; ?></p>

<!-- ✅ JavaScript -->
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