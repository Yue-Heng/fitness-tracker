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

$query = "SELECT c.Class_ID, c.class_name, c.class_details, c.Date, c.start_time, c.end_time, c.Status, s.Full_name 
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
    <div class="card" style="position: relative; padding-top: 20px;"> <a href="schedule.php?lang=<?php echo $lang; ?>" class="back-button" 
           style="position: absolute; top: 20px; left: 20px; text-decoration: none; font-size: 24px; color: #333;">
           &#8592;
        </a>
        
        <h2 style="text-align: center; margin-top: 0;"><?php echo $text['cdetails']; ?></h2>
        
        <form action="update_classinfo.php" method="POST">
        
        <form action="update_classinfo.php" method="POST">
            <input type="hidden" name="class_id" value="<?php echo $class['Class_ID']; ?>">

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
                    <th><?php echo $text['time'] ?? 'Time Slot'; ?></th>
                    <td>
                        <div style="display: flex; gap: 5px; align-items: center;">
                            <input type="time" name="start_time" value="<?php echo $class['start_time']; ?>">
                            <span>to</span>
                            <input type="time" name="end_time" value="<?php echo $class['end_time']; ?>">
                        </div>
                    </td>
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
                
                <?php if (isset($_GET['id'])): ?>
                    <button type="button" onclick="confirmDelete(<?php echo $_GET['id']; ?>)" class="btn delete-btn" style="border: none; cursor: pointer;  background-color: #dc3545; color: white; border-radius: 4px;">
                        <?php echo $text['delete'] ?? 'Delete'; ?>
                    </button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<script>
function confirmDelete(id) {
    if (confirm("Are you sure you want to delete this class?")) {
        window.location.href = "add_class.php?delete_id=" + id;
    }
}
function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
</script>
</body>
</html>