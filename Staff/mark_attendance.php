<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

include '../db_connect.php';
require '../lang.php';

$session_user = $_SESSION['user'];
$stmt = $conn->prepare("SELECT Staff_ID, Role, Full_name FROM staff WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

$user_role = $user_data['Role'];
$user_id   = $user_data['Staff_ID']; // This is the ID used for the back button

// Security: Only allow Staff/Coaches
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../index.php");
    exit();
}

$class_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch Class Name for the title
$class_stmt = $conn->prepare("SELECT Class_Name FROM class WHERE Class_ID = ?");
$class_stmt->bind_param("i", $class_id);
$class_stmt->execute();
$class_name = $class_stmt->get_result()->fetch_assoc()['Class_Name'] ?? "Unknown Class";

// --- Handle Form Submission (Save/Edit Logic) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['attendance'])) {
    $date = date('Y-m-d');
    
    // ON DUPLICATE KEY UPDATE ensures that if a record exists for this Stud_ID+Class_ID+Date, it updates instead of inserting
    $stmt = $conn->prepare("INSERT INTO attendance (Stud_ID, Class_ID, Date, Status) 
                            VALUES (?, ?, ?, ?) 
                            ON DUPLICATE KEY UPDATE Status = VALUES(Status)");

    foreach ($_POST['attendance'] as $Stud_ID => $status) {
        if (empty($status)) continue; // Skip if no status selected

        $stmt->bind_param("iiss", $Stud_ID, $class_id, $date, $status);
        $stmt->execute();
    }
    echo "<script>alert('Attendance updated successfully!'); window.location.href='schedule.php';</script>";
    exit();
}

// Fetch students and their current attendance status for today
$date = date('Y-m-d');
$query = "SELECT s.Stud_ID, s.Name, a.Status 
          FROM student s 
          JOIN class_enrollment ce ON s.Stud_ID = ce.Stud_ID 
          LEFT JOIN attendance a ON s.Stud_ID = a.Stud_ID 
              AND a.Class_ID = ? 
              AND a.Date = ?
          WHERE ce.Class_ID = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("isi", $class_id, $date, $class_id);
$stmt->execute();
$students = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <title><?php echo $text['markattn']; ?>- <?php echo htmlspecialchars($class_name); ?></title>
</head>
<body>

<div id="mySidebar" class="sidebar">
    <button onclick="w3_close()" class="close-btn">&times;</button>
    <a href="main.php"><?php echo $text['home']; ?></a>
    <?php if ($user_role == 'Admin'): ?>
        <a href="staff.php"><?php echo $text['stafflist']; ?></a>
    <?php else: ?>
        <a href="staff_details.php?id=<?php echo $user_id; ?>"><?php echo $text['profile']; ?></a>
    <?php endif; ?>
    <a href="schedule.php"><?php echo $text['schedule']; ?></a>
</div>

<div class="header">
    <div class="header-left">
        <button class="open-btn" onclick="w3_open()">☰</button>
        <h1><?php echo $text['markattn']; ?></h1>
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

<form method="POST" action="">
    <div style="margin: 20px auto; width: 90%;">
        <h2><?php echo htmlspecialchars($class_name); ?> (<?php echo date('Y-m-d'); ?>)</h2>
        
        <table class="attendance-table">
            <thead>
                <tr>
                    <th><?php echo $text['sname']; ?></th>
                    <th><?php echo $text['status']; ?></th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $students->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['Name']); ?></td>
                    <td>
                        <select name="attendance[<?php echo $row['Stud_ID']; ?>]">
                            <option value="" <?php echo (empty($row['Status'])) ? 'selected' : ''; ?> disabled>-- Select --</option>
                            <option value="Present" <?php echo ($row['Status'] == 'Present') ? 'selected' : ''; ?>><?php echo $text['present']; ?></option>
                            <option value="Absent" <?php echo ($row['Status'] == 'Absent') ? 'selected' : ''; ?>><?php echo $text['absent']; ?></option>
                            <option value="Late" <?php echo ($row['Status'] == 'Late') ? 'selected' : ''; ?>><?php echo $text['late']; ?></option>
                            <option value="Excused" <?php echo ($row['Status'] == 'Excused') ? 'selected' : ''; ?>><?php echo $text['excused']; ?></option>
                        </select>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div class="action-bar" style="margin-top: 20px; display: flex; gap: 10px;">
            <a href="schedule.php?id=<?php echo $user_id; ?>" class="btn btn-cancel" style="text-decoration: none; padding: 10px 20px; background: #ccc; color: #000; border-radius: 4px;">
                <?php echo $text['back']; ?>
            </a>
            <button type="submit" class="btn btn-save" style="padding: 10px 20px; background: #28a745; color: #fff; border: none; border-radius: 4px; cursor: pointer;">
                <?php echo $text['save']; ?>
            </button>
        </div>
    </div>
</form>

<script>
function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
function changeLang(lang) { window.location.href = '?id=<?php echo $class_id; ?>&lang=' + lang; }
</script>

</body>
</html>