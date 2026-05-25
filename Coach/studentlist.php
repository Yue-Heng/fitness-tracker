<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

require '../lang.php';
include('../db_connect.php');

// Fetch logged-in user ID for the sidebar profile link
$session_user = $_SESSION['user'];
$stmt_user = $conn->prepare("SELECT Staff_ID FROM staff WHERE Username = ?");
$stmt_user->bind_param("s", $session_user);
$stmt_user->execute();
$user_data = $stmt_user->get_result()->fetch_assoc();
$user_id = $user_data['Staff_ID'];

// --- 2. SEARCH, LIMIT & SORT LOGIC ---
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;

$sort_col = isset($_GET['sort']) ? $_GET['sort'] : 'Name';
$sort_order = isset($_GET['order']) && $_GET['order'] == 'desc' ? 'DESC' : 'ASC';

$allowed_cols = ['Name', 'Age', 'Gender', 'Level'];
if (!in_array($sort_col, $allowed_cols)) { $sort_col = 'Name'; }

$sql = "SELECT Stud_ID, Name, Age, Gender, Level
        FROM student 
        WHERE Name LIKE '%$search%' OR Stud_ID LIKE '%$search%'
        ORDER BY $sort_col $sort_order 
        LIMIT $limit";
$result = mysqli_query($conn, $sql);

function toggleOrder($current_col, $target_col, $current_order) {
    if ($current_col == $target_col) {
        return ($current_order == 'ASC') ? 'desc' : 'asc';
    }
    return 'asc';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $text['viewslist'] ; ?></title>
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
            <h1><?php echo $text['viewslist']; ?></h1>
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
        
        <div class="search-container">
            <form method="GET" action="studentlist.php" style="margin: 20px auto; width: 90%; display: flex; justify-content: center; align-items: center; gap: 15px;">
    <div style="display: flex; align-items: center; gap: 10px;">
        <input type="hidden" name="lang" value="<?php echo $lang; ?>">
        <input type="text" name="search" class="search-input" placeholder="<?php echo $text['searchn']; ?>..." value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit" class="btn btn-save" style="padding: 8px 15px;">Search</button>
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
                    <th>
                        <a class="sort-link" href="?sort=Name&order=<?php echo toggleOrder($sort_col, 'Name', $sort_order); ?>">
                            <?php echo $text['fullname']; ?> <span class="arrow"><?php echo ($sort_col == 'Name' ? ($sort_order == 'ASC' ? '▲' : '▼') : '↕'); ?></span>
                        </a>
                        
                    </th>
                    <th>
                        <a class="sort-link" href="?sort=Age&order=<?php echo toggleOrder($sort_col, 'Age', $sort_order); ?>">
                            <?php echo $text['age']; ?> <span class="artext"><?php echo ($sort_col == 'Age' ? ($sort_order == 'ASC' ? '▲' : '▼') : '↕'); ?></span>
                        </a>
                    </th>
                    <th>
                        <a class="sort-link" href="?sort=Gender&order=<?php echo toggleOrder($sort_col, 'Gender', $sort_order); ?>">
                            <?php echo $text['gender']; ?> <span class="artext"><?php echo ($sort_col == 'Gender' ? ($sort_order == 'ASC' ? '▲' : '▼') : '↕'); ?></span>
                        </a>
                    </th>
                    <th>
                        <a class="sort-link" href="?sort=Level&order=<?php echo toggleOrder($sort_col, 'Level', $sort_order); ?>">
                            <?php echo $text['level']; ?><span class="arrow"><?php echo ($sort_col == 'Level' ? ($sort_order == 'ASC' ? '▲' : '▼') : '↕'); ?></span>
                            </a>
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($result)): ?>
                <tr onclick="window.location='student_details.php?id=<?php echo $row['Stud_ID']; ?>'">
                    <td><?php echo htmlspecialchars($row['Name']); ?></td>
                    <td><?php echo htmlspecialchars($row['Age']); ?></td>
                    <td><?php echo ($row['Gender'] == 'Male' ? $text['male'] : $text['female']); ?></td>
                    <td>
                        <?php $lvlClass = (strtolower($row['Level']) == 'advanced') ? 'level-advanced' : 'level-beginner'; ?>
                        <span class="status-pill <?php echo $lvlClass; ?>">
                            <?php 
                                echo htmlspecialchars($lvlClass == 'level-advanced' ? $text['advanced'] : $text['beginner']);  
                            ?>
                        </span>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <script>
        function changeLang(lang) { 
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.set('lang', lang);
        window.location.href = 'studentlist.php?' + urlParams.toString();
    }

    function changeLimit(limit) {
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.set('limit', limit);
        window.location.href = 'studentlist.php?' + urlParams.toString();
    }

    function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
    function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
    </script>
</body>
</html>