<?php
session_start();
// Redirect if not logged in
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

require '../lang.php'; // Multilingual support
include('../db_connect.php'); // Database connection

// Handle the Form Submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $staff_id = $_POST['staff_id'];
    $class_name = $_POST['class_name'];
    $class_details = $_POST['class_details'];
    $date = $_POST['date'];
    $status = $_POST['status'];

    // Using lowercase column names to match your previous fixes
    $sql = "INSERT INTO class (Staff_ID, class_name, class_details, Date, Status) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issss", $staff_id, $class_name, $class_details, $date, $status);

    if ($stmt->execute()) {
        echo "<script>
                alert('" . ($text['success'] ?? 'Success!') . "'); 
                window.location.href='schedule.php';
              </script>";
        exit();
    } else {
        echo "Error: " . $conn->error;
    }
}

// Fetch staff list for the instructor dropdown
$staff_list = mysqli_query($conn, "SELECT Staff_ID, Full_name FROM staff ORDER BY Full_name ASC");

// Get current user data for the sidebar
$session_user = $_SESSION['user'];
$stmt_user = $conn->prepare("SELECT Staff_ID, Role FROM staff WHERE Username = ?");
$stmt_user->bind_param("s", $session_user);
$stmt_user->execute();
$user_data = $stmt_user->get_result()->fetch_assoc();
$user_role = $user_data['Role'];
$user_id   = $user_data['Staff_ID'];
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo $text['add_class'] ?? 'Add New Class'; ?></title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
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
</div>

<div class="header">
    <div class="header-left">
        <button class="open-btn" onclick="w3_open()">☰</button>
        <h1><?php echo $text['add_class'] ?? 'Add New Class'; ?></h1>
    </div>
    <div class="header-right">
        <a href="../logout.php"><?php echo $text['logout']; ?></a>
    </div>
</div>

<div class="details-container">
    <div class="card">
        <h2><?php echo $text['add_class'] ?? 'Create New Entry'; ?></h2>
        
        <form action="add_class.php" method="POST">
            <table class="details-table">
                <tr>
                    <th><?php echo $text['cname']; ?></th>
                    <td>
                        <input type="text" name="class_name" placeholder="e.g. Yoga Session" required>
                    </td>
                </tr>
                <tr>
                    <th><?php echo $text['instructor'] ?? 'Instructor'; ?></th>
                    <td>
                        <select name="staff_id" required>
                            <option value=""><?php echo "-- " . ($text['view'] ?? 'Select') . " --"; ?></option>
                            <?php while($row = mysqli_fetch_assoc($staff_list)): ?>
                                <option value="<?php echo $row['Staff_ID']; ?>">
                                    <?php echo htmlspecialchars($row['Full_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><?php echo $text['c_details_label'] ?? 'Details'; ?></th>
                    <td>
                        <textarea name="class_details" rows="4" style="width:100%; border-radius:4px; padding:8px; border:1px solid #ccc;"></textarea>
                    </td>
                </tr>
                <tr>
                    <th><?php echo $text['date']; ?></th>
                    <td>
                        <input type="date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
                    </td>
                </tr>
                <tr>
                    <th><?php echo $text['status']; ?></th>
                    <td>
                        <select name="status">
                            <option value="Ongoing"><?php echo $text['ongoing']; ?></option>
                            <option value="Completed"><?php echo $text['completed']; ?></option>
                            <option value="Canceled"><?php echo $text['canceled']; ?></option>
                        </select>
                    </td>
                </tr>
            </table>

            <div class="action-bar" style="margin-top: 20px; display: flex; gap: 10px;">
                <a href="schedule.php" class="btn btn-back" style="background-color: #666; color: white; text-decoration: none; padding: 10px 20px; border-radius: 4px;">
                    <?php echo $text['back']; ?>
                </a>
                <button type="submit" class="btn add-btn" style="border: none; cursor: pointer; padding: 10px 20px;">
                    <?php echo $text['submit'] ?? 'Create Class'; ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
</script>

</body>
</html>