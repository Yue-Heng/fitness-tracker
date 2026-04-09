<?php
session_start();
include '../db_connect.php'; // Make sure this is included to use $conn
require '../lang.php';

if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

// FETCH USER ID HERE
$session_user = $_SESSION['user'];
$stmt = $conn->prepare("SELECT Staff_ID FROM staff WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

$user_id = $user_data['Staff_ID'] ?? 0; 

/* Prevent back button cache */
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require '../lang.php';
$images = ["../images/image1.jpg", "../images/image2.jpg", "../images/image3.jpg"];

?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="user.css">
    <title><?php echo $text['home']; ?></title>

    <style>
        /* Slider Styles */
       
    </style>
</head>

<body>

<div id="mySidebar" class="sidebar">
    <button onclick="w3_close()" class="close-btn">&times;</button>

    <a href="main.php"><?php echo $text['home']; ?></a>
    <a href="user_profile.php?id=<?php echo $user_id; ?>"><?php echo $text['profile']; ?></a>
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

<div class="slider-container">
    
    <?php foreach($images as $index => $img): ?>
        <div class="slides">
            <img src="<?php echo $img; ?>" alt="Slide <?php echo $index + 1; ?>">
        </div>
    <?php endforeach; ?>

    <button class="prev" onclick="moveSlide(-1)">&#10094;</button>
    <button class="next" onclick="moveSlide(1)">&#10095;</button>
</div>

<div class="dot-container">
    <?php foreach($images as $index => $img): ?>
        <span class="dot" onclick="currentSlide(<?php echo $index; ?>)"></span>
    <?php endforeach; ?>
</div>

<script>
    // 1. Language Logic
    function changeLang(lang) {
        window.location.href = 'index.php?lang=' + lang;
    }

    // 2. Slider Variables
    let slideIndex = 0;
    let autoPlayTimer;
    const slides = document.getElementsByClassName("slides");
    const dots = document.getElementsByClassName("dot");

    // Initialize
    showSlides(slideIndex);
    startAutoPlay();

    // Next/Previous controls
    function moveSlide(n) {
        resetTimer();
        showSlides(slideIndex += n);
    }

    // Thumbnail/Dot controls
    function currentSlide(n) {
        resetTimer();
        showSlides(slideIndex = n);
    }

    // Core Display Logic
    function showSlides(n) {
        // Wrap around if end/start reached
        if (n >= slides.length) { slideIndex = 0; }
        if (n < 0) { slideIndex = slides.length - 1; }
        
        // Hide all slides
        for (let i = 0; i < slides.length; i++) {
            slides[i].style.display = "none";
            dots[i].className = dots[i].className.replace(" active", "");
        }
        
        // Show active slide and dot
        slides[slideIndex].style.display = "block";
        dots[slideIndex].className += " active";
    }

    // Auto-play Logic
    function startAutoPlay() {
        autoPlayTimer = setInterval(function() {
            slideIndex++;
            showSlides(slideIndex);
        }, 5000); // Changes every 5 seconds
    }

    function resetTimer() {
        clearInterval(autoPlayTimer);
        startAutoPlay();
    }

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

</html>