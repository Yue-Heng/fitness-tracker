<?php
session_start();

/* Prevent back button cache */
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require 'lang.php';

// Mock images - Replace these with your actual image file paths
// Example: ["images/slide1.jpg", "images/slide2.jpg", "images/slide3.jpg"]
$images = ["img1.jpg", "img2.jpg", "img3.jpg"];
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="main.css">
    <title><?php echo $text['home']; ?></title>
    
    <style>
        /* Slider Styles */
        .slider-container {
            position: relative;
            max-width: 900px;
            margin: 30px auto;
            overflow: hidden;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
            background-color: #f0f0f0;
        }

        .slides {
            display: none; /* Hidden by default */
            width: 100%;
            animation: fade 0.8s ease-in-out;
        }

        .slides img {
            width: 100%;
            height: 450px; /* Adjust height as needed */
            object-fit: cover;
            display: block;
        }

        /* Fade Animation */
        @keyframes fade {
            from { opacity: 0.4; } 
            to { opacity: 1; }
        }

        /* Navigation Buttons */
        .prev, .next {
            cursor: pointer;
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            padding: 20px;
            color: white;
            font-weight: bold;
            font-size: 24px;
            background: rgba(0,0,0,0.3);
            border: none;
            user-select: none;
            transition: 0.3s ease;
            z-index: 10;
        }

        .next { right: 0; border-radius: 5px 0 0 5px; }
        .prev { left: 0; border-radius: 0 5px 5px 0; }

        .prev:hover, .next:hover { 
            background: rgba(0,0,0,0.7); 
        }

        /* Indicators (Dots) */
        .dot-container {
            text-align: center;
            padding: 15px;
            background: #fff;
        }

        .dot {
            cursor: pointer;
            height: 12px;
            width: 12px;
            margin: 0 5px;
            background-color: #bbb;
            border-radius: 50%;
            display: inline-block;
            transition: background-color 0.6s ease;
        }

        .active, .dot:hover {
            background-color: #717171;
        }
    </style>
</head>

<body>

<div class="header">
    <h1><?php echo $text['home']; ?></h1> 

    <div class="header-right">
        <div class="dropdown-wrapper">
            <select name="lang" id="lang" onchange="changeLang(this.value)">
                <option value="en" <?php if($lang=='en') echo 'selected'; ?>>EN</option>
                <option value="ms" <?php if($lang=='ms') echo 'selected'; ?>>BM</option>
                <option value="cn" <?php if($lang=='cn') echo 'selected'; ?>>中文</option>
            </select>
        </div>

        <a href="login.php?lang=<?php echo $lang; ?>">
            <?php echo $text['login']; ?>
        </a>
    </div>
</div>

<div class="slider-container">
    
    <?php 
        $images = ["images/image1.jpg", "images/image2.jpg", "images/image3.jpg"];
        foreach($images as $index => $img): ?>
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
</script>

</body>
</html>