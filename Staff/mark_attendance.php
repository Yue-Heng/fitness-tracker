<?php
session_start();
include '../db_connect.php';
require '../lang.php';

// 1. Initial Login Check
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

$session_user = $_SESSION['user'];
$class_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// 2. Fetch Staff details FIRST so we know the Role
$stmt = $conn->prepare("SELECT Staff_ID, Role, Full_name FROM staff WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

if (!$user_data) {
    header("Location: ../logout.php");
    exit();
}

$user_role = $user_data['Role'];
$user_id   = $user_data['Staff_ID'];

// 3. Fetch Class Details (to get the Class Date for the security check)
$class_stmt = $conn->prepare("SELECT Class_Name, Date FROM class WHERE Class_ID = ?");
$class_stmt->bind_param("i", $class_id);
$class_stmt->execute();
$class_res = $class_stmt->get_result()->fetch_assoc();

if (!$class_res) {
    die("Class not found.");
}

$class_name = $class_res['Class_Name'];
$db_class_date = $class_res['Date'];

// 4. SECURITY CHECK: 7-Day Lock (Now that we have Role and Class Date)
$classDateObj = new DateTime($db_class_date);
$todayObj = new DateTime();
$diff = $todayObj->diff($classDateObj);

// If not Admin and Date is in the past (invert=1) and > 7 days
if ($user_role !== 'Admin' && $diff->invert == 1 && $diff->days > 7) {
    echo "<script>alert('Attendance for this session is locked (older than 7 days).'); window.location.href='schedule.php';</script>";
    exit();
}

// 5. HANDLE SUBMISSION
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['attendance'])) {
    // We use the Class's actual scheduled date for the attendance record
    $record_date = $db_class_date; 
    
    $stmt = $conn->prepare("INSERT INTO attendance (Stud_ID, Class_ID, Date, Status) 
                            VALUES (?, ?, ?, ?) 
                            ON DUPLICATE KEY UPDATE Status = VALUES(Status)");

    foreach ($_POST['attendance'] as $Stud_ID => $status) {
        if (empty($status)) continue; 
        $stmt->bind_param("iiss", $Stud_ID, $class_id, $record_date, $status);
        $stmt->execute();
    }
    echo "<script>alert('Attendance updated successfully!'); window.location.href='schedule.php';</script>";
    exit();
}

// 6. Fetch Students and current status
$query = "SELECT s.Stud_ID, s.Name, a.Status 
          FROM student s 
          LEFT JOIN attendance a ON s.Stud_ID = a.Stud_ID 
              AND a.Class_ID = ? 
              AND a.Date = ?
          ORDER BY s.Name ASC";

$stmt = $conn->prepare($query);
$stmt->bind_param("is", $class_id, $db_class_date);
$stmt->execute();
$students = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <title><?php echo $text['markattn']; ?> - <?php echo htmlspecialchars($class_name); ?></title>
    <style>
        /* Small UI cleanup for the table */
        .attendance-table th { color: white; }
        .dash-btn { padding: 10px 20px; border-radius: 5px; color: white; font-weight: bold; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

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
        <a href="../logout.php" style="color: white; margin-left: 15px;"><?php echo $text['logout']; ?></a>
    </div>
</div>

<form method="POST" action="">
    <div style="padding: 20px; max-width: 900px; margin: 0 auto;">
        <div style="background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; border-left: 5px solid #28a745;">
            <h2 style="margin: 0;"><?php echo htmlspecialchars($class_name); ?></h2>
            <p style="margin: 5px 0 0; color: #666;">Class Date: <strong><?php echo date('d M Y', strtotime($db_class_date)); ?></strong></p>
        </div>
        
        <table class="attendance-table" style="width:100%; border-collapse: collapse; background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <thead>
    <tr style="background: #f4f4f4; border-bottom: 2px solid #333;"> <th style="padding: 15px; text-align: left; color: #000 !important;"><?php echo $text['sname']; ?></th>
        <th style="padding: 15px; text-align: left; color: #000 !important;"><?php echo $text['status']; ?></th>
    </tr>
</thead>
            <tbody>
                <?php while($row = $students->fetch_assoc()): ?>
                <tr style="border-bottom: 1px solid #eee;">
                    <td style="padding: 15px;"><?php echo htmlspecialchars($row['Name']); ?></td>
                    <td style="padding: 15px;">
                        <select name="attendance[<?php echo $row['Stud_ID']; ?>]" style="padding: 8px; border-radius: 4px; border: 1px solid #ccc; width: 100%;">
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

        <div style="margin-top: 20px; display: flex; gap: 10px;">
            <a href="schedule.php" class="dash-btn" style="background: #6c757d; text-decoration: none;">
                <?php echo $text['back']; ?>
            </a>
            <button type="submit" class="dash-btn" style="border: none; cursor: pointer; background: #28a745;">
                <?php echo $text['save']; ?>
            </button>
        </div>
    </div>
</form>

<script>
function changeLang(lang) { window.location.href = '?id=<?php echo $class_id; ?>&lang=' + lang; }
// Sidebar functions
function w3_open() { document.getElementById("mySidebar").style.display = "block"; }
function w3_close() { document.getElementById("mySidebar").style.display = "none"; }
</script>

</body>
</html>