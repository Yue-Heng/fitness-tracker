<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

require '../lang.php'; 
include('../db_connect.php'); 

// Get current user data
$session_user = $_SESSION['user'];
$stmt_user = $conn->prepare("SELECT Staff_ID, Role, Full_name FROM staff WHERE Username = ?");
$stmt_user->bind_param("s", $session_user);
$stmt_user->execute();
$user_data = $stmt_user->get_result()->fetch_assoc();

// Handle Form Submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $class_name = $_POST['class_name'];
    $class_details = $_POST['class_details'];
    $level = $_POST['level']; // New: Beginner or Advanced
    $capacity = intval($_POST['capacity']); // New: Class Limit
    $date = $_POST['date'];
    $start_time = $_POST['start_time']; 
    $end_time = $_POST['end_time']; 
    $status = $_POST['status'];
    
    $selected_coaches = isset($_POST['instructor_ids']) ? $_POST['instructor_ids'] : [];

    if (empty($selected_coaches)) {
        echo "<script>alert('Please select at least one coach.'); window.history.back();</script>";
        exit();
    }

    try {
        // Step 1: Insert into the 'class' table including Level and Capacity
        $sql = "INSERT INTO class (class_name, class_details, Level, Capacity, Date, start_time, end_time, Status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssissss", $class_name, $class_details, $level, $capacity, $date, $start_time, $end_time, $status);

        if ($stmt->execute()) {
            $new_class_id = $conn->insert_id; 

            // Step 2: Insert multiple coaches into bridge table
            $bridge_sql = "INSERT INTO class_coaches (Class_ID, Staff_ID) VALUES (?, ?)";
            $bridge_stmt = $conn->prepare($bridge_sql);

            foreach ($selected_coaches as $coach_id) {
                $bridge_stmt->bind_param("ii", $new_class_id, $coach_id);
                $bridge_stmt->execute();
            }

            echo "<script>alert('Class created successfully!'); window.location.href='schedule.php';</script>";
            exit();
        }
    } catch (mysqli_sql_exception $e) {
        echo "<script>alert('Error: " . addslashes($e->getMessage()) . "'); window.history.back();</script>";
        exit();
    }
}

// Fetch ONLY Coaches
$coaches_res = $conn->query("SELECT Staff_ID, Full_name FROM staff WHERE Role = 'Coach' ORDER BY Full_name ASC");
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

<?php include 'sidebar.php'; ?>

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
    <div class="card" style="position: relative; padding-top: 20px;"> 
        <a href="schedule.php?lang=<?php echo $lang; ?>" class="back-button" 
           style="position: absolute; top: 20px; left: 20px; text-decoration: none; font-size: 24px; color: #333;">&#8592;</a>
        
        <h2 style="text-align: center; margin-top: 0;"><?php echo $text['add_class'] ?? 'Create New Entry'; ?></h2>
        
        <form action="add_class.php" method="POST">
            <table class="details-table">
                <tr>
                    <th><?php echo $text['cname']; ?></th>
                    <td><input type="text" name="class_name" placeholder="e.g. Wushu Training" required></td>
                </tr>
                
                <tr>
                    <th><?php echo $text['level'] ?? 'Class Level'; ?></th>
                    <td>
                        <select name="level" required style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid #ccc;">
                            <option value="Beginner">Beginner</option>
                            <option value="Advanced">Advanced</option>
                        </select>
                    </td>
                </tr>

                <tr>
                    <th><?php echo $text['capacity'] ?? 'Student Limit'; ?></th>
                    <td><input type="number" name="capacity" value="20" min="1" required style="width: 100%; padding: 8px; border-radius: 4px; border: 1px solid #ccc;"></td>
                </tr>

                <tr>
                    <th><?php echo $text['instructor']; ?></th>
                    <td>
                        <div class="coach-grid"> 
                            <?php if ($coaches_res && $coaches_res->num_rows > 0): ?>
                                <?php while($coach = $coaches_res->fetch_assoc()): ?>
                                    <label class="coach-item">
                                        <input type="checkbox" name="instructor_ids[]" value="<?php echo $coach['Staff_ID']; ?>">
                                        <?php echo htmlspecialchars($coach['Full_name']); ?>
                                    </label>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p style="color: red; font-size: 0.9em;">No coaches found.</p>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                
                <tr>
                    <th><?php echo $text['time'] ?? 'Time Slot'; ?></th>
                    <td>
                        <div style="display: flex; gap: 5px; align-items: center;">
                            <input type="time" name="start_time" value="20:00" required>
                            <span>to</span>
                            <input type="time" name="end_time" value="22:00" required>
                        </div>
                    </td>
                </tr>

                <tr>
                    <th><?php echo $text['date']; ?></th>
                    <td><input type="date" name="date" value="<?php echo date('Y-m-d'); ?>" required></td>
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
                <tr>
                    <th><?php echo $text['c_details_label'] ?? 'Details'; ?></th>
                    <td><textarea name="class_details" rows="3" style="width:100%; border-radius:4px; border:1px solid #ccc;"></textarea></td>
                </tr>
            </table>

            <div class="action-bar" style="margin-top: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
                <a href="schedule.php" class="btn btn-back" style="background-color: #666; color: white; text-decoration: none; padding: 10px 20px; border-radius: 4px;">
                    <?php echo $text['back']; ?>
                </a>
                
                <button type="submit" class="btn add-btn" style="border: none; cursor: pointer; padding: 10px 20px; background-color: #28a745; color: white; border-radius: 4px;">
                    <?php echo $text['add_class'] ?? 'Create Class'; ?>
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