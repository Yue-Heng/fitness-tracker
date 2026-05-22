<?php
session_start();
include '../db_connect.php'; 
require '../lang.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$class_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// 1. Fetch main class details
$query = "SELECT * FROM class WHERE Class_ID = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $class_id);
$stmt->execute();
$class = $stmt->get_result()->fetch_assoc();

if (!$class) {
    die("Class not found.");
}

// 2. Fetch all coaches assigned to this class individually
// Note: Using 'Full_Name' as per your staff table structure
$coach_query = "SELECT s.Staff_ID, s.Full_Name, s.Phone_Number 
                FROM staff s
                JOIN class_coaches cc ON s.Staff_ID = cc.Staff_ID
                WHERE cc.Class_ID = ?";
$stmt_coach = $conn->prepare($coach_query);
$stmt_coach->bind_param("i", $class_id);
$stmt_coach->execute();
$coaches_res = $stmt_coach->get_result();
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo $text['cdetails']; ?></title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="user.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <style>
        .detail-card {
            background: white;
            max-width: 650px;
            margin: 50px auto;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .detail-item {
            margin-bottom: 25px;
            border-bottom: 1px solid #f1f5f9;
            padding-bottom: 20px;
        }
        .detail-label {
            font-weight: bold;
            color: #64748b;
            display: block;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }
        .detail-value {
            font-size: 1.1rem;
            color: #1e293b;
        }
        
        /* Coach List Styles */
        .coach-list { list-style: none; padding: 0; margin: 15px 0 0 0; }
        .coach-item { 
            background: #f8fafc; 
            margin-bottom: 10px; 
            border-radius: 10px; 
            border: 1px solid #e2e8f0;
            overflow: hidden;
        }
        .coach-trigger {
            padding: 15px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            transition: background 0.2s;
        }
        .coach-trigger:hover { background: #f1f5f9; }
        
        .coach-details {
            display: none; 
            padding: 15px;
            background: white;
            border-top: 1px solid #e2e8f0;
            font-size: 0.95rem;
        }
        .coach-details p { margin: 8px 0; color: #475569; }
        .coach-details i { color: #10b981; margin-right: 10px; width: 20px; }

        .back-btn {
            display: inline-block;
            margin-top: 10px;
            padding: 12px 24px;
            background: #10b981;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: transform 0.2s, background 0.2s;
        }
        .back-btn:hover {
            background: #059669;
            transform: translateX(-5px);
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="header">
    <div class="header-left">
        <button class="open-btn" onclick="w3_open()">☰</button>
        <a href="main.php" class="home-link">
        <span class="material-symbols-outlined"><?php echo $text['home']; ?></span>
    </a>
        <h1><?php echo $text['cdetails']; ?></h1>
    </div>
</div>

<div class="content-container">
    <div class="detail-card">
        <h2 style="color: #1e293b; margin-bottom: 30px; border-left: 6px solid #10b981; padding-left: 20px;">
            <?php echo htmlspecialchars($class['Class_Name']); ?>
        </h2>
        
        <div class="detail-item">
            <span class="detail-label"><i class="far fa-calendar-alt"></i> <?php echo $text['d/t']; ?></span>
            <div class="detail-value">
                <strong><?php echo date("l, d F Y", strtotime($class['Date'])); ?></strong><br>
                <span style="color: #64748b;">
                    <?php echo date("h:i A", strtotime($class['start_time'])); ?> - 
                    <?php echo date("h:i A", strtotime($class['end_time'])); ?>
                </span>
            </div>
        </div>

        <div class="detail-item">
            <span class="detail-label"><i class="fas fa-layer-group"></i><?php echo $text['level']; ?></span>
            <div class="detail-value">
                <span class="level-badge"><?php echo $class['Level']; ?></span>
            </div>
        </div>

        <div class="detail-item">
            <span class="detail-label"><i class="fas fa-chalkboard-teacher"></i> <?php echo $text['assigned']; ?></span>
            <ul class="coach-list">
                <?php if($coaches_res->num_rows > 0): ?>
                    <?php while($coach = $coaches_res->fetch_assoc()): ?>
                        <li class="coach-item">
                            <div class="coach-trigger" onclick="toggleCoach(<?php echo $coach['Staff_ID']; ?>)">
                                <span><?php echo htmlspecialchars($coach['Full_Name']); ?></span>
                                <i class="fas fa-chevron-down" style="font-size: 0.8rem; color: #10b981;"></i>
                            </div>
                            <div id="coach-info-<?php echo $coach['Staff_ID']; ?>" class="coach-details">
                                <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($coach['Phone_Number'] ?? 'No phone provided'); ?></p>
                            </div>
                        </li>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="color: #94a3b8; font-style: italic; margin-top: 10px;"><?php echo $text['tobeassign']; ?>...</p>
                <?php endif; ?>
            </ul>
        </div>

        <div class="detail-item">
            <span class="detail-label"><i class="fas fa-info-circle"></i> <?php echo $text['desc']; ?></span>
            <div class="detail-value" style="line-height: 1.7;">
                <?php echo !empty($class['Class_Details']) ? nl2br(htmlspecialchars($class['Class_Details'])) : 'No additional details provided for this session.'; ?>
            </div>
        </div>

        <div class="detail-item" style="border-bottom: none;">
            <span class="detail-label"><?php echo $text['session']; ?></span>
            <div class="detail-value">
                <span style="color: <?php echo ($class['Status'] == 'Active') ? '#10b981' : '#ef4444'; ?>; font-weight: bold;">
                    <i class="fas fa-circle" style="font-size: 0.7rem; vertical-align: middle;"></i> 
                    <?php echo $class['Status']; ?>
                </span>
            </div>
        </div>

        <a href="schedule.php" class="back-btn"><i class="fas fa-arrow-left"></i> <?php echo $text['back']; ?></a>
    </div>
</div>

<script>
function toggleCoach(id) {
    var infoBox = document.getElementById('coach-info-' + id);
    // Optional: Close other coach details when one is opened
    var allDetails = document.querySelectorAll('.coach-details');
    allDetails.forEach(function(el) {
        if(el.id !== 'coach-info-' + id) el.style.display = 'none';
    });

    if (infoBox.style.display === "block") {
        infoBox.style.display = "none";
    } else {
        infoBox.style.display = "block";
    }
}

function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
</script>

</body>
</html>