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

// 3. Fetch Class Details
$class_stmt = $conn->prepare("SELECT Class_Name, Date FROM class WHERE Class_ID = ?");
$class_stmt->bind_param("i", $class_id);
$class_stmt->execute();
$class_res = $class_stmt->get_result()->fetch_assoc();

if (!$class_res) {
    die("Class not found.");
}

$class_name = $class_res['Class_Name'];
$db_class_date = $class_res['Date'];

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

    // Process every student listed in the form
    if (isset($_POST['student_ids'])) {
        foreach ($_POST['student_ids'] as $Stud_ID) {
            $status = 'Absent'; // Default status
            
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

// 6. Fetch ONLY students enrolled in this specific class
$query = "SELECT s.Stud_ID, s.Name, a.Status 
          FROM student s 
          INNER JOIN class_enrollment ce ON s.Stud_ID = ce.Stud_ID
          LEFT JOIN attendance a ON s.Stud_ID = a.Stud_ID 
              AND a.Class_ID = ? 
              AND a.Date = ?
          WHERE ce.Class_ID = ?
          ORDER BY s.Name ASC";

$stmt = $conn->prepare($query);
// Bind: class_id, date, and class_id again for the WHERE clause
$stmt->bind_param("isi", $class_id, $db_class_date, $class_id);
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
        .dash-btn { padding: 10px 20px; border-radius: 5px; color: white; font-weight: bold; cursor: pointer; border: none; }
        .chk-box { transform: scale(1.5); cursor: pointer; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="header">
    <div class="header-left">
        <button class="open-btn" onclick="w3_open()">☰</button>
        <a href="main.php" class="home-link">
        <span class="material-symbols-outlined"><?php echo $row['home']; ?></span>
    </a>
        <h1><?php echo $text['markattn']; ?></h1>
    </div>
</div>

<form method="POST" action="">
    <div style="padding: 20px; max-width: 900px; margin: 0 auto;">
        <div style="background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; border-left: 5px solid #28a745; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
            <h2 style="margin: 0;"><?php echo htmlspecialchars($class_name); ?></h2>
            <p style="margin: 5px 0 0; color: #666;"><?php echo $row['date']; ?>: <strong><?php echo date('d M Y', strtotime($db_class_date)); ?></strong></p>
        </div>
        
        <table class="attendance-table" style="width:100%; border-collapse: collapse; background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
    <thead>
        <tr style="background: #f4f4f4; border-bottom: 2px solid #333;"> 
            <th style="padding: 15px; text-align: left; color: #000 !important;"><?php echo $text['sname']; ?></th>
            <th style="padding: 15px; text-align: center; color: #000 !important;">
                <label style="cursor: pointer;">
                    <input type="checkbox" id="selectAllPresent" onclick="toggleAll(this)" style="transform: scale(1.2);"> 
                    <?php echo $text['present']; ?> (<?php echo $row['all']; ?>)
                </label>
            </th>
            <th style="padding: 15px; text-align: center; color: #000 !important;"><?php echo $text['excused']; ?></th>
        </tr>
    </thead>
    <tbody>
        <?php while($row = $students->fetch_assoc()): ?>
        <tr style="border-bottom: 1px solid #eee;">
            <td style="padding: 15px;">
                <?php echo htmlspecialchars($row['Name']); ?>
                <input type="hidden" name="student_ids[]" value="<?php echo $row['Stud_ID']; ?>">
            </td>
            <td style="padding: 15px; text-align: center;">
                <input type="checkbox" class="chk-box pres-chk" 
                       name="present[<?php echo $row['Stud_ID']; ?>]" 
                       value="Present" 
                       onclick="toggleExcuse(<?php echo $row['Stud_ID']; ?>, 'pres')"
                       <?php echo ($row['Status'] == 'Present') ? 'checked' : ''; ?>>
            </td>
            <td style="padding: 15px; text-align: center;">
                <input type="checkbox" class="chk-box exc-chk" 
                       name="excused[<?php echo $row['Stud_ID']; ?>]" 
                       value="Excused" 
                       onclick="toggleExcuse(<?php echo $row['Stud_ID']; ?>, 'exc')"
                       <?php echo ($row['Status'] == 'Excused') ? 'checked' : ''; ?>>
            </td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>

        <div style="margin-top: 20px; display: flex; gap: 10px;">
            <a href="schedule.php" class="dash-btn" style="background: #6c757d; text-decoration: none;">Back</a>
            <button type="submit" class="dash-btn" style="background: #28a745;">Save Attendance</button>
        </div>
    </div>
</form>

<script>
// Function for the "Tick All" Present checkbox
function toggleAll(source) {
    const presentBoxes = document.querySelectorAll('.pres-chk');
    const excuseBoxes = document.querySelectorAll('.exc-chk');
    
    presentBoxes.forEach((cb, index) => {
        cb.checked = source.checked;
        // If ticking 'All Present', untick all 'Excused'
        if (source.checked) {
            excuseBoxes[index].checked = false;
        }
    });
}

// Function to handle mutual exclusivity (can't be Present AND Excused)
function toggleExcuse(id, type) {
    const pres = document.querySelector(`input[name="present[${id}]"]`);
    const exc = document.querySelector(`input[name="excused[${id}]"]`);
    
    if (type === 'pres' && pres.checked) {
        exc.checked = false;
    } else if (type === 'exc' && exc.checked) {
        pres.checked = false;
    }
    
    // Sync the "Tick All" header: uncheck it if any individual box is manually unchecked
    if (!pres.checked) {
        document.getElementById('selectAllPresent').checked = false;
    }
}

function changeLang(lang) { window.location.href = '?id=<?php echo $class_id; ?>&lang=' + lang; }
</script>

</body>
</html>