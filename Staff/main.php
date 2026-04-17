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
$staff_count = $conn->query("SELECT COUNT(*) as total FROM staff")->fetch_assoc()['total'];
$student_count = $conn->query("SELECT COUNT(*) as total FROM student")->fetch_assoc()['total'];

// Updated query to include Level and Coach names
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

require '../lang.php';
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <title><?php echo $text['home']; ?></title>
    <style>
        /* Small styling for the level badge on dashboard */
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
    <h3>Upcoming Classes</h3>
    <div class="class-list">
    <?php if ($upcoming_classes_res && $upcoming_classes_res->num_rows > 0): ?>
        <?php while($row = $upcoming_classes_res->fetch_assoc()): 
            $levelColor = ($row['Level'] == 'Advanced') ? '#dc3545' : '#28a745';
        ?>
            <a href="class_details.php?id=<?php echo $row['Class_ID']; ?>" class="class-item-link" style="text-decoration: none;">
                <div class="class-item" style="border-left: 5px solid <?php echo $levelColor; ?>; margin-bottom: 12px; padding: 15px; background: #fff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.08); display: flex; justify-content: space-between; align-items: center;">
                    
                    <div class="class-info" style="display: flex; align-items: center; gap: 15px; flex-grow: 1;">
                        <span class="class-name" style="font-weight: bold; font-size: 1.1em; color: #333; min-width: 150px;">
                            <?php echo htmlspecialchars($row['Class_Name']); ?>
                        </span>
                        
                        <span class="level-badge" style="background-color: <?php echo $levelColor; ?>; color: white; padding: 2px 10px; border-radius: 12px; font-size: 0.75em; text-transform: uppercase; font-weight: bold;">
                            <?php echo $row['Level']; ?>
                        </span>

                        <span style="font-size: 0.85em; color: #666; margin-left: 10px;">
                            <strong>Coach:</strong> <?php echo $row['Coach_Names'] ? htmlspecialchars($row['Coach_Names']) : 'Pending'; ?>
                        </span>
                    </div>

                    <div class="class-time" style="color: #444; font-size: 0.9em; font-weight: 500; white-space: nowrap; margin-left: 20px;">
                        <?php 
                            $timestamp = strtotime($row['Date'] . ' ' . $row['start_time']);
                            // Removed the <br> tag and added a comma for spacing
                            echo date('d M Y, h:i A', $timestamp); 
                        ?>
                    </div>
                    
                </div>
            </a>
        <?php endwhile; ?>
    <?php else: ?>
        <p class="no-data">No upcoming classes scheduled.</p>
    <?php endif; ?>
</div>
</div>
</div>

<script>
function changeLang(lang) { window.location.href = 'main.php?lang=' + lang; }
</script>

</body>
</html>