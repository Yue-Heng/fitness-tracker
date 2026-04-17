<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

require '../lang.php';
include('../db_connect.php');

// --- DELETE LOGIC ---
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);

    // 1. Delete bridge table records first (to avoid Foreign Key errors)
    // Delete Coach Assignments
    $del_coaches = $conn->prepare("DELETE FROM class_coaches WHERE Class_ID = ?");
    $del_coaches->bind_param("i", $delete_id);
    $del_coaches->execute();

    // Delete Student Enrollments
    $del_enroll = $conn->prepare("DELETE FROM class_enrollment WHERE Class_ID = ?");
    $del_enroll->bind_param("i", $delete_id);
    $del_enroll->execute();
    
    // Delete associated Announcements (optional, but recommended)
    $del_ann = $conn->prepare("DELETE FROM announcement WHERE Class_ID = ?");
    $del_ann->bind_param("i", $delete_id);
    $del_ann->execute();

    // 2. Finally, delete the actual class
    $stmt_del = $conn->prepare("DELETE FROM class WHERE Class_ID = ?");
    $stmt_del->bind_param("i", $delete_id);

    if ($stmt_del->execute()) {
        echo "<script>alert('Class deleted successfully!'); window.location.href='schedule.php';</script>";
    } else {
        echo "<script>alert('Error deleting class: " . $conn->error . "');</script>";
    }
}

