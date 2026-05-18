<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

require '../lang.php';
include('../db_connect.php');

$session_user = $_SESSION['user'];
$stmt = $conn->prepare("SELECT Staff_ID, Role, Full_name FROM staff WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

$user_role = $user_data['Role'];
$user_id   = $user_data['Staff_ID'];

$class_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$query = "SELECT c.Class_ID, c.class_name, c.class_details, c.Date, c.start_time, c.end_time, c.Status, c.Level, s.Full_name 
          FROM class c 
          LEFT JOIN staff s ON c.Staff_ID = s.Staff_ID 
          WHERE c.Class_ID = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $class_id);
$stmt->execute();
$class = $stmt->get_result()->fetch_assoc();

if (!$class) {
    die("Error: Class not found.");
}
// 1. Fetch ALL coaches for the grid
$all_coaches_res = $conn->query("SELECT Staff_ID, Full_name FROM staff WHERE Role = 'Coach' ORDER BY Full_name ASC");

// 2. Fetch IDs of coaches currently assigned to THIS class
$assigned_coaches = [];
$stmt_assigned = $conn->prepare("SELECT Staff_ID FROM class_coaches WHERE Class_ID = ?");
$stmt_assigned->bind_param("i", $class_id);
$stmt_assigned->execute();
$res_assigned = $stmt_assigned->get_result();
while ($row = $res_assigned->fetch_assoc()) {
    $assigned_coaches[] = $row['Staff_ID'];
}

// Check if an announcement already exists for this class
$ann_stmt = $conn->prepare("SELECT 1 FROM announcement WHERE Class_ID = ? LIMIT 1");
$ann_stmt->bind_param("i", $class_id);
$ann_stmt->execute();
$has_announcement = $ann_stmt->get_result()->num_rows > 0;
?>

<!DOCTYPE html>
<html>
<head>
    <title><?php echo $text['edit_class'];  ?></title>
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
        <span class="material-symbols-outlined"><?php echo $text['home'];  ?></span>
    </a>
        <h1><?php echo $text['edit_class'];  ?></h1>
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
    <div class="card"> 
        <a href="javascript:void(0);" onclick="history.back();" class="back-button" title="Back">&#8592;</a>
        
        <h2 style="text-align: center; margin-top: 0;"><?php echo $text['cdetails']; ?></h2>
        
        <form action="update_classinfo.php" method="POST">
            <input type="hidden" name="class_id" value="<?php echo $class['Class_ID']; ?>">

            <table class="details-table">
                <tr>
                    <th><?php echo $text['cname']; ?></th>
                    <td><input type="text" name="class_name" value="<?php echo htmlspecialchars($class['class_name']); ?>"></td>
                </tr>
                <tr>
                    <th><?php echo $text['c_details_label']; ?></th>
                    <td><textarea name="class_details"><?php echo htmlspecialchars($class['class_details']); ?></textarea></td>
                </tr>
                <tr>
                    <th><?php echo $text['instructor']; ?></th>
                    <td>
                        <div class="coach-grid">
                            <?php if ($all_coaches_res && $all_coaches_res->num_rows > 0): ?>
                                <?php while($coach = $all_coaches_res->fetch_assoc()): ?>
                                    <label class="coach-item">
                                        <input type="checkbox" name="instructor_ids[]" value="<?php echo $coach['Staff_ID']; ?>"
                                            <?php echo in_array($coach['Staff_ID'], $assigned_coaches) ? 'checked' : ''; ?>>
                                        <?php echo htmlspecialchars($coach['Full_name']); ?>
                                    </label>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p style="color: red;"><?php echo $text['no_found'];  ?>.</p>
                            <?php endif; ?>
                            </div>
                    </td>
                </tr>
                <tr>
                <th><?php echo $text['level'];  ?></th>
                <td>
                    <select name="level" required>
                        <option value="Beginner" <?php if($class['Level'] == 'Beginner') echo 'selected'; ?>><?php echo $text['beginner'];  ?></option>
                        <option value="Advanced" <?php if($class['Level'] == 'Advanced') echo 'selected'; ?>><?php echo $text['advanced'];  ?></option>
                    </select>
                </td>
            </tr>
                <tr>
                    <th><?php echo $text['date']; ?></th>
                    <td><input type="date" name="date" value="<?php echo $class['Date']; ?>"></td>
                </tr>
                <tr>
                    <th><?php echo $text['time'] ?? 'Time Slot'; ?></th>
                    <td>
                        <div style="display: flex; gap: 5px; align-items: center;">
                            <input type="time" name="start_time" value="<?php echo $class['start_time']; ?>">
                            <span><?php echo $text['to'];  ?></span>
                            <input type="time" name="end_time" value="<?php echo $class['end_time']; ?>">
                        </div>
                    </td>
                </tr>
                <tr>
                    <th><?php echo $text['status']; ?></th>
                    <td>
                        <select name="status">
                            <option value="Ongoing" <?php if($class['Status']=='Ongoing') echo 'selected'; ?>><?php echo $text['ongoing']; ?></option>
                            <option value="Completed" <?php if($class['Status']=='Completed') echo 'selected'; ?>><?php echo $text['completed']; ?></option>
                            <option value="Canceled" <?php if($class['Status']=='Canceled') echo 'selected'; ?>><?php echo $text['canceled']; ?></option>
                        </select>
                    </td>
                </tr>
            </table>

            <div class="action-bar">
                <a href="javascript:void(0);" onclick="history.back();" class="btn btn-back"><?php echo $text['back']; ?></a>
                <button type="submit" class="btn btn-save"><?php echo $text['save']; ?></button>
                <a href="make_announcement.php?id=<?php echo $class_id; ?>" class="btn-action btn-announcement" style="text-decoration: none; background-color: #ffc107; color: black; padding: 10px 15px; border-radius: 4px; font-weight: bold;">
    <?php echo ($has_announcement) ? $text['editann'] : $text['makeann']; ?>
</a>
                <?php if (isset($_GET['id'])): ?>
                    <button type="button" onclick="confirmDelete(<?php echo $_GET['id']; ?>)" class="btn delete-btn" style="border: none; cursor: pointer;  background-color: #dc3545; color: white; border-radius: 4px;">
                        <?php echo $text['delete']; ?>
                    </button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<script>
    function changeLang(lang) { 
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.set('lang', lang);
        window.location.search = urlParams.toString();
    }
function confirmDelete(id) {
    if (confirm("Are you sure you want to delete this class? This will also remove all coach assignments and student enrollments.")) {
        // This sends the ID back to schedule.php to be processed
        window.location.href = "schedule.php?delete_id=" + id;
    }
}
function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
</script>
</body>
</html>