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

// 2. Fetch Staff details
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

// 3. Fetch Class Details (including Level)
$class_stmt = $conn->prepare("SELECT Class_Name, Date, Level FROM class WHERE Class_ID = ?");
$class_stmt->bind_param("i", $class_id);
$class_stmt->execute();
$class_res = $class_stmt->get_result()->fetch_assoc();

if (!$class_res) {
    die("Class not found.");
}

$class_name = $class_res['Class_Name'];
$db_class_date = $class_res['Date'];
$class_level = $class_res['Level'];

// 4. SECURITY CHECK: 7-Day Lock
$classDateObj = new DateTime($db_class_date);
$todayObj = new DateTime();
$diff = $todayObj->diff($classDateObj);

if ($user_role !== 'Admin' && $diff->invert == 1 && $diff->days > 7) {
    echo "<script>alert('Attendance for this session is locked.'); window.location.href='schedule.php';</script>";
    exit();
}

// 5. HANDLE SUBMISSION
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $record_date = $db_class_date; 
    
    $stmt = $conn->prepare("INSERT INTO attendance (Stud_ID, Class_ID, Date, Status) 
                            VALUES (?, ?, ?, ?) 
                            ON DUPLICATE KEY UPDATE Status = VALUES(Status)");

    if (isset($_POST['student_ids'])) {
        foreach ($_POST['student_ids'] as $Stud_ID) {
            $status = 'Absent'; // Default
            
            if (isset($_POST['excused'][$Stud_ID])) {
                $status = 'Excused';
            } elseif (isset($_POST['present'][$Stud_ID])) {
                $status = 'Present';
            }

            $stmt->bind_param("iiss", $Stud_ID, $class_id, $record_date, $status);
            $stmt->execute();
        }
    }
    echo "<script>alert('Attendance updated successfully!'); window.location.href='schedule.php';</script>";
    exit();
}

// 6. Fetch ONLY students who currently match this class's level
$query = "SELECT s.Stud_ID, s.Name, a.Status 
          FROM student s 
          LEFT JOIN attendance a ON s.Stud_ID = a.Stud_ID 
              AND a.Class_ID = ? 
              AND a.Date = ?
          WHERE s.Level = ? 
          ORDER BY s.Name ASC";

$stmt = $conn->prepare($query);
// Bind: class_id, date, and the class_level (which we fetched in section 3)
$stmt->bind_param("iss", $class_id, $db_class_date, $class_level);
$stmt->execute();
$students = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <title><?php echo $text['markattn']; ?> - <?php echo htmlspecialchars($class_name); ?></title>
    <style>
        .attendance-table th { color: #000; padding: 15px; text-align: center; border-bottom: 2px solid #333; }
        .attendance-table td { padding: 12px; text-align: center; border-bottom: 1px solid #eee; }
        .dash-btn { padding: 10px 20px; border-radius: 5px; color: white; font-weight: bold; cursor: pointer; border: none; text-decoration: none; display: inline-block; }
        .chk-box { transform: scale(1.5); cursor: pointer; }
        .level-badge { padding: 3px 10px; border-radius: 12px; font-size: 0.8em; color: white; text-transform: uppercase; margin-left: 10px; }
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
        <h1><?php echo $text['markattn']; ?></h1>
    </div>
    <div class="header-right">
        <a href="../logout.php"><?php echo $text['logout']; ?></a>
    </div>
</div>

<form method="POST" action="">
    <div style="padding: 20px; max-width: 900px; margin: 0 auto;">
        <div style="background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; border-left: 5px solid <?php echo ($class_level == 'Advanced') ? '#dc3545' : '#28a745'; ?>; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
            <div style="display: flex; align-items: center;">
                <h2 style="margin: 0;"><?php echo htmlspecialchars($class_name); ?></h2>
                <span class="level-badge" style="background: <?php echo ($class_level == 'Advanced') ? '#007bff' : '#28a745'; ?>;">
                    <?php 
                                echo htmlspecialchars($class_level == 'Advanced' ? $text['advanced'] : $text['beginner']);
                            ?>
                </span>
            </div>
            <p style="margin: 5px 0 0; color: #666;">
                <?php echo $text['date']; ?>: <strong><?php echo date('d M Y', strtotime($db_class_date)); ?></strong>
            </p>
        </div>
        
        <table class="attendance-table" style="width:100%; border-collapse: collapse; background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <thead>
                <tr style="background: #f4f4f4; border-bottom: 2px solid #333;"> 
                    <th style="padding: 15px; text-align: left;"><?php echo $text['sname']; ?></th>
                    <th style="padding: 15px; text-align: center;">
                        <label style="cursor: pointer;">
                            <input type="checkbox" id="selectAllPresent" onclick="toggleAll(this)" style="transform: scale(1.2);"> 
                            <?php echo $text['present']; ?>
                        </label>
                    </th>
                    <th style="padding: 15px; text-align: center;"><?php echo $text['excused']; ?></th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $students->fetch_assoc()): ?>
                <tr>
                    <td style="padding: 15px; text-align: left;">
                        <?php echo htmlspecialchars($row['Name']); ?>
                        <input type="hidden" name="student_ids[]" value="<?php echo $row['Stud_ID']; ?>">
                    </td>
                    <td>
                        <input type="checkbox" class="chk-box pres-chk" 
                               name="present[<?php echo $row['Stud_ID']; ?>]" 
                               value="Present" 
                               onclick="toggleMutual(<?php echo $row['Stud_ID']; ?>, 'pres')"
                               <?php echo ($row['Status'] == 'Present') ? 'checked' : ''; ?>>
                    </td>
                    <td>
                        <input type="checkbox" class="chk-box exc-chk" 
                               name="excused[<?php echo $row['Stud_ID']; ?>]" 
                               value="Excused" 
                               onclick="toggleMutual(<?php echo $row['Stud_ID']; ?>, 'exc')"
                               <?php echo ($row['Status'] == 'Excused') ? 'checked' : ''; ?>>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div style="margin-top: 20px; display: flex; gap: 10px;">
            <a href="schedule.php" class="dash-btn" style="background: #6c757d;"><?php echo $text['back']; ?></a>
            <button type="submit" class="dash-btn" style="background: #28a745;"><?php echo $text['save'] ; ?></button>
        </div>
    </div>
</form>

<script>
// Sidebar Toggle
function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }

// Tick All Present
function toggleAll(source) {
    const presentBoxes = document.querySelectorAll('.pres-chk');
    const excuseBoxes = document.querySelectorAll('.exc-chk');
    
    presentBoxes.forEach((cb, index) => {
        cb.checked = source.checked;
        if (source.checked) {
            excuseBoxes[index].checked = false; // Uncheck excused if making all present
        }
    });
}

// Mutual Exclusivity
function toggleMutual(id, type) {
    const pres = document.querySelector(`input[name="present[${id}]"]`);
    const exc = document.querySelector(`input[name="excused[${id}]"]`);
    
    if (type === 'pres' && pres.checked) {
        exc.checked = false;
    } else if (type === 'exc' && exc.checked) {
        pres.checked = false;
    }
    
    // Sync Select All header
    if (!pres.checked) {
        document.getElementById('selectAllPresent').checked = false;
    }
}

function changeLang(lang) { 
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set('lang', lang);
    window.location.search = urlParams.toString();
}
</script>

</body>
</html>