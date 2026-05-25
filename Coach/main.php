<?php
session_start();
include '../db_connect.php'; 

if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

$session_user = $_SESSION['user'];

// Fetch user details
$stmt = $conn->prepare("SELECT Staff_ID, Role, Full_name FROM staff WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

$user_role = $user_data['Role'];
$user_id   = $user_data['Staff_ID'];
$full_name = $user_data['Full_name'];

// --- DASHBOARD DATA QUERIES ---
$staff_count = $conn->query("SELECT COUNT(*) as total FROM staff")->fetch_assoc()['total'];
$student_count = $conn->query("SELECT COUNT(*) as total FROM student")->fetch_assoc()['total'];

// 1. Upcoming Classes Query
$upcoming_classes_query = "
    SELECT c.Class_ID, c.Class_Name, c.Date, c.start_time, c.Level,
    (SELECT COUNT(*) FROM class_enrollment ce WHERE ce.Class_ID = c.Class_ID) as student_count
    FROM class c 
    INNER JOIN class_coaches cc ON c.Class_ID = cc.Class_ID
    WHERE c.Date >= CURDATE() 
    AND cc.Staff_ID = ? 
    ORDER BY c.Date ASC, c.start_time ASC 
    LIMIT 4";

$stmt_up = $conn->prepare($upcoming_classes_query);
$stmt_up->bind_param("i", $user_id);
$stmt_up->execute();
$upcoming_classes_res = $stmt_up->get_result();

// ... [Previous user details code remains same] ...

// 2. UPDATED: Recent Announcements Query (now with Class Name)
$announcements_res = $conn->query("
    SELECT a.Title, a.Date, a.Class_ID, c.Class_Name 
    FROM announcement a
    JOIN class c ON a.Class_ID = c.Class_ID
    ORDER BY a.Date DESC LIMIT 3
");

// 3. Attendance Snapshot (Today)
$attendance_query = "SELECT 
    COUNT(*) as total_expected,
    SUM(CASE WHEN Status = 'Present' THEN 1 ELSE 0 END) as present_count
    FROM attendance WHERE Date = CURDATE()";
$attendance_data = $conn->query($attendance_query)->fetch_assoc();
$attendance_percent = ($attendance_data['total_expected'] > 0) 
    ? round(($attendance_data['present_count'] / $attendance_data['total_expected']) * 100) 
    : 0;

require '../lang.php';
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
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
        <a href="../logout.php"><?php echo $text['logout']; ?></a>
    </div>
</div>

<div class="dashboard-container">
    <div class="welcome-banner">
        <h2><?php echo $text['welcome']; ?>, <?php echo htmlspecialchars($full_name); ?></h2>
        <p><?php echo $text['today']; ?> <?php echo date('l, d F Y'); ?></p>
    </div>

    <div class="stats-grid">
    <a href="studentlist.php" style="text-decoration: none; color: inherit;">
        <div class="stat-card green">
            <h3><?php echo $student_count; ?></h3>
            <p><?php echo $text['activestud']; ?></p>
        </div>
    </a>

    <a href="schedule.php" style="text-decoration: none; color: inherit;">
        <div class="stat-card blue">
            <h3><?php echo $attendance_percent; ?>%</h3>
            <p><?php echo $text['todayattn']; ?></p>
            <div style="background: rgba(255,255,255,0.3); height: 6px; border-radius: 4px; margin: 10px auto 0; width: 80%;">
                <div style="background: white; height: 100%; width: <?php echo $attendance_percent; ?>%; border-radius: 4px;"></div>
            </div>
        </div>
    </a>

    <div class="stat-card white-card" style="background: white; border: 1px solid #eee; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
        <div class="quick-actions-list" style="display: flex; justify-content: space-around; margin-top: 5px; font-size: 1.2em;">
            <a href="schedule.php" title="Mark Attendance"><i class="fas fa-clipboard-check" style="color: #3498db;"></i></a>
            <a href="studentlist.php" title="View Students"><i class="fas fa-user-graduate" style="color: #2ecc71;"></i></a>
            <a href="staff_details.php?id=<?php echo $user_id; ?>" title="Profile"><i class="fas fa-user-cog" style="color: #e74c3c;"></i></a>
        </div>
        <p style="color: #666; margin-top: 10px;"><?php echo $text['qaction']; ?></p>
    </div>
</div>

<div class="dashboard-main-grid" style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-top: 20px;">
    
    <div class="upcoming-section card-style">
        <h3><i class="fas fa-calendar-alt"></i> <?php echo $text['upcomingclass']; ?></h3>
        <div class="class-list">
            <?php if ($upcoming_classes_res && $upcoming_classes_res->num_rows > 0): ?>
                <?php while($row = $upcoming_classes_res->fetch_assoc()): 
                    $levelClass = 'level-' . strtolower($row['Level']);
                ?>
                    <a href="class_details.php?id=<?php echo $row['Class_ID']; ?>" class="class-item-link">
                        <div class="class-item">
                            <div class="class-info">
                                <span class="class-name"><?php echo htmlspecialchars($row['Class_Name']); ?></span>
                                <span class="status-pill <?php echo $levelClass; ?>"><?php echo $row['Level']; ?></span>
                                <div class="class-meta">
                                    <span><i class="far fa-clock"></i> <?php echo date('d M, h:i A', strtotime($row['Date'] . ' ' . $row['start_time'])); ?></span>
                                    <span style="margin-left: 15px;">👥 <?php echo $row['student_count']; ?></span>
                                </div>
                            </div>
                        </div>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="no-data"><?php echo $text['noupcoming']; ?>.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="announcement-section card-style">
        <h3><i class="fas fa-bullhorn"></i> <?php echo $text['recentupdate']; ?></h3>
        <div class="ann-list">
            <?php if ($announcements_res->num_rows > 0): ?>
                <?php while($ann = $announcements_res->fetch_assoc()): ?>
                    <div class="ann-item" style="border-bottom: 1px solid #f0f0f0; padding-bottom: 10px; margin-bottom: 10px;">
                        <small style="color: #c85a5a; font-weight: bold;"><?php echo date('d M', strtotime($ann['Date'])); ?> — <?php echo htmlspecialchars($ann['Class_Name']); ?></small>
                        <p style="margin: 5px 0; font-size: 0.95em;"><?php echo htmlspecialchars($ann['Title']); ?></p>
                        <a href="class_details.php?id=<?php echo $ann['Class_ID']; ?>" class="view-link" style="font-size: 0.85em; color: #3498db; text-decoration: none;"><?php echo $text['viewdetails']; ?></a>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="no-data"><?php echo $row['noann']; ?>.</p>
            <?php endif; ?>
        </div>
    </div>

</div>

</div>

<script>
function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
function changeLang(lang) { window.location.href = 'main.php?lang=' + lang; }
</script>

</body>
</html>