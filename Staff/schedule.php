<?php
session_start();

/* If user not logged in → redirect */
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

/* Prevent back button cache */
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

require '../lang.php';
include('../db_connect.php');

// Get the username from session
$session_user = $_SESSION['user'];

// Fetch the full user details from the database
$stmt = $conn->prepare("SELECT Staff_ID, Role, Full_name FROM staff WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

$user_role = $user_data['Role'];
$user_id   = $user_data['Staff_ID'];
$full_name = $user_data['Full_name'];


$days = ['Tuesday', 'Thursday', 'Friday'];
$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
// Get first and last day of month
$start = date('Y-m-01', strtotime($month));
$end = date('Y-m-t', strtotime($month));

$today = date('Y-m-d');

$sql_update = "UPDATE class 
               SET Status='Completed'
               WHERE Date < '$today'
               AND Status != 'Cancelled'";

mysqli_query($conn, $sql_update);

$current = $start;

while ($current <= $end) {

    $dayName = date('l', strtotime($current));

    if (in_array($dayName, $days)) {

        // Check if date already exists
        $check = "SELECT * FROM class WHERE Date='$current'";
        $checkResult = mysqli_query($conn, $check);

        if (mysqli_num_rows($checkResult) == 0) {

            $sql_insert = "INSERT INTO class (Staff_ID, class_name, Date, Status)
                           VALUES (1, 'Wushu', '$current', 'Ongoing')";

            mysqli_query($conn, $sql_insert);
        }
    }

    // Move to next day
    $current = date('Y-m-d', strtotime($current . ' +1 day'));
}

// Get selected month
$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

// Fetch class schedule for that month
$sql = "SELECT * FROM class 
        WHERE DATE_FORMAT(Date, '%Y-%m') = '$month'
        ORDER BY Date ASC";

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Class Schedule</title>
    <link rel="stylesheet" href="../main.css">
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

<!-- Month Picker -->
<form method="GET" style="text-align:center; margin-bottom:20px;">
    <input type="month" name="month" value="<?php echo $month; ?>">
    <button type="submit"><?php echo $text['view']; ?></button>
</form>

<form method="POST" action="update_status.php">

<table>
    <tr>
        <th><?php echo $text['date']; ?></th>
        <th><?php echo $text['cname']; ?></th>
        <th><?php echo $text['status']; ?></th>
    </tr>

    <?php while($row = mysqli_fetch_assoc($result)) { ?>
    <tr>
        <td><?php echo $row['Date']; ?></td>
        <td><?php echo $row['Class_Name']; ?></td>

        <td>
            <select name="status[<?php echo $row['Class_ID']; ?>]">
                <option value="Ongoing" <?php if($row['Status']=="Ongoing") echo "selected"; ?>><?php echo $text['ongoing']; ?></option>
                <option value="Completed" <?php if($row['Status']=="Completed") echo "selected"; ?>><?php echo $text['completed']; ?></option>
                <option value="Cancelled" <?php if($row['Status']=="Cancelled") echo "selected"; ?>><?php echo $text['canceled']; ?></option>
            </select>
        </td>
    </tr>
    <?php } ?>

</table>

<br>
<div style="text-align:center;">
    <button type="submit" class="save-btn"><?php echo $text['save']; ?></button>
</div>

</form>

<script>
function w3_open() {
    document.getElementById("mySidebar").classList.add("active");
}

function w3_close() {
    document.getElementById("mySidebar").classList.remove("active");
}

function changeLang(lang) {
    window.location.href = 'schedule.php?lang=' + lang;
}
</script>
</body>
</html>