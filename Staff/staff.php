<?php
session_start();
include '../db_connect.php'; 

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

require '../lang.php';

// 1. Get the limit from the URL, default to 5 if not set
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5;

// 2. Fetch only coaches with the applied limit
$sql = "SELECT * FROM staff WHERE Role = 'Coach' LIMIT $limit";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <title><?php echo $text['stafflist']; ?></title>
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
            <h1><?php echo $text['stafflist']; ?></h1> 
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

    <div style="padding: 20px;">
        <form method="GET" style="margin: 20px auto; width: 90%; display: flex; justify-content: center; align-items: center; gap: 15px;">
    <div style="display: flex; align-items: center;">
        <a href="add_class.php" class="btn add-btn" style="text-decoration: none;">
            <?php echo $text['add']?>
        </a>
    </div>

    <div style="margin-left: auto;">
        <span><?php echo $text['show']; ?>: </span>
                <select id="rowLimit" class="limit-selector" onchange="changeLimit(this.value)">
                    <option value="5" <?php if($limit == 5) echo 'selected'; ?>>5</option>
                    <option value="10" <?php if($limit == 10) echo 'selected'; ?>>10</option>
                    <option value="20" <?php if($limit == 20) echo 'selected'; ?>>20</option>
                </select>
                <span> <?php echo $text['entries']; ?></span>
    </div>
</form>

        <table>
            <thead>
                <tr>
                    <th><?php echo $text['fullname']; ?></th>
                    <th><?php echo $text['gender']; ?></th>
                    <th><?php echo $text['phone']; ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if(mysqli_num_rows($result) > 0): ?>
                    <?php while($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td>
                            <a href="staff_details.php?id=<?php echo $row['Staff_ID']; ?>">
                                <?php echo $row['Full_name']; ?>
                            </a>
                        </td>
                        <td><?php echo ($row['Gender'] == 'Male' ? $text['male'] : $text['female']); ?></td>
                        <td><?php echo $row['Phone_Number']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="3" style="text-align:center;"><?php echo $text['no_found']; ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

<script>
// Keep existing parameters when changing limit
function changeLimit(limit) {
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set('limit', limit);
    window.location.href = 'staff.php?' + urlParams.toString();
}

// Keep existing parameters when changing language
function changeLang(lang) {
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set('lang', lang);
    window.location.href = 'staff.php?' + urlParams.toString();
}

function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
</script>

</body>
</html>