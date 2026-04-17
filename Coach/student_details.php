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

// 3. Fetch specific student details using Prepared Statement (Security Best Practice)
$stmt_stud = $conn->prepare("SELECT * FROM student WHERE Stud_ID = ?");
$stmt_stud->bind_param("s", $stud_id);
$stmt_stud->execute();
$result = $stmt_stud->get_result();
$student = $result->fetch_assoc();

// Redirect if student doesn't exist
if (!$student) {
    echo "Student not found.";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($student['Name']); ?> - Details</title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <style>
        .details-container {
            width: 80%;
            margin: 30px auto;
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .details-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 15px;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }
        .label { font-weight: bold; color: #555; }
        .value { color: #333; }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            text-decoration: none;
            color: #007bff;
        }
        .none-text {
            color: #999;
            font-style: italic;
        }
    </style>
</head>

<body>
    <?php include 'sidebar.php'; ?>

    <div class="header">
        <div class="header-left">
            <button class="open-btn" onclick="w3_open()">☰</button>
            <h1>Student Profile</h1>
        </div>
        <div class="header-right">
            <a href="../logout.php"><?php echo $text['logout']; ?></a>
        </div>
    </div>

    <div class="details-container">
        <a href="studentlist.php" class="back-link">← Back to List</a>
        
        <h2><?php echo htmlspecialchars($student['Name']); ?></h2>
        
        <div class="details-grid">
            <div class="label"><?php echo $text['studentid']; ?>:</div>
            <div class="value">#<?php echo htmlspecialchars($student['Stud_ID']); ?></div>

            <div class="label"><?php echo $text['age']; ?>:</div>
            <div class="value"><?php echo htmlspecialchars($student['Age']); ?></div>

            <div class="label"><?php echo $text['gender']; ?>:</div>
            <div class="value"><?php echo htmlspecialchars($student['Gender']); ?></div>

            <div class="label"><?php echo $text['dob']; ?>:</div>
            <div class="value"><?php echo htmlspecialchars($student['DOB']); ?></div>

            <div class="label"><?php echo $text['school']; ?>:</div>
            <div class="value"><?php echo htmlspecialchars($student['School']); ?></div>

            <div class="label"><?php echo $text['hstatus']; ?>:</div>
            <div class="value">
                <?php if (!empty($student['HStatus'])): ?>
                    <span class="status-pill <?php echo (strtolower($student['HStatus']) == 'active') ? 'status-ongoing' : 'status-canceled'; ?>">
                        <?php echo htmlspecialchars($student['HStatus']); ?>
                    </span>
                <?php else: ?>
                    <span class="none-text"><?php echo $text['healthy']; ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
    function changeLang(lang) { 
        window.location.href = 'student_details.php?id=<?php echo urlencode($stud_id); ?>&lang=' + lang; 
    }
    </script>
</body>
</html>