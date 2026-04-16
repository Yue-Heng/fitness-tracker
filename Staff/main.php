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
$upcoming_classes_query = "SELECT Class_ID, Class_Name, Date, start_time FROM class WHERE Date >= CURDATE() ORDER BY Date ASC, start_time ASC LIMIT 3";
$upcoming_classes_res = $conn->query($upcoming_classes_query);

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
    </div>
 <?php if ($user_role === 'Admin'): ?>
            <div class="stats-grid">
        <a href="staff.php" style="text-decoration: none; color: inherit;">
            <div class="stat-card blue">
                <h3><?php echo $staff_count; ?></h3>
                <p>Total Staff</p>
                
            </div>
        </a>
        <a href="studentlist.php" style="text-decoration: none; color: inherit;">
            <div class="stat-card green">
                <h3><?php echo $student_count; ?></h3>
                <p>Active Students</p>
            </div>
        </a>
    </div>

    <div class="upcoming-section">
    <h3>Upcoming Classes</h3>
    <div class="class-list">
    <?php if ($upcoming_classes_res && $upcoming_classes_res->num_rows > 0): ?>
        <?php while($row = $upcoming_classes_res->fetch_assoc()): ?>
            <a href="class_details.php?id=<?php echo $row['Class_ID']; ?>" class="class-item-link" style="text-decoration: none;">
                <div class="class-item">
                    <div class="class-info">
                        <span class="class-name"><?php echo htmlspecialchars($row['Class_Name']); ?></span>
                        <span class="class-time">
                            <?php 
                                $timestamp = strtotime($row['Date'] . ' ' . $row['start_time']);
                                echo date('d M Y, h:i A', $timestamp); 
                            ?>
                        </span>
                    </div>
                </div>
            </a>
        <?php endwhile; ?>
    <?php else: ?>
        <p class="no-data">No upcoming classes scheduled.</p>
    <?php endif; ?>
</div>
</div>
        <?php endif; ?>
         <?php if ($user_role === 'Coach'): ?>
    <div class="stats-grid">
        <div class="upcoming-section">
    <h3>Upcoming Classes</h3>
    <div class="class-list">
    <?php if ($upcoming_classes_res && $upcoming_classes_res->num_rows > 0): ?>
        <?php while($row = $upcoming_classes_res->fetch_assoc()): ?>
            <a href="class_details.php?id=<?php echo $row['Class_ID']; ?>" class="class-item-link" style="text-decoration: none;">
                <div class="class-item">
                    <div class="class-info">
                        <span class="class-name"><?php echo htmlspecialchars($row['Class_Name']); ?></span>
                        <span class="class-time">
                            <?php 
                                $timestamp = strtotime($row['Date'] . ' ' . $row['start_time']);
                                echo date('d M Y, h:i A', $timestamp); 
                            ?>
                        </span>
                    </div>
                </div>
            </a>
        <?php endwhile; ?>
    <?php else: ?>
        <p class="no-data">No upcoming classes scheduled.</p>
    <?php endif; ?>
</div>
</div>
        <a href="studentlist.php" style="text-decoration: none; color: inherit;">
            <div class="stat-card green">
                <h3><?php echo $student_count; ?></h3>
                <p>Active Students</p>
            </div>
        </a>
    </div>
    <?php endif; ?>

    

</div>

<script>
function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
function changeLang(lang) { window.location.href = 'main.php?lang=' + lang; }
</script>

</body>
</html>