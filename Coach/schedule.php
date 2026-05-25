<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

require '../lang.php';
include('../db_connect.php');

// --- DELETE LOGIC ---
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);

    // 1. Delete bridge table records first
    $del_coaches = $conn->prepare("DELETE FROM class_coaches WHERE Class_ID = ?");
    $del_coaches->bind_param("i", $delete_id);
    $del_coaches->execute();

    $del_enroll = $conn->prepare("DELETE FROM class_enrollment WHERE Class_ID = ?");
    $del_enroll->bind_param("i", $delete_id);
    $del_enroll->execute();
    
    $del_ann = $conn->prepare("DELETE FROM announcement WHERE Class_ID = ?");
    $del_ann->bind_param("i", $delete_id);
    $del_ann->execute();

    // 2. Finally, delete the actual class
    $stmt_del = $conn->prepare("DELETE FROM class WHERE Class_ID = ?");
    $stmt_del->bind_param("i", $delete_id);

    if ($stmt_del->execute()) {
        echo "<script>alert('Class deleted successfully!'); window.location.href='schedule.php';</script>";
    } else {
        echo "<script>alert('Error deleting class: " . $conn->error . "');</script>";
    }
}

$session_user = $_SESSION['user'];
$stmt = $conn->prepare("SELECT Staff_ID, Role, Full_name FROM staff WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

$user_role = $user_data['Role'];
$user_id   = $user_data['Staff_ID'];

$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$start = date('Y-m-01', strtotime($month));
$end = date('Y-m-t', strtotime($month));
$today = date('Y-m-d');

// 1. Auto-update past classes to Completed
$sql_update = "UPDATE class SET Status='Completed' WHERE Date < '$today' AND Status != 'Canceled'";
mysqli_query($conn, $sql_update);


/** * 3. FILTERED QUERY: 
 * We join 'class' with 'class_coaches' to filter by the logged-in Coach's ID.
 * We still use LEFT JOIN for announcements to keep that functionality.
 */
$sql = "SELECT c.*, a.Class_ID as Has_Announcement 
        FROM class c
        INNER JOIN class_coaches cc ON c.Class_ID = cc.Class_ID
        LEFT JOIN announcement a ON c.Class_ID = a.Class_ID
        WHERE cc.Staff_ID = ? 
        AND DATE_FORMAT(c.Date, '%Y-%m') = ? 
        ORDER BY c.Date ASC, c.start_time ASC";

$stmt_list = $conn->prepare($sql);
$stmt_list->bind_param("is", $user_id, $month);
$stmt_list->execute();
$result = $stmt_list->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $text['schedule']; ?></title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
</head>

<body>
    <?php require 'sidebar.php';?>

    <div class="header">
        <div class="header-left">
            <button class="open-btn" onclick="w3_open()">☰</button>
            <a href="main.php" class="home-link">
        <span class="material-symbols-outlined">home</span>
    </a>
            <h1><?php echo $text['cschedule']; ?></h1>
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

    <form method="GET" style="margin: 20px auto; width: 90%; display: flex; align-items: center; gap: 15px;">
        <div style="display: flex; align-items: center;">
            <a href="add_class.php" class="btn add-btn" style="text-decoration: none;">
                <?php echo $text['add_class']?>
            </a>
        </div>

        <div style="margin-left: auto; display: flex; align-items: center; gap: 10px;">
            <input type="month" name="month" value="<?php echo $month; ?>" style="padding: 9px; border-radius: 4px; border: 1px solid #ccc; height: 38px;">
            <button type="submit" class="btn add-btn" style="border: none; cursor: pointer; height: 38px;">
                <?php echo $text['view']; ?>
            </button>
        </div>
    </form>

    <table>
    <thead>
        <tr>
            <th><?php echo $text['date']; ?></th>
            <th><?php echo $text['cname']; ?></th>
            <th><?php echo $text['status']; ?></th>
            <th><?php echo $text['attendance']; ?></th> 
        </tr>
    </thead>
    <tbody>
        <?php while($row = mysqli_fetch_assoc($result)): 
            $statusClass = 'status-' . strtolower($row['Status']);
            $levelClass = 'level-' . strtolower($row['Level']);
            
            $classDate = new DateTime($row['Date']);
            $todayDate = new DateTime(date('Y-m-d'));
            $interval = $todayDate->diff($classDate);
            $isLocked = ($interval->invert == 1 && $interval->days > 7 && $user_role !== 'Admin');
        ?>
        <tr>
            <td style="line-height: 1.4;">
                <div style="font-weight: bold;"><?php echo date('d M Y', strtotime($row['Date'])); ?></div>
                <div style="font-size: 0.85em; color: #555;">
                    <?php echo date("h:i A", strtotime($row['start_time'])) . " - " . date("h:i A", strtotime($row['end_time'])); ?>
                </div>
            </td>
            
            <td>
                <div style="margin-bottom: 8px;">
                    <?php if (!$isLocked): ?>
                        <a href="class_details.php?id=<?php echo $row['Class_ID']; ?>" style="text-decoration: none; font-weight: bold; color: #000;">
                            <?php echo htmlspecialchars($row['Class_Name']); ?>
                        </a>
                    <?php else: ?>
                        <span style="font-weight: bold; color: #555;"><?php echo htmlspecialchars($row['Class_Name']); ?></span>
                    <?php endif; ?>
                </div>
                <span class="status-pill <?php echo $levelClass; ?>" style="font-size: 0.7em; padding: 2px 8px;">
                    <?php 
                                echo htmlspecialchars($levelClass == 'level-advanced' ? $text['advanced'] : $text['beginner']);  
                            ?>
                </span>
            </td>

            <td>
                <span class="status-pill <?php echo $statusClass; ?>">
                    <?php echo $text[strtolower($row['Status'])] ?? $row['Status']; ?>
                </span>
            </td>
            <td>
                <?php if (!$isLocked): ?>
                    <a href="mark_attendance.php?id=<?php echo $row['Class_ID']; ?>" class="btn-action btn-attendance">
                        <?php echo $text['attendance']; ?>
                    </a>
                <?php else: ?>
                    <span style="color: #999; font-size: 0.85em;"><i><?php echo $text['lock']; ?></i></span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>

    <script>
    function changeLang(lang) { 
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.set('lang', lang);
        window.location.search = urlParams.toString();
    }
    </script>
</body>
</html>