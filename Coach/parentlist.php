<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

require '../lang.php';
include('../db_connect.php');

$session_user = $_SESSION['user'];
$stmt_user = $conn->prepare("SELECT Staff_ID FROM staff WHERE Username = ?");
$stmt_user->bind_param("s", $session_user);
$stmt_user->execute();
$user_data = $stmt_user->get_result()->fetch_assoc();
$user_id = $user_data['Staff_ID'];

$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;

// Sort logic
$sort_col = isset($_GET['sort']) ? $_GET['sort'] : 'Full_Name';
$sort_order = isset($_GET['order']) && $_GET['order'] == 'desc' ? 'DESC' : 'ASC';

$allowed_cols = ['Full_Name', 'Phone', 'Email'];
if (!in_array($sort_col, $allowed_cols)) { $sort_col = 'Full_Name'; }

// SQL Query - Adjust table/column names to match your schema
// This example assumes a 'parent' table and a way to count their students
$sql = "SELECT p.*, (SELECT GROUP_CONCAT(Name SEPARATOR ', ') FROM student WHERE Parent_ID = p.Parent_ID) as children
        FROM parent p
        WHERE p.Full_Name LIKE '%$search%' OR p.Phone_Number LIKE '%$search%'
        ORDER BY $sort_col $sort_order 
        LIMIT $limit";
$result = mysqli_query($conn, $sql);

function toggleOrder($current_col, $target_col, $current_order) {
    return ($current_col == $target_col && $current_order == 'ASC') ? 'desc' : 'asc';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $text['parent_list'] ?? 'Parent List'; ?></title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="header">
        <div class="header-left">
            <button class="open-btn" onclick="w3_open()">☰</button>
            <a href="main.php" class="home-link">
        <span class="material-symbols-outlined">home</span>
    </a>
            <h1><?php echo $text['viewplist']; ?></h1>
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

    <div style="margin: 20px auto; width: 95%;">
        
        <form method="GET" action="parentlist.php" style="margin-bottom: 20px; display: flex; justify-content: center; align-items: center; gap: 15px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <input type="text" name="search" class="search-input" placeholder="<?php echo $text['searchp']; ?>..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn btn-save" style="padding: 8px 15px;"><?php echo $text['search']; ?></button>
            </div>

            <div style="margin-left: auto;">
                <span><?php echo $text['show']; ?>: </span>
                <select onchange="location.href='?limit='+this.value" class="limit-selector">
                    <option value="10" <?php if($limit == 10) echo 'selected'; ?>>10</option>
                    <option value="25" <?php if($limit == 25) echo 'selected'; ?>>25</option>
                </select>
            </div>
        </form>

        <table>
            <thead>
                <tr>
                    <th>
                        <a class="sort-link" href="?sort=Full_Name&order=<?php echo toggleOrder($sort_col, 'Full_Name', $sort_order); ?>">
                            <?php echo $text['PName']; ?> <span class="arrow"><?php echo ($sort_col == 'Full_Name' ? ($sort_order == 'ASC' ? '▲' : '▼') : '↕'); ?></span>
                        </a>
                    </th>
                    <th><?php echo $text['phone']; ?> </th>
                    <th><?php echo $text['role']; ?> </th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while($row = mysqli_fetch_assoc($result)): ?>
                    <tr onclick="window.location='parent_details.php?id=<?php echo $row['Parent_ID']; ?>'">
                        <td><strong><?php echo htmlspecialchars($row['Full_Name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($row['Phone_Number']); ?></td>
                        <td><?php echo htmlspecialchars(strtolower($row['Role']) == 'parent' ? $text['parent'] : $text['guardian']); ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" style="text-align: center; padding: 20px; color: #999;"><?php echo $row['nop']; ?>.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
<script>
    function changeLang(lang) { 
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.set('lang', lang);
        window.location.href = 'parentlist.php?' + urlParams.toString();
    }

    function w3_open() { 
        document.getElementById("mySidebar").classList.add("active"); 
    }
    
    function w3_close() { 
        document.getElementById("mySidebar").classList.remove("active"); 
    }
</script>
</html>