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

// Fetch logged-in user details (Staff_ID and Role)
$stmt = $conn->prepare("SELECT Staff_ID, Role FROM staff WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

$user_role = $user_data['Role'];
$user_id   = $user_data['Staff_ID'];

// 2. Validate Target ID
if (!isset($_GET['id'])) {
    header("Location: staff.php");
    exit();
}
$staff_id = $_GET['id']; // No need for real_escape if using Prepared Statements

// 3. Handle Form Submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullname = $_POST['fullname'];
    $username = $_POST['username'];
    $gender   = $_POST['gender'];
    $phone    = $_POST['phone'];

    // Updated Query: Removed password logic from here as it's handled in changepw.php
    $update_stmt = $conn->prepare("UPDATE staff SET Full_name = ?, Username = ?, Gender = ?, Phone_Number = ? WHERE Staff_ID = ?");
    $update_stmt->bind_param("ssssi", $fullname, $username, $gender, $phone, $staff_id);

    if ($update_stmt->execute()) {
        $log_action = "Updated profile for staff: " . $fullname . " (ID: #" . $staff_id . ")";
        $log_stmt = $conn->prepare("INSERT INTO audit_logs (Staff_ID, Action) VALUES (?, ?)");
        $log_stmt->bind_param("ss", $_SESSION['full_name'], $log_action);
        $log_stmt->execute();
        header("Location: staff_details.php?id=$staff_id&msg=updated");
        exit();
    } else {
        $error = "Error updating record: " . $conn->error;
    }
}

// 4. Fetch Staff Data using Prepared Statement (Safer & Cleaner)
$fetch_stmt = $conn->prepare("SELECT * FROM staff WHERE Staff_ID = ?");
$fetch_stmt->bind_param("i", $staff_id);
$fetch_stmt->execute();
$row = $fetch_stmt->get_result()->fetch_assoc();

if (!$row) {
    die("Error: Staff member not found.");
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <title><?php echo $text['edit']; ?> - <?php echo htmlspecialchars($row['Full_name']); ?></title>
    <style>
       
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
        <h1><?php echo $text['edit_profile']; ?></h1> 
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

<div class="edit-container">
    <div class="card">
        <a href="staff_details.php?id=<?php echo $staff_id; ?>" class="back-arrow">&#8592;</a>
        <h2 style="text-align: center; margin-bottom: 25px;"><?php echo $text['edit_profile'] ?? 'Edit Profile'; ?></h2>

        <?php if(isset($error)) echo "<p style='color:red;'>$error</p>"; ?>

        <form method="POST">
            <div class="form-group">
                <label><?php echo $text['fullname']; ?></label>
                <input type="text" name="fullname" value="<?php echo htmlspecialchars($row['Full_name']); ?>" required>
            </div>

            <div class="form-group">
                <label><?php echo $text['username']; ?></label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($row['Username']); ?>" required>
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
                <input type="text" name="phone" value="<?php echo htmlspecialchars($row['Phone_Number']); ?>" required>
            </div>

            <div class="action-bar">
                <a href="staff_details.php?id=<?php echo $staff_id; ?>" class="btn btn-cancel"><?php echo $text['back']; ?></a>
                <button type="submit" class="btn btn-save"><?php echo $text['save']; ?></button>
            </div>
        </form>
    </div>
</div>

<script>
     function changeLang(lang) { 
        window.location.href = 'edit_staff.php?id=<?php echo urlencode($staff_id); ?>&lang=' + lang; 
    }
function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
</script>

</body>
</html>