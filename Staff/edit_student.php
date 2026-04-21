<?php
session_start();
// Security check: only staff/admin allowed
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

include('../db_connect.php');
require '../lang.php';

// 1. Fetch current student data based on ID in URL
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM student WHERE Stud_ID = ?");
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
}

// Redirect if student doesn't exist
if (!$student) {
    die("Error: Student record not found.");
}

// 2. Handle the Admin-specific Update Logic
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST['stud_id'];
    $level = $_POST['level'];
    $m_status = $_POST['m_status'];

    // Update ONLY the administrative fields
    $update_sql = "UPDATE student SET Level = ?, Monthly_Status = ? WHERE Stud_ID = ?";
    
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("sss", $level, $m_status, $id);

    if ($stmt->execute()) {
        // Redirect back to details with a success status
        header("Location: student_details.php?id=$id&status=updated");
        exit();
    } else {
        $error = "Update failed: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Student Level - Admin</title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="header">
        <div class="header-left">
            <button class="open-btn" onclick="w3_open()">☰</button>
            <h1>Admin: Manage Status</h1>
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
            <a href="student_details.php?id=<?php echo $student['Stud_ID']; ?>" class="back-button" title="Back">&#8592;</a>
            
            <h2 style="text-align: center; margin-bottom: 30px;">
                Updating <?php echo htmlspecialchars($student['Name']); ?>
            </h2>

            <?php if(isset($error)): ?>
                <p style="color: red; text-align: center;"><?php echo $error; ?></p>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="stud_id" value="<?php echo $student['Stud_ID']; ?>">
                
                <table class="details-table">
                    <tr>
                        <th>Student ID</th>
                        <td>#<?php echo htmlspecialchars($student['Stud_ID']); ?></td>
                    </tr>
                    <tr>
                        <th>Full Name</th>
                        <td>
                            <input type="text" value="<?php echo htmlspecialchars($student['Name']); ?>" 
                                   readonly style="background-color: #f8f9fa; border: 1px solid #eee; color: #666; cursor: not-allowed;">
                        </td>
                    </tr>

                    <tr style="background-color: #f0f7ff;">
                        <th style="color: #007bff;">Student Level</th>
                        <td>
                            <select name="level" class="admin-select">
                                <option value="Beginner" <?php if($student['Level'] == 'Beginner') echo 'selected'; ?>>Beginner</option>
                                <option value="Advanced" <?php if($student['Level'] == 'Advanced') echo 'selected'; ?>>Advanced</option>
                            </select>
                        </td>
                    </tr>

                    <tr style="background-color: #f0f7ff;">
                        <th style="color: #007bff;">Monthly Payment</th>
                        <td>
                            <select name="m_status" class="admin-select">
                                <option value="Unpaid" <?php if($student['Monthly_Status'] == 'Unpaid') echo 'selected'; ?>>Unpaid</option>
                                <option value="Paid" <?php if($student['Monthly_Status'] == 'Paid') echo 'selected'; ?>>Paid</option>
                            </select>
                        </td>
                    </tr>

                    <tr style="border-top: 2px solid #eee;">
                        <th colspan="2" style="padding-top: 20px; font-size: 0.85em; color: #888; font-style: italic;">
                            Note: Emergency contacts and personal details are managed by parents.
                        </th>
                    </tr>
                    <tr>
                        <th>Parent/Contact</th>
                        <td style="color: #888;"><?php echo htmlspecialchars($student['Emergency_Name'] ?: 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th>Phone</th>
                        <td style="color: #888;"><?php echo htmlspecialchars($student['Emergency_Phone'] ?: 'N/A'); ?></td>
                    </tr>
                </table>

                <div class="action-bar">
                    <a href="student_details.php?id=<?php echo $student['Stud_ID']; ?>" class="btn-cancel">
                        Cancel
                    </a>
                    <button type="submit" class="btn-save">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function changeLang(lang) { 
        window.location.href = 'edit_student.php?id=<?php echo urlencode($stud_id); ?>&lang=' + lang; 
    }
        function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
        function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
    </script>
</body>
</html>