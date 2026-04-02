<?php
session_start();
include '../db_connect.php'; 
require '../lang.php';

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

if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: staff.php");
    exit();
}

$staff_id = mysqli_real_escape_string($conn, $_GET['id']);

// --- Handle Form Submission ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $gender   = mysqli_real_escape_string($conn, $_POST['gender']);
    $phone    = mysqli_real_escape_string($conn, $_POST['phone']);

    $update_sql = "UPDATE staff SET 
                   Full_name = '$fullname', 
                   Username = '$username', 
                   Gender = '$gender', 
                   Phone_Number = '$phone' 
                   WHERE Staff_ID = '$staff_id'";

    if (mysqli_query($conn, $update_sql)) {
        header("Location: staff_details.php?id=$staff_id&msg=updated");
        exit();
    } else {
        $error = "Error updating record: " . mysqli_error($conn);
    }
}

// --- Fetch Current Data ---
$sql = "SELECT * FROM staff WHERE Staff_ID = '$staff_id'";
$result = mysqli_query($conn, $sql);
$row = mysqli_fetch_assoc($result);

if (!$row) {
    echo "Coach not found.";
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="../main.css">
    <title><?php echo $text['edit']; ?> - <?php echo $row['Full_name']; ?></title>
    <style>
        .edit-container { width: 50%; margin: 30px auto; padding: 20px; border: 2px solid #000; background: #fff; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: bold; margin-bottom: 5px; }
        .form-group input, .form-group select { 
            width: 100%; padding: 8px; border: 1px solid #000; box-sizing: border-box; 
        }
        .action-bar { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
        .btn { padding: 10px 20px; text-decoration: none; border: 1px solid #000; cursor: pointer; font-weight: bold; }
        .btn-save { background-color: #28a745; color: white; }
        .btn-cancel { background-color: #6c757d; color: white; }
    </style>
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
            <h1><?php echo $text['edit']; ?>: <?php echo $row['Full_name']; ?></h1> 
        </div>
    </div>

    <div class="edit-container">
        <?php if(isset($error)) echo "<p style='color:red;'>$error</p>"; ?>

        <form method="POST">
            <div class="form-group">
                <label><?php echo $text['fullname']; ?></label>
                <input type="text" name="fullname" value="<?php echo $row['Full_name']; ?>" required>
            </div>

            <div class="form-group">
                <label><?php echo $text['username']; ?></label>
                <input type="text" name="username" value="<?php echo $row['Username']; ?>" required>
            </div>

            <div class="form-group">
                <label><?php echo $text['gender']; ?></label>
                <select name="gender">
                    <option value="Male" <?php if($row['Gender'] == 'Male') echo 'selected'; ?>><?php echo $text['male']; ?></option>
                    <option value="Female" <?php if($row['Gender'] == 'Female') echo 'selected'; ?>><?php echo $text['female']; ?></option>
                </select>
            </div>

            <div class="form-group">
                <label><?php echo $text['phone']; ?></label>
                <input type="text" name="phone" value="<?php echo $row['Phone_Number']; ?>" required>
            </div>

            <div class="action-bar">
                <a href="staff_details.php?id=<?php echo $staff_id; ?>" class="btn btn-cancel"><?php echo $text['back']; ?></a>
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