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

// Auto-update past classes to Completed
$sql_update = "UPDATE class SET Status='Completed' WHERE Date < '$today' AND Status != 'Canceled'";
mysqli_query($conn, $sql_update);

// Generate missing classes
$current = $start;
while ($current <= $end) {
    $dayName = date('l', strtotime($current));
    if (in_array($dayName, $days)) {
        $check = "SELECT * FROM class WHERE Date='$current'";
        $checkResult = mysqli_query($conn, $check);
        if (mysqli_num_rows($checkResult) == 0) {
            $newStatus = ($current < $today) ? 'Completed' : 'Ongoing';
            
            $sql_insert = "INSERT INTO class (Staff_ID, Class_Name, Date, start_time, end_time, Status)
               VALUES (1, 'Wushu', '$current', '20:00:00', '22:00:00', '$newStatus')";
            mysqli_query($conn, $sql_insert);
        }
    }
    $current = date('Y-m-d', strtotime($current . ' +1 day'));
}

// MODIFIED: Fetch start_time in the query
$sql = "SELECT * FROM class WHERE DATE_FORMAT(Date, '%Y-%m') = '$month' ORDER BY Date ASC, start_time ASC";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title><?php echo $text['schedule']; ?></title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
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
    <a href="#"><?php echo $text['testing']; ?></a>

</div>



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
    

<h2></h2>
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
    <tr>
        <th><?php echo $text['date']; ?></th>
        <th><?php echo $text['cname']; ?></th>
        <th><?php echo $text['status']; ?></th>
        <th><?php echo $text['attendance']; ?></th>
        <th><?php echo $text['announcement']; ?></th>
    </tr>

    <?php while($row = mysqli_fetch_assoc($result)) { 
        $statusClass = 'status-' . strtolower($row['Status']);
        // Format the time to be cleaner (e.g., 08:00 PM)
        $displayTime = date("h:i A", strtotime($row['start_time']));
    ?>
    <tr>
        <td style="line-height: 1.4;">
            <div style="font-weight: bold;"><?php echo $row['Date']; ?></div>
            <div style="font-size: 0.85em; color: #555;">
                <?php 
                    $start = date("h:i A", strtotime($row['start_time']));
                    $end = date("h:i A", strtotime($row['end_time']));
                    echo $start . " - " . $end; 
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
            <a href="mark_attendance.php?id=<?php echo $row['Class_ID']; ?>" class="btn-action btn-attendance">
                 <?php echo $text['attendance']; ?>
            </a>
        </td>
        <td>
            <?php if ($existing_ann): ?>
                            <a href="make_announcement.php?id=<?php echo $row['Class_ID']; ?>" class="btn-action btn-announcement">
                                <?php echo $text['editann']; ?>
            <?php else: ?> 
            <a href="make_announcement.php?id=<?php echo $row['Class_ID']; ?>" class="btn-action btn-announcement">
                <?php echo $text['announcement']; ?>
            </a>
            <?php endif; ?>
        </td>
        
    </tr>
    <?php } ?>
</table>

<script>
function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
function changeLang(lang) { window.location.href = 'schedule.php?lang=' + lang; }
</script>
</body>
</html>