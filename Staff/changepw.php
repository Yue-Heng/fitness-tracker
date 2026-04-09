<?php
session_start();
include '../db_connect.php'; 
require '../lang.php';

// 1. Authentication Check
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

$session_user = $_SESSION['user'];

// Fetch logged-in user details
$stmt = $conn->prepare("SELECT Staff_ID, Role FROM staff WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

$user_role = $user_data['Role'];
$user_id   = $user_data['Staff_ID'];

$target_id = isset($_GET['id']) ? $_GET['id'] : $user_id;

$message = "";
$msg_type = "";

// 2. Handle Password Update Logic
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_password'])) {
    $current_pass = $_POST['current_password'];
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    if ($new_pass !== $confirm_pass) {
        $message = $text['error_mismatch'] ?? "New passwords do not match!";
        $msg_type = "error";
    } else {
        $fetch_stmt = $conn->prepare("SELECT Password FROM staff WHERE Staff_ID = ?");
        $fetch_stmt->bind_param("i", $target_id);
        $fetch_stmt->execute();
        $res = $fetch_stmt->get_result()->fetch_assoc();

        if ($res && password_verify($current_pass, $res['Password'])) {
            $new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
            $update_stmt = $conn->prepare("UPDATE staff SET Password = ? WHERE Staff_ID = ?");
            $update_stmt->bind_param("si", $new_hash, $target_id);
            
            if ($update_stmt->execute()) {
                $message = $text['update_success'] ?? "Password updated successfully!";
                $msg_type = "success";
            } else {
                $message = "Database error.";
                $msg_type = "error";
            }
        } else {
            $message = $text['error_wrong_pass'] ?? "Current password is incorrect.";
            $msg_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <title><?php echo $text['cpassword']; ?></title>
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
        <h1><?php echo $text['cpassword']; ?></h1> 
    </div>
    
    <div class="header-right">
        <div class="dropdown-wrapper">
            <form method="GET" id="langForm">
                <?php if(isset($_GET['id'])): ?>
                    <input type="hidden" name="id" value="<?php echo $_GET['id']; ?>">
                <?php endif; ?>
                
                <select name="lang" onchange="this.form.submit()">
                    <option value="en" <?php if($_SESSION['lang'] == 'en') echo 'selected'; ?>>English</option>
                    <option value="ms" <?php if($_SESSION['lang'] == 'ms') echo 'selected'; ?>>Malay</option>
                    <option value="zh" <?php if($_SESSION['lang'] == 'zh') echo 'selected'; ?>>Chinese</option>
                </select>
            </form>
        </div>
        <a href="../logout.php"><?php echo $text['logout']; ?></a>
    </div>
</div>

<div class="edit-container">
    <div class="card">
        <a href="edit_staff.php?id=<?php echo $target_id; ?>" class="back-arrow">&#8592;</a>
        
        <h2 style="text-align: center; margin-bottom: 25px;"><?php echo $text['cpassword']; ?></h2>

        <?php if($message): ?>
            <p id="<?php echo ($msg_type == 'error') ? 'error-msg' : ''; ?>" 
               style="<?php echo ($msg_type == 'success') ? 'color: green; text-align:center;' : ''; ?>">
                <?php echo $message; ?>
            </p>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label><?php echo $text['current_password'] ?? 'Current Password'; ?></label>
                <input type="password" name="current_password" required>
            </div>

            <div class="form-group">
                <label><?php echo $text['new_password'] ?? 'New Password'; ?></label>
                <input type="password" name="new_password" required>
            </div>

            <div class="form-group">
                <label><?php echo $text['confirm_password'] ?? 'Confirm New Password'; ?></label>
                <input type="password" name="confirm_password" required>
            </div>

            <div class="action-bar">
                <a href="edit_staff.php?id=<?php echo $target_id; ?>" class="btn btn-cancel"><?php echo $text['back']; ?></a>
                <button type="submit" name="update_password" class="btn btn-save"><?php echo $text['save']; ?></button>
            </div>
        </form>
    </div>
</div>

<script>
function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
</script>

</body>
</html>