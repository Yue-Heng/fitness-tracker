<?php
session_start();
include '../db_connect.php'; 

if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

$session_user = $_SESSION['user'];

// Fetch user details
$stmt = $conn->prepare("SELECT Staff_ID, Role, Full_name FROM staff WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

$user_role = $user_data['Role'];
$user_id   = $user_data['Staff_ID'];
$full_name = $user_data['Full_name'];

// --- DASHBOARD DATA QUERIES ---
$staff_count = $conn->query("SELECT COUNT(*) as total FROM staff WHERE Role = 'Coach'")->fetch_assoc()['total'];
$student_count = $conn->query("SELECT COUNT(*) as total FROM student")->fetch_assoc()['total'];

// New query for unpaid count
$unpaid_count = $conn->query("SELECT COUNT(*) as total FROM student WHERE Monthly_Status = 'Unpaid'")->fetch_assoc()['total'];

// Upcoming Classes Query
$upcoming_classes_query = "
    SELECT c.Class_ID, c.Class_Name, c.Date, c.start_time, c.Level, 
           GROUP_CONCAT(s.Full_name SEPARATOR ', ') as Coach_Names
    FROM class c
    LEFT JOIN class_coaches cc ON c.Class_ID = cc.Class_ID
    LEFT JOIN staff s ON cc.Staff_ID = s.Staff_ID
    WHERE c.Date >= CURDATE() AND c.Status != 'Canceled'
    GROUP BY c.Class_ID
    ORDER BY c.Date ASC, c.start_time ASC 
    LIMIT 3";
$upcoming_classes_res = $conn->query($upcoming_classes_query);

// --- NEW: Unpaid Students Query ---
$unpaid_students_query = "
    SELECT s.Stud_ID, s.Name, p.Full_Name as Parent_Name, p.Phone_Number
    FROM student s
    LEFT JOIN parent p ON s.Parent_ID = p.Parent_ID
    WHERE s.Monthly_Status = 'Unpaid'
    ORDER BY s.Name ASC 
    LIMIT 5";
$unpaid_res = $conn->query($unpaid_students_query);

require '../lang.php';
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <title><?php echo $text['home']; ?></title>
    <style>
        .level-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 0.7em;
            color: white;
            text-transform: uppercase;
            margin-left: 10px;
            vertical-align: middle;
        }
        /* Custom red card for unpaid alerts */
        .stat-card.red { background-color: #dc3545; color: white; }
        .unpaid-item:hover { background-color: #fff5f5 !important; }
        /* Standardize the row container */
.class-item, .unpaid-item {
    display: flex;
    justify-content: space-between; 
    align-items: center;
    padding: 15px 25px; /* Increased horizontal padding for breathing room */
}

/* Left Section: Name and Badge */
.item-left {
    display: flex;
    align-items: center;
    gap: 15px;
    flex: 1; /* Takes up proportional space */
    min-width: 250px;
}

/* Middle Section: Coach or Parent Name */
.item-middle {
    flex: 1;
    text-align: left;
    color: #666;
    font-size: 0.9em;
}

/* Right Section: Time or Phone Number */
.item-right {
    flex: 0 0 200px; /* Fixed width so all times/phones line up vertically */
    text-align: right;
    font-weight: 500;
    border-left: 1px solid #eee;
    padding-left: 20px;
}
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="header">
     <div class="header-left">
        <button class="open-btn" onclick="w3_open()">☰</button>
        <h1><?php echo $text['home']; ?></h1> 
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

<div class="dashboard-container">
    <div class="welcome-banner">
        <h2><?php echo $text['welcome']; ?>, <?php echo htmlspecialchars($full_name); ?></h2>
    </div>
    
    <div class="stats-grid">
        <a href="staff.php" style="text-decoration: none; color: inherit;">
            <div class="stat-card blue">
                <h3><?php echo $staff_count; ?></h3>
                <p>Total Staff</p>
            </div>
        </a>
        <a href="studentlist.php" style="text-decoration: none; color: inherit;">
            <div class="stat-card green">
                <h3><?php echo $student_count; ?></h3>
                <p>Active Students</p>
            </div>
        </a>
    </div>

    <div class="upcoming-section">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h3>Upcoming Classes</h3>
            <a href="schedule.php" style="font-size: 0.85em; color: #dc3545; text-decoration: none; font-weight: bold;">View All &rarr;</a>
        </div>
        <div class="class-list">
            <?php if ($upcoming_classes_res && $upcoming_classes_res->num_rows > 0): ?>
                <?php while($row = $upcoming_classes_res->fetch_assoc()): 
                    $levelColor = ($row['Level'] == 'Advanced') ? '#dc3545' : '#28a745';
                ?>
                    <a href="class_details.php?id=<?php echo $row['Class_ID']; ?>" class="class-item-link" style="text-decoration: none;">
                        <div class="class-item" style="border-left: 5px solid <?php echo $levelColor; ?>;">
                                <div class="item-left">
                                    <span class="class-name" style="font-weight: bold; font-size: 1.1em; color: #333;">
                                        <?php echo htmlspecialchars($row['Class_Name']); ?>
                                    </span>
                                    <span class="level-badge" style="background-color: <?php echo $levelColor; ?>;">
                                        <?php echo $row['Level']; ?>
                                    </span>
                                </div>

                                <div class="item-middle">
                                    <strong>Coach:</strong> <?php echo $row['Coach_Names'] ? htmlspecialchars($row['Coach_Names']) : 'Pending'; ?>
                                </div>

                                <div class="item-right" style="color: #444;">
                                    <?php echo date('d M Y, h:i A', strtotime($row['Date'] . ' ' . $row['start_time'])); ?>
                                </div>
                            </div>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="no-data">No upcoming classes scheduled.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="upcoming-section" style="margin-top: 30px;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h3>Unpaid Monthly Fees</h3>
            <a href="check_payment.php" style="font-size: 0.85em; color: #dc3545; text-decoration: none; font-weight: bold;">View All &rarr;</a>
        </div>
        <div class="class-list">
            <?php if ($unpaid_res && $unpaid_res->num_rows > 0): ?>
                <?php while($row = $unpaid_res->fetch_assoc()): ?>
                    <a href="student_details.php?id=<?php echo $row['Stud_ID']; ?>" style="text-decoration: none;">
                        <div class="class-item unpaid-item" style="border-left: 5px solid #dc3545;">
                            <div class="item-left">
                                <span style="font-weight: bold; color: #333; font-size: 1.1em;">
                                    <?php echo htmlspecialchars($row['Name']); ?>
                                </span>
                            </div>

                            <div class="item-middle">
                                Parent: <?php echo htmlspecialchars($row['Parent_Name'] ?? 'N/A'); ?>
                            </div>

                            <div class="item-right" style="color: #dc3545; font-weight: bold;">
                                📞 <?php echo htmlspecialchars($row['Phone_Number'] ?? 'No Contact'); ?>
                            </div>
                        </div>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="color: #28a745; font-weight: bold;">✅ All payments are up to date!</p>
            <?php endif; ?>
        </div>
    </div>

</div>

<script>
function changeLang(lang) { window.location.href = 'main.php?lang=' + lang; }
function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
</script>

</body>
</html>