$session_user = $_SESSION['user'];
$stmt = $conn->prepare("SELECT Staff_ID, Role, Full_name FROM staff WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

$user_role = $user_data['Role'];
$user_id   = $user_data['Staff_ID'];

// Date handling
$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
// Updated query to fetch Coach Names and Level
$sql = "SELECT c.*, GROUP_CONCAT(s.Full_name SEPARATOR ', ') as Coaches
            FROM class c
            LEFT JOIN class_coaches cc ON c.Class_ID = cc.Class_ID
            LEFT JOIN staff s ON cc.Staff_ID = s.Staff_ID
            GROUP BY c.Class_ID
            ORDER BY c.Date ASC, c.start_time ASC";
$result = mysqli_query($conn, $sql);
$start = date('Y-m-01', strtotime($month));
$end = date('Y-m-t', strtotime($month));
$today = date('Y-m-d');

// 1. Auto-update past classes to Completed
$sql_update = "UPDATE class SET Status='Completed' WHERE Date < '$today' AND Status != 'Canceled'";
mysqli_query($conn, $sql_update);

// 2. Generate missing classes for the month based on Wushu rules
$current = $start;

// First, fetch all active Coach IDs into an array once
$coach_query = "SELECT Staff_ID FROM staff WHERE Role = 'Coach'";
$coach_res = mysqli_query($conn, $coach_query);
$all_coach_ids = [];
while($c_row = mysqli_fetch_assoc($coach_res)) {
    $all_coach_ids[] = $c_row['Staff_ID'];
}

while ($current <= $end) {
    $dayName = date('l', strtotime($current));
    
    $levels_to_create = [];
    if (in_array($dayName, ['Tuesday', 'Friday'])) {
        $levels_to_create = ['Beginner', 'Advanced'];
    } elseif ($dayName === 'Thursday') {
        $levels_to_create = ['Advanced'];
    }

    foreach ($levels_to_create as $lvl) {
        $check = "SELECT * FROM class WHERE Date='$current' AND Level='$lvl'";
        $checkResult = mysqli_query($conn, $check);
        
        if (mysqli_num_rows($checkResult) == 0) {
            $newStatus = ($current < $today) ? 'Completed' : 'Ongoing';
            $className = "Wushu (" . $lvl . ")";

            $sql_insert = "INSERT INTO class (Class_Name, Level, Date, start_time, end_time, Status, Capacity)
                           VALUES ('$className', '$lvl', '$current', '20:00:00', '22:00:00', '$newStatus', 20)";

            if (mysqli_query($conn, $sql_insert)) {
                $new_class_id = mysqli_insert_id($conn);

                // --- RANDOM COACH ASSIGNMENT ---
                if (!empty($all_coach_ids)) {
                    // Pick a random number of coaches (e.g., between 1 and 2)
                    // but not exceeding the total number of coaches available
                    $max_to_assign = min(count($all_coach_ids), 2); 
                    $num_coaches = rand(1, $max_to_assign);
                    
                    // Shuffle the array and pick the first N coaches
                    $temp_coaches = $all_coach_ids;
                    shuffle($temp_coaches);
                    $assigned_coaches = array_slice($temp_coaches, 0, $num_coaches);

                    foreach ($assigned_coaches as $coach_id) {
                        $coach_sql = "INSERT INTO class_coaches (Class_ID, Staff_ID) VALUES ($new_class_id, $coach_id)";
                        mysqli_query($conn, $coach_sql);
                    }
                }
                // -------------------------------

                // Auto-enroll students
                $enroll_query = "INSERT INTO class_enrollment (Stud_ID, Class_ID)
                                 SELECT Stud_ID, $new_class_id FROM student WHERE Level = '$lvl'";
                mysqli_query($conn, $enroll_query);
            }
        }
    }
    $current = date('Y-m-d', strtotime($current . ' +1 day'));
}

// 3. Fetch classes with Announcement status
// 3. Fetch classes with BOTH Coach names and Announcement status
$sql = "SELECT c.*, 
               GROUP_CONCAT(s.Full_name SEPARATOR ', ') as Coaches,
               a.Class_ID as Has_Announcement 
        FROM class c
        LEFT JOIN class_coaches cc ON c.Class_ID = cc.Class_ID
        LEFT JOIN staff s ON cc.Staff_ID = s.Staff_ID
        LEFT JOIN announcement a ON c.Class_ID = a.Class_ID
        WHERE DATE_FORMAT(c.Date, '%Y-%m') = '$month' 
        GROUP BY c.Class_ID
        ORDER BY c.Date ASC, c.start_time ASC";

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $text['schedule']; ?></title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
</head>

<body>
    <?php require 'sidebar.php';?>

    <div class="header">
        <div class="header-left">
            <button class="open-btn" onclick="w3_open()">☰</button>
            <h1><?php echo $text['cschedule']; ?></h1>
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

    <form method="GET" style="margin: 20px auto; width: 90%; display: flex; align-items: center; gap: 15px;">
        <div style="display: flex; align-items: center;">
            <a href="add_class.php" class="btn add-btn" style="text-decoration: none;">
                <?php echo $text['add_class']?>
            </a>
        </div>

        <div style="margin-left: auto; display: flex; align-items: center; gap: 10px;">
            <input type="month" name="month" value="<?php echo $month; ?>" style="padding: 9px; border-radius: 4px; border: 1px solid #ccc; height: 38px;">
            <button type="submit" class="btn add-btn" style="border: none; cursor: pointer; height: 38px;">
                <?php echo $text['view']; ?>
            </button>
        </div>
    </form>

    <table>
    <thead>
        <tr>
            <th><?php echo $text['date']; ?></th>
            <th><?php echo $text['cname']; ?></th>
            <th><?php echo $text['status']; ?></th>
            <th><?php echo $text['coaches'] ?? 'Coaches'; ?></th> <th><?php echo $text['attendance']; ?></th> </tr>
    </thead>
    <tbody>
        <?php while($row = mysqli_fetch_assoc($result)): 
            $levelColor = ($row['Level'] == 'Advanced') ? '#dc3545' : '#28a745';
            $statusClass = 'status-' . strtolower($row['Status']);
            
            // Logic for the 7-day Lock
            $classDate = new DateTime($row['Date']);
            $todayDate = new DateTime(date('Y-m-d'));
            $interval = $todayDate->diff($classDate);
            $isLocked = ($interval->invert == 1 && $interval->days > 7 && $user_role !== 'Admin');
        ?>
        <tr>
            <td style="line-height: 1.4;">
                <div style="font-weight: bold;"><?php echo date('d M Y', strtotime($row['Date'])); ?></div>
                <div style="font-size: 0.85em; color: #555;">
                    <?php echo date("h:i A", strtotime($row['start_time'])) . " - " . date("h:i A", strtotime($row['end_time'])); ?>
                </div>
            </td>
            
            <td>
                <div style="margin-bottom: 5px;">
                    <?php if (!$isLocked): ?>
                        <a href="class_details.php?id=<?php echo $row['Class_ID']; ?>" style="text-decoration: none; font-weight: bold; color: #007bff;">
                            <?php echo htmlspecialchars($row['Class_Name']); ?>
                        </a>
                    <?php else: ?>
                        <span style="font-weight: bold; color: #555;"><?php echo htmlspecialchars($row['Class_Name']); ?></span>
                    <?php endif; ?>
                </div>
                <span style="background-color: <?php echo $levelColor; ?>; color: white; padding: 2px 8px; border-radius: 10px; font-size: 0.7em; text-transform: uppercase; font-weight: bold;">
                    <?php echo $row['Level']; ?>
                </span>
            </td>

            <td>
                <span class="status-pill <?php echo $statusClass; ?>">
                    <?php echo $text[strtolower($row['Status'])] ?? $row['Status']; ?>
                </span>
            </td>

            <td style="font-size: 0.85em; color: #555;">
                <?php if (!empty($row['Coaches'])): ?>
                    <div style="display: flex; flex-direction: column; gap: 2px;">
                        <?php 
                            $coachList = explode(', ', $row['Coaches']);
                            foreach ($coachList as $cName) echo "<span>• " . htmlspecialchars($cName) . "</span>";
                        ?>
                    </div>
                <?php else: ?>
                    <i style="color: #999;">Unassigned</i>
                <?php endif; ?>
            </td>

            <td>
                <?php if (!$isLocked): ?>
                    <a href="mark_attendance.php?id=<?php echo $row['Class_ID']; ?>" class="btn-action btn-attendance" style="background: #28a745; color: white; padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 0.85em; display: inline-block;">
                        <?php echo $text['attendance']; ?>
                    </a>
                <?php else: ?>
                    <span style="color: #999; font-size: 0.85em;"><i>Locked</i></span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>

    <script>
    function changeLang(lang) { 
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.set('lang', lang);
        window.location.search = urlParams.toString();
    }
    </script>
</body>
</html>