<?php
session_start();
include '../db_connect.php'; 
require '../lang.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$parent_id = $_SESSION['user_id'];
$user_id = $parent_id;
$message = "";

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
$coach_query = "SELECT s.Staff_ID, s.Full_Name, s.Phone_Number 
                FROM staff s
                JOIN class_coaches cc ON s.Staff_ID = cc.Staff_ID
                WHERE cc.Class_ID = ?";
$stmt_coach = $conn->prepare($coach_query);
$stmt_coach->bind_param("i", $class_id);
$stmt_coach->execute();
$coaches_res = $stmt_coach->get_result();

// 3. Dynamic Date Formatting Setup Based on Language
// Map your application language settings to standard ICU locales
$localeMap = [
    'en' => 'en_US',
    'ms' => 'ms_MY',
    'cn' => 'zh_CN'
];
$currentLocale = isset($localeMap[$lang]) ? $localeMap[$lang] : 'en_US';

// Create the localized formatter
// IntlDateFormatter::FULL gives the day of the week, day, month, and year
$dateFormatter = new IntlDateFormatter(
    $currentLocale,
    IntlDateFormatter::FULL,
    IntlDateFormatter::NONE
);

// Format the timestamp retrieved from the DB
$classTimestamp = strtotime($class['Date']);
$localizedDate = $dateFormatter->format($classTimestamp);
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
        /* ── Mobile ── */
@media (max-width: 768px) {
    .content-container {
        padding: 0 12px;
    }

    .detail-card {
        margin: 12px auto;
        padding: 20px 16px;
        border-radius: 12px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.07);
    }

    /* Class name heading */
    .detail-card h2 {
        font-size: 1.2rem;
        margin-bottom: 20px;
        padding-left: 14px;
        border-left-width: 4px;
    }

    .detail-label {
        font-size: 0.75rem;
        margin-bottom: 6px;
    }

    .detail-value {
        font-size: 1rem;
    }

    .detail-item {
        margin-bottom: 18px;
        padding-bottom: 16px;
    }

    /* Coach items easier to tap */
    .coach-trigger {
        padding: 12px;
        font-size: 0.95rem;
    }

    /* Children list items */
    .detail-item ul li {
        padding: 10px 12px;
        font-size: 0.9rem;
    }

    /* Back button full width */
    .back-btn {
        display: block;
        text-align: center;
        margin-top: 16px;
        padding: 14px;
    }
    .back-btn:hover {
        transform: none;
    }
}
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="header">
    <div class="header-left">
        <button class="open-btn" onclick="w3_open()">☰</button>
        <a href="main.php" class="home-link">
            <span class="material-symbols-outlined">home</span>
        </a>
        <h1><?php echo $text['cdetails']; ?></h1>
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

<div class="content-container">
    <div class="detail-card">
        <h2 style="color: #1e293b; margin-bottom: 30px; border-left: 6px solid #10b981; padding-left: 20px;">
            <?php echo htmlspecialchars($class['Class_Name']); ?>
        </h2>
        
        <div class="detail-item">
            <span class="detail-label"><i class="far fa-calendar-alt"></i> <?php echo $text['d/t']; ?></span>
            <div class="detail-value">
                <strong><?php echo htmlspecialchars($localizedDate); ?></strong><br>
                <span style="color: #64748b;">
                    <?php echo date("h:i A", strtotime($class['start_time'])); ?> - 
                    <?php echo date("h:i A", strtotime($class['end_time'])); ?>
                </span>
            </div>
        </div>

        <div class="detail-item">
            <span class="detail-label"><i class="fas fa-layer-group"></i><?php echo $text['level']; ?></span>
            <div class="detail-value">
                <span class="level-badge <?php echo strtolower($class['Level'] ?? ''); ?>">
                    <?php 
                        $current_level = strtolower($class['Level'] ?? '');
                        echo htmlspecialchars($current_level == 'advanced' ? $text['advanced'] : $text['beginner']);  
                    ?>
                </span>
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
                <?php echo !empty($class['Class_Details']) ? nl2br(htmlspecialchars($class['Class_Details'])) : $text['nodet']; ?>
            </div>
        </div>

        <div class="detail-item" style="border-bottom: none;">
    <span class="detail-label"><?php echo $text['session'] ?? 'Status'; ?></span>
    <div class="detail-value">
        <?php 
        // 1. Fix the undefined variable warning by reading from the $class array
        $current_status = isset($class['Status']) ? strtolower($class['Status']) : 'active';
        
        // 2. Map dynamic colors based on what the class status actually is
        if ($current_status === 'active' || $current_status === 'ongoing') {
            $statusColor = '#10b981'; // Green
        } elseif ($current_status === 'completed') {
            $statusColor = '#64748b'; // Muted Slate/Gray
        } else {
            $statusColor = '#ef4444'; // Red for Canceled/Cancelled
        }
        ?>
        
        <span style="color: <?php echo $statusColor; ?>; font-weight: bold;">
            <i class="fas fa-circle" style="font-size: 0.7rem; vertical-align: middle;"></i> 
            <?php 
            if ($current_status === 'completed') {
                echo htmlspecialchars($text['completed'] ?? 'Completed');
            } elseif ($current_status === 'active' || $current_status === 'ongoing') {
                echo htmlspecialchars($text['ongoing'] ?? 'Ongoing');
            } else {
                echo htmlspecialchars($text['cancelled'] ?? ($text['canceled'] ?? 'Canceled'));
            }
            ?>
        </span>
    </div>
</div>
<div class="detail-item">
    <span class="detail-label"><i class="fas fa-child"></i> <?php echo $text['mychildren'] ?? 'My Children Attending'; ?></span>
    <?php
    $user_id = $_SESSION['user_id'];
    $child_query = "SELECT s.Name 
                    FROM student s
                    JOIN class_enrollment ce ON s.Stud_ID = ce.Stud_ID
                    WHERE ce.Class_ID = ? AND s.Parent_ID = ?";
    $stmt_child = $conn->prepare($child_query);
    $stmt_child->bind_param("ii", $class_id, $user_id);
    $stmt_child->execute();
    $children_res = $stmt_child->get_result();
    ?>

    <?php if ($children_res->num_rows > 0): ?>
        <ul style="list-style: none; padding: 0; margin-top: 12px;">
            <?php while ($child = $children_res->fetch_assoc()): ?>
                <li style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; 
                            padding: 12px 16px; margin-bottom: 8px; color: #166534; font-weight: 600;
                            display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-user-check" style="color: #10b981;"></i>
                    <?php echo htmlspecialchars($child['Name']); ?>
                </li>
            <?php endwhile; ?>
        </ul>
    <?php else: ?>
        <p style="color: #94a3b8; font-style: italic; margin-top: 10px;">
            <?php echo $text['nochildenrolled'] ?? 'None of your children are enrolled in this class.'; ?>
        </p>
    <?php endif; ?>
</div>

        <a href="schedule.php" class="back-btn"><i class="fas fa-arrow-left"></i> <?php echo $text['back']; ?></a>
    </div>
</div>

<script>
function toggleCoach(id) {
    var infoBox = document.getElementById('coach-info-' + id);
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

function changeLang(lang) { 
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set('lang', lang);
    const url = new URL(window.location.href); url.searchParams.set('lang', lang); window.location.href = url.toString();
}

function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
</script>

</body>
</html>