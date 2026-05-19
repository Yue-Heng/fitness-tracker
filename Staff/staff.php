<?php
session_start();

// 1. Session Check MUST be at the very top
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

include '../db_connect.php'; 
require '../lang.php';

$session_user = $_SESSION['user'];

// 2. Fetch full user details
$stmt = $conn->prepare("SELECT Staff_ID, Role, Full_name FROM staff WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

if (!$user_data) {
    session_destroy();
    header("Location: ../index.php");
    exit();
}

$user_role = $user_data['Role'];
$user_id   = $user_data['Staff_ID'];
$full_name = $user_data['Full_name'];

// 3. Handle limit with a whitelist for security
$allowed_limits = [5, 10, 20];
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5;
if (!in_array($limit, $allowed_limits)) { $limit = 5; }

// 4. Fetch only coaches with the applied limit using Prepared Statements
$sql = "SELECT Staff_ID, Full_name, Gender, Phone_Number FROM staff WHERE Role = 'Coach' LIMIT ?";
$stmt_list = $conn->prepare($sql);
$stmt_list->bind_param("i", $limit);
$stmt_list->execute();
$result = $stmt_list->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <title><?php echo $text['stafflist']; ?></title>
</head>
<body>

<?php include 'sidebar.php'; ?>

    <div class="header">
        <div class="header-left">
            <button class="open-btn" onclick="w3_open()">☰</button>
            <a href="main.php" class="home-link">
        <span class="material-symbols-outlined"><?php echo $text['home']; ?></span>
    </a>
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
                <a href="add_staff.php" class="btn add-btn" style="text-decoration: none;">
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
                <?php if($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <a href="staff_details.php?id=<?php echo $row['Staff_ID']; ?>" style="font-weight: bold; color: #007bff; text-decoration: none;">
                                <?php echo htmlspecialchars($row['Full_name']); ?>
                            </a>
                        </td>
                        <td><?php echo ($row['Gender'] == 'Male' ? $text['male'] : $text['female']); ?></td>
                        <td><?php echo htmlspecialchars($row['Phone_Number']); ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="3" style="text-align:center; padding: 20px;"><?php echo $text['no_found']; ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

<script>
function changeLimit(limit) {
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set('limit', limit);
    window.location.href = 'staff.php?' + urlParams.toString();
}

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