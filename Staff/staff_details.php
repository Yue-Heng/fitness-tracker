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
    <link rel="stylesheet" href="staff.css">
    <title><?php echo $row['Full_name']; ?></title>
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
            <h1><?php echo $text['staffinfo']; ?></h1> 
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

    <div class="details-container">
        <table class="details-table">
            <tr>
                <th><?php echo $text['fullname']; ?></th>
                <td><?php echo $row['Full_name']; ?></td>
            </tr>
            <tr>
                <th><?php echo $text['username']; ?></th>
                <td><?php echo $row['Username']; ?></td>
            </tr>
            <tr>
                <th><?php echo $text['gender']; ?></th>
                <td><?php echo ($row['Gender'] == 'Male' ? $text['male'] : $text['female']); ?></td>
            </tr>
            <tr>
                <th><?php echo $text['phone']; ?></th>
                <td><?php echo $row['Phone_Number']; ?></td>
            </tr>
            <tr>
                <th><?php echo $text['role']; ?></th>
                <td><?php echo $row['Role']; ?></td>
            </tr>
        </table>

        <div class="action-bar">
            <?php if ($user_role == 'Admin'): ?>
        <a href="staff.php" class="btn btn-cancel"><?php echo $text['back']; ?></a>
    <?php else: ?>
        <a href="main.php" class="btn btn-cancel"><?php echo $text['back']; ?></a>
    <?php endif; ?>

            
            <a href="edit_staff.php?id=<?php echo $row['Staff_ID']; ?>" class="btn btn-edit"><?php echo $text['edit']; ?></a>
            <?php if ($user_role == 'Admin'): ?>
        <a href="delete_staff.php?id=<?php echo $row['Staff_ID']; ?>" 
               class="btn btn-delete" 
               onclick="return confirm('<?php echo $text['confirm_del']; ?>')">
                <?php echo $text['delete']; ?>
            </a>
    <?php endif; ?>
            
        </div>
    </div>

<script>
function changeLang(lang) {
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set('lang', lang);
    window.location.href = window.location.pathname + '?' + urlParams.toString();
}

function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
</script>

</body>
</html>