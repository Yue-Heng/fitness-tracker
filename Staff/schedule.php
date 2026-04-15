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

$days = ['Tuesday', 'Thursday', 'Friday'];
$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$start = date('Y-m-01', strtotime($month));
$end = date('Y-m-t', strtotime($month));
$today = date('Y-m-d');

// 1. Auto-update past classes to Completed
$sql_update = "UPDATE class SET Status='Completed' WHERE Date < '$today' AND Status != 'Canceled'";
mysqli_query($conn, $sql_update);

// 2. Generate missing classes for the month
$current = $start;
while ($current <= $end) {
    $dayName = date('l', strtotime($current));
    if (in_array($dayName, $days)) {
        $check = "SELECT * FROM class WHERE Date='$current'";
        $checkResult = mysqli_query($conn, $check);
        
        if (mysqli_num_rows($checkResult) == 0) {
            $newStatus = ($current < $today) ? 'Completed' : 'Ongoing';
            
            // 1. Insert the Class
            $sql_insert = "INSERT INTO class (Staff_ID, Class_Name, Date, start_time, end_time, Status)
                           VALUES (1, 'Wushu', '$current', '20:00:00', '22:00:00', '$newStatus')";
            
            if (mysqli_query($conn, $sql_insert)) {
                // 2. Get the ID of the class we just created
                $new_class_id = mysqli_insert_id($conn);

                // 3. Automatically enroll ALL students into this specific class ID
                // This ensures the dashboard query and attendance list find the students
                $enroll_query = "INSERT INTO class_enrollment (Stud_ID, Class_ID)
                                 SELECT Stud_ID, $new_class_id FROM student";
                
                mysqli_query($conn, $enroll_query);
            }
        }
    }
    $current = date('Y-m-d', strtotime($current . ' +1 day'));
}

/** * 3. IMPROVED QUERY: 
 * We use LEFT JOIN to check if an announcement exists for each class.
 * If 'Announcement_ID' is NULL, it means no announcement exists.
 */
$sql = "SELECT c.*, a.Class_ID as Has_Announcement 
        FROM class c
        LEFT JOIN announcement a ON c.Class_ID = a.Class_ID
        WHERE DATE_FORMAT(c.Date, '%Y-%m') = '$month' 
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
    <?php include 'sidebar.php'; ?>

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
                <th><?php echo $text['attendance']; ?></th>
                <th><?php echo $text['makeann']; ?></th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = mysqli_fetch_assoc($result)): 
                $statusClass = 'status-' . strtolower($row['Status']);
            ?>
            <tr>
                <td style="line-height: 1.4;">
                    <div style="font-weight: bold;"><?php echo $row['Date']; ?></div>
                    <div style="font-size: 0.85em; color: #555;">
                        <?php 
                            $start_t = date("h:i A", strtotime($row['start_time']));
                            $end_t = date("h:i A", strtotime($row['end_time']));
                            echo $start_t . " - " . $end_t; 
                        ?>
                    </div>
                </td>
                
                <td>
                    <?php if ($row['Status'] !== 'Completed'): ?>
                        <a href="class_details.php?id=<?php echo $row['Class_ID']; ?>" class="class-link" style="text-decoration: none;">
                            <?php echo htmlspecialchars($row['Class_Name']); ?>
                        </a>
                    <?php else: ?>
                        <span><?php echo htmlspecialchars($row['Class_Name']); ?></span>
                    <?php endif; ?>
                </td>
                
                <td>
                    <span class="status-pill <?php echo $statusClass; ?>">
                        <?php echo $text[strtolower($row['Status'])] ?? $row['Status']; ?>
                    </span>
                </td>

                <td>
    <?php 
    // Calculate if the class date is older than 7 days from today
    $classDate = new DateTime($row['Date']);
    $todayDate = new DateTime(date('Y-m-d'));
    $interval = $todayDate->diff($classDate);
    $isPastOneWeek = ($interval->invert == 1 && $interval->days > 7);

    // Only show "Mark Attendance" if User is Admin OR Class is within 7 days
    if ($user_role === 'Admin' || !$isPastOneWeek): 
    ?>
        <a href="mark_attendance.php?id=<?php echo $row['Class_ID']; ?>" class="btn-action btn-attendance">
            <?php echo $text['attendance']; ?>
        </a>
    <?php else: ?>
        <span style="color: #999; font-size: 0.85em;">
            <i><?php echo $text['locked'] ?? 'Attendance Locked'; ?></i>
        </span>
    <?php endif; ?>
</td>

<td>
    <a href="make_announcement.php?id=<?php echo $row['Class_ID']; ?>" class="btn-action btn-announcement">
        <?php echo ($row['Has_Announcement']) ? $text['editann'] : $text['makeann']; ?>
    </a>
</td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <script>
    function changeLang(lang) { window.location.href = 'schedule.php?lang=' + lang; }
    </script>
</body>
</html>