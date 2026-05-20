<?php
session_start();
include '../db_connect.php';
require '../lang.php';

// 1. Security Check
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

$session_user = $_SESSION['user'];
$stmt = $conn->prepare("SELECT Staff_ID, Role, Full_name FROM staff WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

$user_role = $user_data['Role'];
$user_id   = $user_data['Staff_ID']; 

$class_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// --- 2. Handle Actions (Post, Update, Delete) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $c_id = $_POST['class_id'];
    $new_status = $_POST['status'];
    
    $conn->begin_transaction();

    try {
        // Always update the Class Status first
        $upd_class = $conn->prepare("UPDATE class SET Status = ? WHERE Class_ID = ?");
        $upd_class->bind_param("si", $new_status, $c_id);
        $upd_class->execute();

        if (isset($_POST['delete_announcement'])) {
            // DELETE ACTION
            $del_ann = $conn->prepare("DELETE FROM announcement WHERE Class_ID = ?");
            $del_ann->bind_param("i", $c_id);
            $del_ann->execute();
            $msg = "Announcement Deleted";
        } else {
            // POST or UPDATE ACTION
            $title = $_POST['title'];
            $message = $_POST['message'];
            $date = date('Y-m-d H:i:s');

            // Check if announcement already exists to decide INSERT vs UPDATE
            $check = $conn->prepare("SELECT Annonce_ID FROM announcement WHERE Class_ID = ?");
            $check->bind_param("i", $c_id);
            $check->execute();
            $exists = $check->get_result()->fetch_assoc();

            if ($exists) {
                $stmt = $conn->prepare("UPDATE announcement SET Title = ?, Content = ?, Staff_ID = ?, Date = ? WHERE Class_ID = ?");
                $stmt->bind_param("ssssi", $title, $message, $user_id, $date, $c_id);
            } else {
                $stmt = $conn->prepare("INSERT INTO announcement (Class_ID, Title, Content, Staff_ID, Date) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("issss", $c_id, $title, $message, $user_id, $date);
            }
            $stmt->execute();
            $msg = "Announcement Saved";
        }

        $conn->commit();
        header("Location: schedule.php?msg=" . urlencode($msg));
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error: " . $e->getMessage();
    }
}

// --- 3. Fetch Data for Display ---

// Fetch Class Details
$stmt = $conn->prepare("SELECT * FROM class WHERE Class_ID = ?");
$stmt->bind_param("i", $class_id);
$stmt->execute();
$class = $stmt->get_result()->fetch_assoc();

if (!$class) die("Error: Class not found.");

// Fetch Existing Announcement (if any)
$stmt = $conn->prepare("SELECT * FROM announcement WHERE Class_ID = ?");
$stmt->bind_param("i", $class_id);
$stmt->execute();
$existing_ann = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <title><?php echo $text['makeann']; ?></title>
    <style>
        .btn-delete { background-color: #ff4d4d; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; }
        .btn-delete:hover { background-color: #cc0000; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="header">
        <div class="header-left">
            <button class="open-btn" onclick="w3_open()">☰</button>
            <a href="main.php" class="home-link">
        <span class="material-symbols-outlined"><?php echo $row['home']; ?></span>
    </a>
            <h1><?php echo $text['makeann']; ?></h1>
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
        <div class="card" style="position: relative; padding-top: 20px;"> 
            <a href="schedule.php?lang=<?php echo $lang; ?>" class="back-button" style="position: absolute; top: 20px; left: 20px; text-decoration: none; font-size: 24px; color: #333;">&#8592;</a>
            
            <h2 style="text-align: center; margin-top: 0;">
                <?php echo $existing_ann ? "Manage Announcement" : $text['postann']; ?>
            </h2>
            
            <?php if(isset($error)) echo "<p style='color:red; text-align:center;'>$error</p>"; ?>

            <form action="" method="POST">
                <input type="hidden" name="class_id" value="<?php echo $class['Class_ID']; ?>">

                <table class="details-table">
                    <tr>
                        <th><?php echo $text['cname']; ?></th>
                        <td><?php echo htmlspecialchars($class['Class_Name']); ?></td>
                    </tr>
                    <tr>
                        <th><?php echo $text['status']; ?></th>
                        <td>
                            <select name="status">
                                <option value="Ongoing" <?php if($class['Status']=='Ongoing') echo 'selected'; ?>><?php echo $row['ongoing']; ?></option>
                                <option value="Completed" <?php if($class['Status']=='Completed') echo 'selected'; ?>><?php echo $row['completed']; ?></option>
                                <option value="Canceled" <?php if($class['Status']=='Canceled') echo 'selected'; ?>><?php echo $row['canceled']; ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th><?php echo $text['anntitle']; ?></th>
                        <td>
                            <input type="text" name="title" required value="<?php echo $existing_ann ? htmlspecialchars($existing_ann['Title']) : ''; ?>">
                        </td>
                    </tr>
                    <tr>
                        <th><?php echo $text['anncont']; ?></th>
                        <td>
                            <textarea name="message" rows="5" required><?php echo $existing_ann ? htmlspecialchars($existing_ann['Content']) : ''; ?></textarea>
                        </td>
                    </tr>
                </table>

                <div class="action-bar" style="display: flex; justify-content: space-between; align-items: center; margin-top: 20px;">
                    <div>
                        <a href="schedule.php" class="btn btn-back"><?php echo $text['back']; ?></a>
                    </div>
                    
                    <div>
                        <?php if ($existing_ann): ?>
                            <button type="submit" name="delete_announcement" class="btn-delete" onclick="return confirm('Delete this announcement?')"><?php echo $row['delete']; ?></button>
                        <?php endif; ?>
                        
                        <button type="submit" class="btn btn-save">
                            <?php echo $existing_ann ? "Update Announcement" : $text['postann']; ?>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

<script>
    function changeLang(lang) { window.location.href = '?id=<?php echo $class_id; ?>&lang=' + lang; }
</script>
</body>
</html>