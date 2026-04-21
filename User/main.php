<?php
session_start();
include '../db_connect.php'; 
require '../lang.php'; 

if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

$session_user = $_SESSION['user'];
$stmt = $conn->prepare("SELECT Parent_ID, Username FROM parent WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

if (!$user_data) {
    header("Location: ../logout.php");
    exit();
}

$user_id = $user_data['Parent_ID'] ?? 0; 

// 1. Count Total Registered Children
$stmt_child = $conn->prepare("SELECT COUNT(*) as total FROM student WHERE Parent_ID = ?");
$stmt_child->bind_param("i", $user_id);
$stmt_child->execute();
$total_children = $stmt_child->get_result()->fetch_assoc()['total'];

// 2. Attendance Stats
$stmt_att = $conn->prepare("SELECT (SUM(CASE WHEN Status = 'Present' THEN 1 ELSE 0 END) / COUNT(*)) * 100 as avg_attendance 
                            FROM attendance a JOIN student s ON a.Stud_ID = s.Stud_ID WHERE s.Parent_ID = ?");
$stmt_att->bind_param("i", $user_id);
$stmt_att->execute();
$attendance_res = $stmt_att->get_result()->fetch_assoc();
$attendance_pct = ($attendance_res['avg_attendance']) ? round($attendance_res['avg_attendance']) : 0;

// 3. Next Class Info
$stmt_class = $conn->prepare("SELECT MIN(c.Date) as next_date FROM class c 
                              JOIN class_enrollment ce ON c.Class_ID = ce.Class_ID 
                              JOIN student s ON ce.Stud_ID = s.Stud_ID 
                              WHERE s.Parent_ID = ? AND c.Date >= CURDATE()");
$stmt_class->bind_param("i", $user_id);
$stmt_class->execute();
$next_class_date = $stmt_class->get_result()->fetch_assoc()['next_date'] ?? null;

header("Cache-Control: no-cache, no-store, must-revalidate");
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="user.css">
    <title><?php echo $text['home']; ?></title>
    <style>
        :root { --primary: #28a745; --bg: #f4f7f6; --text-dark: #333; }
        body { background-color: var(--bg); font-family: 'Segoe UI', sans-serif; }
        
        .content-container { max-width: 1100px; margin: 30px auto; padding: 0 20px; }
        
        /* Welcome Header */
        .welcome-banner { 
            background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%);
            color: white; padding: 40px; border-radius: 15px; margin-bottom: 30px;
            box-shadow: 0 10px 20px rgba(40, 167, 69, 0.2);
        }
        .welcome-banner h2 { margin: 0; font-size: 2rem; }
        .welcome-banner p { opacity: 0.9; margin-top: 10px; }

        /* Stats Grid */
        .stats-grid { 
            display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); 
            gap: 20px; margin-bottom: 40px; 
        }
        .stat-card { 
            background: white; padding: 25px; border-radius: 12px; 
            text-align: center; box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s; border-top: 4px solid var(--primary);
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card h3 { color: #666; font-size: 0.9rem; text-transform: uppercase; margin-bottom: 15px; }
        .stat-card .value { font-size: 1.8rem; font-weight: bold; color: var(--text-dark); }
        
        /* Sidebar/Header overrides for neatness */
        .logout-link { color: #dc3545; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="header">
    <div class="header-left">
        <button class="open-btn" onclick="w3_open()">☰</button>
        <span style="font-size: 1.2rem; font-weight: bold; margin-left: 15px;"><?php echo $text['home']; ?></span> 
    </div>

    <div class="header-right" style="display: flex; align-items: center; gap: 20px;">
        <select name="lang" id="lang" onchange="changeLang(this.value)" style="padding: 5px; border-radius: 5px;">
            <option value="en" <?php if($lang=='en') echo 'selected'; ?>>EN</option>
            <option value="ms" <?php if($lang=='ms') echo 'selected'; ?>>BM</option>
            <option value="cn" <?php if($lang=='cn') echo 'selected'; ?>>中文</option>
        </select>
        <a href="../logout.php" class="logout-link"><?php echo $text['logout']; ?></a>
    </div>
</div>

<div class="content-container">
    <div class="welcome-banner">
        <h2><?php echo $text['welcome']; ?>, <?php echo htmlspecialchars($user_data['Username']); ?>!</h2>
        <p>You have <strong><?php echo $total_children; ?></strong> children currently enrolled in the academy.</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <h3>Attendance Rate</h3>
            <div class="value"><?php echo $attendance_pct; ?>%</div>
            <p style="color: #888; font-size: 0.8rem;">Average across all children</p>
        </div>

        <div class="stat-card">
            <h3>Registered Children</h3>
            <div class="value"><?php echo $total_children; ?></div>
            <p style="color: #888; font-size: 0.8rem;">Active Students</p>
        </div>

        <div class="stat-card">
            <h3>Next Scheduled Class</h3>
            <div class="value">
                <?php echo ($next_class_date) ? date("D, d M", strtotime($next_class_date)) : "None"; ?>
            </div>
            <p style="color: #888; font-size: 0.8rem;">Upcoming Session</p>
        </div>
    </div>

    <div class="announcement-section">
        <h3 style="margin-bottom: 15px; color: #444;">Latest Announcements</h3>
        <div style="background: #eee; height: 200px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #888; border: 2px dashed #ccc;">
            Announcements & Image Slider Area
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