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

// Corrected SELECT query to include all fields
$query = "SELECT c.Class_ID, c.class_name, c.class_details, c.Date, c.Status, s.Full_name 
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
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Class</title>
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
</div>

<div class="header">
    <div class="header-left">
        <button class="open-btn" onclick="w3_open()">☰</button>
        <h1>Edit Class Info</h1>
    </div>
    <div class="header-right">
        <a href="../logout.php"><?php echo $text['logout']; ?></a>
    </div>
</div>

<div class="details-container">
    <h2><?php echo $text['cdetails']; ?></h2>
    
    <form action="update_classinfo.php" method="POST">
        <table class="details-table">
            <tr>
                <th><?php echo $text['cname']; ?></th>
                <td><input type="text" name="class_name" value="<?php echo htmlspecialchars($class['class_name']); ?>"></td>
            </tr>
            <tr>
                <th><?php echo $text['c_details_label']; ?></th>
                <td><textarea name="class_details"><?php echo htmlspecialchars($class['class_details']); ?></textarea></td>
            </tr>
            <tr>
                <th><?php echo $text['instructor']; ?></th>
                <td><?php echo $class['Full_name']; ?></td>
            </tr>
            <tr>
                <th><?php echo $text['date']; ?></th>
                <td><input type="date" name="date" value="<?php echo $class['Date']; ?>"></td>
            </tr>
            <tr>
                <th><?php echo $text['status']; ?></th>
                <td>
                    <select name="status">
                        <option value="Ongoing" <?php if($class['Status']=='Ongoing') echo 'selected'; ?>><?php echo $text['ongoing']; ?></option>
                        <option value="Completed" <?php if($class['Status']=='Completed') echo 'selected'; ?>><?php echo $text['completed']; ?></option>
                        <option value="Canceled" <?php if($class['Status']=='Canceled') echo 'selected'; ?>><?php echo $text['canceled']; ?></option>
                    </select>
                </td>
            </tr>
        </table>
        <div class="action-bar">
            <a href="schedule.php" class="btn btn-back"><?php echo $text['back']; ?></a>
            <button type="submit" class="btn btn-save"><?php echo $text['save']; ?></button>
        </div>
    </form>
</div>

<script>
function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
</script>
</body>
</html>