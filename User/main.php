<?php
session_start();
include '../db_connect.php'; 
require '../lang.php'; 

if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

$session_user = $_SESSION['user'];
$stmt = $conn->prepare("SELECT Parent_ID, Username, Full_Name FROM parent WHERE Username = ?");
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

// 4. Fetch Oldest Announcements First
$announcements = [];
// Sorting by Date ASC shows the oldest records first based on the timestamp
$result_ann = $conn->query("SELECT Annonce_ID, Title, Content, Date FROM announcement ORDER BY Date ASC LIMIT 5");
if ($result_ann) {
    while ($row = $result_ann->fetch_assoc()) {
        $announcements[] = $row;
    }
}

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

<div class="content-container">
    <div class="welcome-banner">
        <h2><?php echo $text['welcome']; ?>, <?php echo htmlspecialchars($user_data['Full_Name']); ?>!</h2>
        <p><?php echo $text['youhave']; ?> <strong><?php echo $total_children; ?></strong> <?php echo $text['currenrolled']; ?>.</p>
    </div>

    <div class="stats-grid">
        <a href="attendance_history.php" class="stat-link">
            <div class="stat-card">
                <h3><?php echo $text['attnrate']; ?></h3>
                <div class="value"><?php echo $attendance_pct; ?>%</div>
                <p style="color: #888; font-size: 0.8rem;"><?php echo $text['avgacross']; ?></p>
            </div>
        </a>

        <a href="child_details.php" class="stat-link">
            <div class="stat-card">
                <h3><?php echo $text['registered']; ?></h3>
                <div class="value"><?php echo $total_children; ?></div>
                <p style="color: #888; font-size: 0.8rem;"><?php echo $text['activestud']; ?></p>
            </div>
        </a>

        <a href="schedule.php" class="stat-link">
            <div class="stat-card">
                <h3><?php echo $text['nextclass']; ?></h3>
                <div class="value">
                    <?php echo ($next_class_date) ? date("D, d M", strtotime($next_class_date)) : "None"; ?>
                </div>
                <p style="color: #888; font-size: 0.8rem;"><?php echo $text['upcomingclass']; ?></p>
            </div>
        </a>
    </div>

    <div class="announcement-section">
        <h3 style="margin-bottom: 15px; color: #444;"><?php echo $text['ann']; ?></h3>
        <div style="display: flex; flex-direction: column; gap: 15px;">
            <?php if (!empty($announcements)): ?>
                <?php foreach ($announcements as $ann): ?>
                    <div style="background: white; padding: 20px; border-radius: 12px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); border-left: 5px solid #28a745;">
                        <h4 style="margin: 0 0 5px 0; color: #333;"><?php echo htmlspecialchars($ann['Title']); ?></h4>
                        <p style="margin: 0; color: #666; font-size: 0.9rem;">
                            <?php 
                                // Show a snippet of the content
                                echo htmlspecialchars(substr($ann['Content'], 0, 150)) . '...'; 
                            ?>
                        </p>
                        <div style="margin-top: 10px; display: flex; justify-content: space-between; align-items: center;">
                            <small style="color: #aaa;"><?php echo date("d M Y", strtotime($ann['Date'])); ?></small>
                            <a href="announcement_details.php?id=<?php echo $ann['Annonce_ID']; ?>" style="color: var(--primary); font-weight: bold; text-decoration: none; font-size: 0.85rem;"><?php echo $text['viewdetails']; ?> →</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="background: #eee; height: 100px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #888; border: 2px dashed #ccc;">
                    <?php echo $text['noann']; ?>.
                </div>
            <?php endif; ?>
        </div>
    </div>

<script>
    function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
    function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
    function changeLang(lang) { window.location.href = 'main.php?lang=' + lang; }
</script>

</body>
</html>