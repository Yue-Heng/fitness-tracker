<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

require '../lang.php';
include('../db_connect.php');

$session_user = $_SESSION['user'];
$stmt = $conn->prepare("SELECT Staff_ID, Role, Full_name FROM staff WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

$user_role = $user_data['Role'];
$user_id   = $user_data['Staff_ID'];

$class_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Optimized Query to get class details
$query = "SELECT c.*, s.Full_name as Creator_Name 
          FROM class c 
          LEFT JOIN staff s ON c.Staff_ID = s.Staff_ID 
          WHERE c.Class_ID = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $class_id);
$stmt->execute();
$class = $stmt->get_result()->fetch_assoc();

if (!$class) {
    die("Error: Class not found.");
}

// 1. Fetch assigned coaches names for display
$coach_query = "SELECT s.Full_name FROM staff s 
                JOIN class_coaches cc ON s.Staff_ID = cc.Staff_ID 
                WHERE cc.Class_ID = ?";
$stmt_c = $conn->prepare($coach_query);
$stmt_c->bind_param("i", $class_id);
$stmt_c->execute();
$coaches_res = $stmt_c->get_result();
$coach_list = [];
while($c = $coaches_res->fetch_assoc()) { $coach_list[] = $c['Full_name']; }

// 2. Fetch Enrolled Students
$student_query = "SELECT s.Stud_ID, s.Name, ce.Enrollment_Date 
                  FROM student s 
                  JOIN class_enrollment ce ON s.Stud_ID = ce.Stud_ID 
                  WHERE ce.Class_ID = ? 
                  ORDER BY s.Name ASC";
$stmt_s = $conn->prepare($student_query);
$stmt_s->bind_param("i", $class_id);
$stmt_s->execute();
$students_res = $stmt_s->get_result();

// Check for announcement
$ann_stmt = $conn->prepare("SELECT 1 FROM announcement WHERE Class_ID = ? LIMIT 1");
$ann_stmt->bind_param("i", $class_id);
$ann_stmt->execute();
$has_announcement = $ann_stmt->get_result()->num_rows > 0;
?>

<!DOCTYPE html>
<html>
<head>
    <title><?php echo $text['cdetails']; ?></title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <style>
        .view-data { font-weight: bold; color: #333; }
        .student-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .student-table th, .student-table td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        .student-table th { background-color: #f4f4f4; }
        .section-title { margin-top: 30px; border-bottom: 2px solid #c85a5a; padding-bottom: 5px; color: #c85a5a; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="header">
    <div class="header-left">
        <button class="open-btn" onclick="w3_open()">☰</button>
        <a href="main.php" class="home-link">
        <span class="material-symbols-outlined">home</span>
    </a>
        <h1><?php echo $text['cdetails']; ?></h1>
    </div>
    <div class="header-right">
        <select name="lang" id="lang" onchange="changeLang(this.value)">
            <option value="en" <?php if($lang=='en') echo 'selected'; ?>>EN</option>
            <option value="ms" <?php if($lang=='ms') echo 'selected'; ?>>BM</option>
            <option value="cn" <?php if($lang=='cn') echo 'selected'; ?>>中文</option>
        </select>
        <a href="../logout.php"><?php echo $text['logout']; ?></a>
    </div>
</div>

<div class="details-container">
    <div class="card"> 
        <a href="schedule.php" class="back-button">&#8592;</a>
        
        <h2 style="text-align: center; margin-top: 0;"><?php echo $text['cdetails']; ?></h2>

        <table class="details-table">
            <tr>
                <th><?php echo $text['cname']; ?></th>
                <td class="view-data"><?php echo htmlspecialchars($class['Class_Name']); ?></td>
            </tr>
            <tr>
                <th><?php echo $text['c_details_label']; ?></th>
                <td><?php echo nl2br(htmlspecialchars($class['Class_Details'])); ?></td>
            </tr>
            <tr>
                <th><?php echo $text['instructor']; ?></th>
                <td class="view-data"><?php echo implode(", ", $coach_list); ?></td>
            </tr>
            <tr>
                        <th><?php echo $text['level']; ?></th>
                        <td>
                            <span class="status-pill level-<?php echo strtolower($class['Level'] ?? ''); ?>">
                                <?php 
                                    $current_level = strtolower($class['Level'] ?? '');
                                    echo htmlspecialchars($current_level == 'advanced' ? $text['advanced'] : $text['beginner']);  
                                ?>
                            </span>
                        </td>
                    </tr>
            <tr>
                <th><?php echo $text['date']; ?></th>
                <td class="view-data"><?php echo date('d M Y', strtotime($class['Date'])); ?></td>
            </tr>
            <tr>
                <th><?php echo $text['time']; ?></th>
                <td class="view-data">
                    <?php echo date("h:i A", strtotime($class['start_time'])) . " to " . date("h:i A", strtotime($class['end_time'])); ?>
                </td>
            </tr>
            <tr>
                    <th><?php echo $text['status']; ?></th>
                    <td>
                        <span class="status-pill status-<?php echo strtolower($class['Status'] ?? ''); ?>">
                            <?php 
                                $current_status = strtolower($class['Status'] ?? '');
                                echo htmlspecialchars(
                                    $current_status == 'completed' 
                                    ? $text['completed'] 
                                    : ($current_status == 'ongoing' ? $text['ongoing'] : $text['cancelled'])
                                );  
                            ?>
                        </span>
                    </td>
                </tr>
        </table>

        <h3 class="section-title"><?php echo $text['sattend']; ?></h3>
            <table class="student-table">
                <thead>
                    <tr>
                        <th style="width: 50px;">No.</th> <th><?php echo $text['sname']; ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($students_res->num_rows > 0): ?>
                        <?php 
                        $i = 1; // Initialize the counter 
                        while($stu = $students_res->fetch_assoc()): 
                        ?>
                            <tr>
                                <td>#<?php echo $i++; ?>.</td> <td><?php echo htmlspecialchars($stu['Name']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2" style="text-align: center; color: #999;"><?php echo $text['noenroll']; ?>.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

        <div class="action-bar" style="margin-top: 30px;">
            <a href="schedule.php" class="btn btn-back"><?php echo $text['back']; ?></a>
            
            <?php if ($user_role === 'Admin'): ?>
                <a href="edit_classinfo.php?id=<?php echo $class_id; ?>" class="btn btn-edit" style="background-color: #ffc107; color: black; padding: 10px 15px; border-radius: 4px; text-decoration: none; font-weight: bold;">
                    <?php echo $text['edit_class']; ?>
                </a>
            <?php endif; ?>

            <a href="make_announcement.php?id=<?php echo $class_id; ?>" class="btn-action btn-announcement" style="text-decoration: none; background-color: #007bff; color: white; padding: 10px 15px; border-radius: 4px; font-weight: bold;">
                <?php echo ($has_announcement) ? "View Announcement" :  $text['makeann']; ; ?>
            </a>
        </div>
    </div>
</div>

<script>
    function changeLang(lang) { 
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.set('lang', lang);
        window.location.search = urlParams.toString();
    }
    function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
    function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
</script>
</body>
</html>