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

// --- Dynamic Stats Logic ---

// 1. Count Total Registered Children for this Parent
$child_count_query = "SELECT COUNT(*) as total FROM student WHERE User_ID = ?";
$stmt_child = $conn->prepare($child_count_query);
$stmt_child->bind_param("i", $user_id);
$stmt_child->execute();
$total_children = $stmt_child->get_result()->fetch_assoc()['total'];

// 2. Calculate Average Attendance Percentage for all children of this parent
// Note: This looks at the 'attendance' table joined with 'student'
$attendance_query = "SELECT 
    (SUM(CASE WHEN Status = 'Present' THEN 1 ELSE 0 END) / COUNT(*)) * 100 as avg_attendance 
    FROM attendance a
    JOIN student s ON a.Stud_ID = s.Stud_ID
    WHERE s.User_ID = ?";
$stmt_att = $conn->prepare($attendance_query);
$stmt_att->bind_param("i", $user_id);
$stmt_att->execute();
$attendance_res = $stmt_att->get_result()->fetch_assoc();
$attendance_pct = ($attendance_res['avg_attendance']) ? round($attendance_res['avg_attendance']) : 0;

// 3. Get the Next Upcoming Class Date
// This joins the classes the child is enrolled in
$next_class_query = "SELECT MIN(c.Date) as next_date 
    FROM class c
    JOIN class_enrollment ce ON c.Class_ID = ce.Class_ID
    JOIN student s ON ce.Stud_ID = s.Stud_ID
    WHERE s.User_ID = ? 
    AND c.Date >= CURDATE() 
    AND c.Class_Name LIKE '%Wushu%'"; // Added Wushu filter

$stmt_class = $conn->prepare($next_class_query);
$stmt_class->bind_param("i", $user_id);
$stmt_class->execute();
$next_class_date = $stmt_class->get_result()->fetch_assoc()['next_date'] ?? "No upcoming classes";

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

<?php include 'sidebar.php'; ?>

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
        <p>You have <strong><?php echo $total_children; ?></strong> children registered in the system.</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <h3>Attendance</h3>
            <p><?php echo $attendance_pct; ?>% Overall</p>
        </div>

        <div class="stat-card">
            <h3>Registered Children</h3>
            <p><?php echo $total_children; ?> Child(ren)</p>
        </div>

        <div class="stat-card">
                <h3>Next Class</h3> <p><?php 
                    if($next_class_date != "No upcoming classes") {
                        // Converts '2026-04-17' to 'Friday, 17 Apr'
                    echo date("D, d M", strtotime($next_class_date)); 
                } else {
                     echo "<span style='font-size: 0.8rem; color: #888;'>None Scheduled</span>";
                 }
            ?></p>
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