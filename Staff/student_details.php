<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

require '../lang.php';
include('../db_connect.php');

// 1. Get User Data for Sidebar
$session_user = $_SESSION['user'];
$stmt = $conn->prepare("SELECT Staff_ID, Role, Full_name FROM staff WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

$user_role = $user_data['Role'];
$user_id   = $user_data['Staff_ID'];

// 2. Get Student ID from URL
if (!isset($_GET['id'])) {
    header("Location: studentlist.php");
    exit();
}

$stud_id = $_GET['id'];

// 3. Fetch specific student details AND their parent's name
$stmt_stud = $conn->prepare("
    SELECT s.*, p.Full_Name as Parent_Name 
    FROM student s 
    LEFT JOIN parent p ON s.Parent_ID = p.Parent_ID 
    WHERE s.Stud_ID = ?
");
$stmt_stud->bind_param("s", $stud_id);
$stmt_stud->execute();
$result = $stmt_stud->get_result();
$student = $result->fetch_assoc();

// Redirect if student doesn't exist
if (!$student) {
    die("Error: Student not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($student['Name']); ?> - Details</title>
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
            <h1>Student Profile</h1>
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
        
        <h2 style="text-align: center; margin-top: 0;"><?php echo htmlspecialchars($student['Name']); ?></h2>
        
        <table class="details-table">
            <tr>
                <th><?php echo $text['studentid'] ?? 'Student ID'; ?></th>
                <td>#<?php echo htmlspecialchars($student['Stud_ID']); ?></td>
            </tr>
            <tr>
                <th><?php echo $text['age'] ?? 'Age'; ?></th>
                <td><?php echo htmlspecialchars($student['Age']); ?></td>
            </tr>
            <tr>
                <th><?php echo $text['gender'] ?? 'Gender'; ?></th>
                <td><?php echo ($student['Gender'] == 'Male' ? $text['male'] : $text['female']); ?></td>
            </tr>
            <tr>
                <th><?php echo $text['dob'] ?? 'Date of Birth'; ?></th>
                <td><?php echo htmlspecialchars($student['DOB']); ?></td>
            </tr>
            <tr>
                <th><?php echo $text['school'] ?? 'School'; ?></th>
                <td><?php echo htmlspecialchars($student['School']); ?></td>
            </tr>

            <tr>
                    <th><?php echo $text['hstatus'] ?? 'Health Status'; ?></th>
                    <td>
                        <?php 
                        $hstatus = trim($student['HStatus']);
                        // If there's a specific allergy like "Peanut Allergies", show red. If empty/healthy, show green.
                        $is_alert = !empty($hstatus) && strtolower($hstatus) !== 'healthy';
                        ?>
                        <span class="status-pill <?php echo $is_alert ? 'status-canceled' : 'status-ongoing'; ?>">
                            <?php echo empty($hstatus) ? 'Healthy' : htmlspecialchars($hstatus); ?>
                        </span>
                    </td>
                </tr>

                <tr>
                    <th><?php echo $text['level'] ?? 'Level'; ?></th>
                    <td>
                        <?php 
                        $levelClass = (strtolower($student['Level']) == 'advanced') ? 'level-advanced' : 'level-beginner';
                        ?>
                        <span class="status-pill <?php echo $levelClass; ?>">
                            <?php echo htmlspecialchars($student['Level']); ?>
                        </span>
                    </td>
                </tr>

                <tr>
                    <th><?php echo $text['MPayment'] ?? 'Monthly Payment'; ?></th>
                    <td>
                        <?php 
                        $is_paid = (strtolower($student['Monthly_Status']) == 'paid');
                        ?>
                        <span class="status-pill <?php echo $is_paid ? 'status-ongoing' : 'status-canceled'; ?>">
                            <?php echo htmlspecialchars($student['Monthly_Status']); ?>
                        </span>
                    </td>
                </tr>
            <tr style="border-top: 2px solid #eee;">
    <th colspan="2" style="padding-top: 20px; color: #007bff;"><?php echo $text['Ginfo'] ?? 'Guardian Information'; ?></th>
</tr>
<tr>
    <th><?php echo $text['PName'] ?? 'Parent Name'; ?></th>
    <td>
        <?php if (!empty($student['Parent_ID'])): ?>
            <a href="parent_details.php?id=<?php echo urlencode($student['Parent_ID']); ?>" 
               style="color: #007bff; font-weight: bold; text-decoration: none;">
                <?php echo htmlspecialchars($student['Parent_Name'] ?? 'View Parent Profile'); ?> 
                <span style="font-size: 0.8em;">&#10148;</span>
            </a>
        <?php else: ?>
            <span style="color: #999; font-style: italic;"><?php echo $text['!found'] ?? 'No Data Found'; ?></span>
        <?php endif; ?>
    </td>
</tr>

            <tr style="border-top: 2px solid #eee;">
                <th colspan="2" style="padding-top: 20px; color: #007bff;"><?php echo $text['EContact'] ?? 'Emergency Contact Information'; ?></th>
            </tr>
            <tr>
                <th><?php echo $text['Contact'] ?? 'Contact Person'; ?></th>
                <td><?php echo htmlspecialchars($student['Emergency_Name'] ?? 'N/A'); ?></td>
            </tr>
            <tr>
                <th><?php echo $text['Relationship'] ?? 'Relationship'; ?></th>
                <td><?php echo htmlspecialchars($student['Relationship'] ?? 'N/A'); ?></td>
            </tr>
            <tr>
                <th><?php echo $text['phone'] ?? 'Phone Number'; ?></th>
                <td style="font-family: monospace; font-weight: bold;">
                    <?php echo htmlspecialchars($student['Emergency_Phone'] ?? 'N/A'); ?>
                </td>
            </tr>
        </table>

        <div class="action-bar" style="margin-top: 30px; display: flex; justify-content: space-between;">
            <button type="button" class="btn delete-btn" onclick="confirmDelete('<?php echo $student['Stud_ID']; ?>')" style="background-color: #dc3545; color: white; border: none; padding: 10px 15px; border-radius: 4px; cursor: pointer;">
               <?php echo $text['deleteS'] ?? 'Delete Student'; ?>
            </button>
            
            <a href="edit_student.php?id=<?php echo $student['Stud_ID']; ?>" class="btn btn-save" style="text-decoration: none; padding: 10px 15px; border-radius: 4px; display: inline-block;">
                <?php echo $text['edit_info'] ?? 'Edit Info'; ?>
            </a>
        </div>
    </div>
</div>

    <script>
    function changeLang(lang) { 
        window.location.href = 'student_details.php?id=<?php echo urlencode($stud_id); ?>&lang=' + lang; 
    }

    function confirmDelete(id) {
        if (confirm("Are you sure you want to delete this student? All attendance and enrollment records will be removed.")) {
            // Point this to a delete script or back to the list with a delete parameter
            window.location.href = "studentlist.php?delete_id=" + id;
        }
    }

    function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
    function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
    </script>
</body>
</html>