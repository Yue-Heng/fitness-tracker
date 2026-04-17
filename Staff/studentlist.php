<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

require '../lang.php';
include('../db_connect.php');

// --- 1. DELETE LOGIC (Existing) ---
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    $conn->begin_transaction();
    try {
        $del_enroll = $conn->prepare("DELETE FROM class_enrollment WHERE Stud_ID = ?");
        $del_enroll->bind_param("s", $delete_id);
        $del_enroll->execute();

        $del_attn = $conn->prepare("DELETE FROM attendance WHERE Stud_ID = ?");
        $del_attn->bind_param("s", $delete_id);
        $del_attn->execute();

        $del_stud = $conn->prepare("DELETE FROM student WHERE Stud_ID = ?");
        $del_stud->bind_param("s", $delete_id);
        $del_stud->execute();

        $conn->commit();
        echo "<script>alert('Student deleted successfully'); window.location.href='studentlist.php';</script>";
    } catch (Exception $e) {
        $conn->rollback();
        echo "<script>alert('Error deleting student');</script>";
    }
}

// --- 2. SEARCH, LIMIT & SORT LOGIC ---
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;

// Get sort column and order (default to Name ASC)
$sort_col = isset($_GET['sort']) ? $_GET['sort'] : 'Name';
$sort_order = isset($_GET['order']) && $_GET['order'] == 'desc' ? 'DESC' : 'ASC';

// Whitelist columns to prevent SQL injection
$allowed_cols = ['Stud_ID', 'Name', 'Gender', 'Level'];
if (!in_array($sort_col, $allowed_cols)) { $sort_col = 'Name'; }

$sql = "SELECT Stud_ID, Name, Age, Gender, Level
        FROM student 
        WHERE Name LIKE '%$search%' OR Stud_ID LIKE '%$search%'
        ORDER BY $sort_col $sort_order 
        LIMIT $limit";
$result = mysqli_query($conn, $sql);

// Function to toggle order for links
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
    <title><?php echo $text['viewslist'] ?? 'Student List'; ?></title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <style>
        .sort-link { color: white; text-decoration: none; display: flex; align-items: center; justify-content: space-between; }
        .sort-link:hover { text-decoration: underline; }
        .arrow { font-size: 0.8em; margin-left: 5px; }
        /* Clean row hover */
        tbody tr:hover { background-color: #f1f7ff; cursor: pointer; }
    </style>
</head>

<body>
    <?php include 'sidebar.php'; ?>

    <div class="header">
        <div class="header-left">
            <button class="open-btn" onclick="w3_open()">☰</button>
            <h1><?php echo $text['viewslist'] ?? 'Student List'; ?></h1>
        </div>
        <div class="header-right">
            <a href="../logout.php"><?php echo $text['logout']; ?></a>
        </div>
    </div>

    <div style="margin: 20px auto; width: 95%;">
        
        <div class="search-container">
            <form method="GET" action="studentlist.php">
                <input type="hidden" name="lang" value="<?php echo $lang; ?>">
                <input type="text" name="search" class="search-input" placeholder="Search name or ID..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn btn-save" style="padding: 8px 15px;">Search</button>
            </form>

            <div>
                <span>Show: </span>
                <select onchange="changeLimit(this.value)" class="limit-selector">
                    <option value="10" <?php if($limit == 10) echo 'selected'; ?>>10</option>
                    <option value="25" <?php if($limit == 25) echo 'selected'; ?>>25</option>
                    <option value="50" <?php if($limit == 50) echo 'selected'; ?>>50</option>
                </select>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>
                        <a class="sort-link" href="?sort=Stud_ID&order=<?php echo toggleOrder($sort_col, 'Stud_ID', $sort_order); ?>&search=<?php echo $search; ?>">
                            ID <span class="arrow"><?php echo ($sort_col == 'Stud_ID' ? ($sort_order == 'ASC' ? '▲' : '▼') : '↕'); ?></span>
                        </a>
                    </th>
                    <th>
                        <a class="sort-link" href="?sort=Name&order=<?php echo toggleOrder($sort_col, 'Name', $sort_order); ?>&search=<?php echo $search; ?>">
                            <?php echo $text['name'] ?? 'Full Name'; ?> <span class="arrow"><?php echo ($sort_col == 'Name' ? ($sort_order == 'ASC' ? '▲' : '▼') : '↕'); ?></span>
                        </a>
                    </th>
                    </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while($row = mysqli_fetch_assoc($result)): ?>
                    <tr onclick="window.location='student_details.php?id=<?php echo $row['Stud_ID']; ?>'">
                        <td style="color: #666; font-family: monospace;">#<?php echo htmlspecialchars($row['Stud_ID']); ?></td>
                        <td>
                            <a href="student_details.php?id=<?php echo $row['Stud_ID']; ?>" style="text-decoration: none; font-weight: bold; color: #007bff;">
                                <?php echo htmlspecialchars($row['Name']); ?>
                            </a>
                        </td>
                        <td><?php echo ($row['Gender'] == 'Male' ? $text['male'] : $text['female']); ?></td>
                        <td>
                            <?php 
                            $lvlClass = (strtolower($row['Level']) == 'advanced') ? 'level-advanced' : 'level-beginner';
                            ?>
                            <span class="status-pill <?php echo $lvlClass; ?>" style="font-size: 0.8em; padding: 4px 10px;">
                                <?php echo htmlspecialchars($row['Level']); ?>
                            </span>
                        </td>
                        
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align: center; padding: 20px; color: #999;">No students found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <script>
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