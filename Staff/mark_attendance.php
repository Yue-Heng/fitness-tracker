<?php
session_start();
include '../db_connect.php';
require '../lang.php';

// Security: Only allow Staff/Coaches
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../index.php");
    exit();
}

$class_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch Class Name for the title
$class_stmt = $conn->prepare("SELECT Class_Name FROM class WHERE Class_ID = ?");
$class_stmt->bind_param("i", $class_id);
$class_stmt->execute();
$class_name = $class_stmt->get_result()->fetch_assoc()['Class_Name'] ?? "Unknown Class";

// Handle Form Submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $date = date('Y-m-d');
    foreach ($_POST['attendance'] as $student_id => $status) {
        $stmt = $conn->prepare("INSERT INTO attendance (Student_ID, Class_ID, Date, Status) VALUES (?, ?, ?, ?) 
                                ON DUPLICATE KEY UPDATE Status = ?");
        $stmt->bind_param("iisss", $student_id, $class_id, $date, $status, $status);
        $stmt->execute();
    }
    echo "<script>alert('Attendance updated successfully!'); window.location.href='main.php';</script>";
}

// Fetch students for this class (Assuming a 'class_enrollment' table exists)
$query = "SELECT s.Student_ID, s.Full_Name FROM students s 
          JOIN class_enrollment ce ON s.Student_ID = ce.Student_ID 
          WHERE ce.Class_ID = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $class_id);
$stmt->execute();
$students = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="../main.css">
    <title>Mark Attendance - <?php echo $class_name; ?></title>
</head>
<body>
    <div class="container">
        <h2>Attendance for <?php echo $class_name; ?> (<?php echo date('Y-m-d'); ?>)</h2>
        <form method="POST">
            <table>
                <tr>
                    <th>Student Name</th>
                    <th>Status</th>
                </tr>
                <?php while($row = $students->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['Full_Name']; ?></td>
                    <td>
                        <input type="radio" name="attendance[<?php echo $row['Student_ID']; ?>]" value="Present" required> Present
                        <input type="radio" name="attendance[<?php echo $row['Student_ID']; ?>]" value="Absent"> Absent
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
            <button type="submit" class="btn-action btn-attendance">Save Attendance</button>
            <a href="main.php" class="back-link">Back</a>
        </form>
    </div>
</body>
</html>