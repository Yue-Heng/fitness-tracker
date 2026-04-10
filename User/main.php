<?php
session_start();
include '../db_connect.php'; 
require '../lang.php'; // Contains translations for $text array

// 1. Role-Based Access Control: Verify if user is logged in
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

// 2. Fetch Parent Data instead of Staff Data 
$session_user = $_SESSION['user'];
// Assuming your report's 'Parent' entity uses 'Username' for login 
$stmt = $conn->prepare("SELECT Parent_ID, Username FROM parent WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

if (!$user_data) {
    // If not a parent, redirect to logout or error
    header("Location: ../logout.php");
    exit();
}

$user_id = $user_data['Parent_ID'] ?? 0; 

// 3. Security: Prevent back button cache
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// 4. Content: Image slider data (e.g., academy announcements)
$images = ["../images/announcement1.jpg", "../images/announcement2.jpg", "../images/announcement3.jpg"];
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="user.css">
    <title><?php echo $text['home']; ?></title>
</head>

<body>

<div id="mySidebar" class="sidebar">
    <button onclick="w3_close()" class="close-btn">&times;</button>

    <a href="main.php"><?php echo $text['home']; ?></a>
    <a href="child_progress.php?id=<?php echo $user_id; ?>"><?php echo $text['child_progress']; ?></a>
    <a href="schedule.php"><?php echo $text['schedule']; ?></a>
    <a href="attendance_history.php"><?php echo $text['attendance']; ?></a>
    <a href="payments.php"><?php echo $text['payments']; ?></a>
    <a href="announcements.php"><?php echo $text['announcements']; ?></a>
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

        <a href="../logout.php" class="logout-link">
            <?php echo $text['logout']; ?>
        </a>
    </div>
</div>

<div class="content-container">
    <div class="welcome-section">
        <h2 style="padding-left: 20px;"><?php echo $text['welcome']; ?>, <?php echo htmlspecialchars($user_data['Username']); ?>!</h2>
        <p>Your children are currently enrolled in <strong>2 active classes</strong>.</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <h3>Attendance</h3>
            <p>85% This Month</p>
        </div>
        <div class="stat-card urgent">
            <h3>Payments</h3>
            <p>1 Pending Fee</p>
        </div>
        <div class="stat-card">
            <h3>Next Class</h3>
            <p>Tomorrow, 4 PM</p>
        </div>
    </div>
</div>

<script>
    // Navigation Functions
    function w3_open() {
        document.getElementById("mySidebar").classList.add("active");
    }
    function w3_close() {
        document.getElementById("mySidebar").classList.remove("active");
    }

    // Language Switching
    function changeLang(lang) {
        window.location.href = 'main.php?lang=' + lang;
    }

    // Slider Logic
    let slideIndex = 0;
    let autoPlayTimer;
    const slides = document.getElementsByClassName("slides");
    const dots = document.getElementsByClassName("dot");

    showSlides(slideIndex);
    startAutoPlay();

    function moveSlide(n) {
        resetTimer();
        showSlides(slideIndex += n);
    }

    function currentSlide(n) {
        resetTimer();
        showSlides(slideIndex = n);
    }

    function showSlides(n) {
        if (n >= slides.length) { slideIndex = 0; }
        if (n < 0) { slideIndex = slides.length - 1; }
        
        for (let i = 0; i < slides.length; i++) {
            slides[i].style.display = "none";
            dots[i].className = dots[i].className.replace(" active", "");
        }
        
        if(slides[slideIndex]) {
            slides[slideIndex].style.display = "block";
            dots[slideIndex].className += " active";
        }
    }

    function startAutoPlay() {
        autoPlayTimer = setInterval(function() {
            slideIndex++;
            showSlides(slideIndex);
        }, 5000);
    }

    function resetTimer() {
        clearInterval(autoPlayTimer);
        startAutoPlay();
    }
</script>

</body>
</html>