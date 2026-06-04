<?php
session_start();
include '../db_connect.php'; 
require '../lang.php'; 

if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

$session_user = $_SESSION['user'];
$stmt = $conn->prepare("SELECT Parent_ID, Username, Full_Name FROM parent WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

if (!$user_data) {
    header("Location: ../logout.php");
    exit();
}

$user_id = $user_data['Parent_ID'] ?? 0; 

// 1. Count Total Registered Children
$stmt_child = $conn->prepare("SELECT COUNT(*) as total FROM student WHERE Parent_ID = ?");
$stmt_child->bind_param("i", $user_id);
$stmt_child->execute();
$total_children = $stmt_child->get_result()->fetch_assoc()['total'];

// 2. Attendance Stats
$stmt_att = $conn->prepare("SELECT (SUM(CASE WHEN Status = 'Present' THEN 1 ELSE 0 END) / COUNT(*)) * 100 as avg_attendance 
                            FROM attendance a JOIN student s ON a.Stud_ID = s.Stud_ID WHERE s.Parent_ID = ?");
$stmt_att->bind_param("i", $user_id);
$stmt_att->execute();
$attendance_res = $stmt_att->get_result()->fetch_assoc();
$attendance_pct = ($attendance_res['avg_attendance']) ? round($attendance_res['avg_attendance']) : 0;

// 3. Next Class Info
$stmt_class = $conn->prepare("SELECT MIN(c.Date) as next_date FROM class c 
                              JOIN class_enrollment ce ON c.Class_ID = ce.Class_ID 
                              JOIN student s ON ce.Stud_ID = s.Stud_ID 
                              WHERE s.Parent_ID = ? AND c.Date >= CURDATE()");
$stmt_class->bind_param("i", $user_id);
$stmt_class->execute();
$next_class_date = $stmt_class->get_result()->fetch_assoc()['next_date'] ?? null;

// 4. Fetch Latest Announcements (Fixed: Changed sorting to DESC to see newest announcements)
$announcements = [];
$result_ann = $conn->query("
    SELECT a.Annonce_ID, a.Title, a.Content, a.Date 
    FROM announcement a
    LEFT JOIN class c ON a.Class_ID = c.Class_ID
    WHERE c.Class_ID IS NULL 
       OR c.Date > CURDATE() 
       OR (c.Date = CURDATE() AND c.end_time >= CURTIME())
    ORDER BY a.Date DESC 
    LIMIT 5
");

if ($result_ann) {
    while ($row = $result_ann->fetch_assoc()) {
        $announcements[] = $row;
    }
}

// 5. Shared Date Language Arrays for Multi-lang Formatting
$days = [
    'en' => ['Sun'=>'Sun','Mon'=>'Mon','Tue'=>'Tue','Wed'=>'Wed','Thu'=>'Thu','Fri'=>'Fri','Sat'=>'Sat'],
    'ms' => ['Sun'=>'Ahd','Mon'=>'Isn','Tue'=>'Sel','Wed'=>'Rab','Thu'=>'Kha','Fri'=>'Jum','Sat'=>'Sab'],
    'cn' => ['Sun'=>'周日','Mon'=>'周一','Tue'=>'周二','Wed'=>'周三','Thu'=>'周四','Fri'=>'周五','Sat'=>'周六']
];

$months = [
    'en' => ['Jan'=>'Jan','Feb'=>'Feb','Mar'=>'Mar','Apr'=>'Apr','May'=>'May','Jun'=>'Jun','Jul'=>'Jul','Aug'=>'Aug','Sep'=>'Sep','Oct'=>'Oct','Nov'=>'Nov','Dec'=>'Dec'],
    'ms' => ['Jan'=>'Jan','Feb'=>'Feb','Mar'=>'Mac','Apr'=>'Apr','May'=>'Mei','Jun'=>'Jun','Jul'=>'Jul','Aug'=>'Ogos','Sep'=>'Sep','Oct'=>'Okt','Nov'=>'Nov','Dec'=>'Dis'],
    'cn' => ['Jan'=>'1月','Feb'=>'2月','Mar'=>'3月','Apr'=>'4月','May'=>'5月','Jun'=>'6月','Jul'=>'7月','Aug'=>'8月','Sep'=>'9月','Oct'=>'10月','Nov'=>'11月','Dec'=>'12月']
];

$langKey = isset($days[$lang]) ? $lang : 'en';

header("Cache-Control: no-cache, no-store, must-revalidate");
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="user.css">
    <title><?php echo $text['home']; ?></title>
    <style>
        :root { --primary: #28a745; --bg: #f4f7f6; --text-dark: #333; }
        body { background-color: var(--bg); font-family: 'Segoe UI', sans-serif; }

        .content-container { max-width: 1100px; margin: 30px auto; padding: 0 20px; }

        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%);
            color: white; padding: 40px; border-radius: 15px; margin-bottom: 30px;
            box-shadow: 0 10px 20px rgba(40,167,69,0.2);
        }
        .welcome-banner h2 { margin: 0; font-size: 2rem; }
        .welcome-banner p { opacity: 0.9; margin-top: 10px; }

        /* Stats Grid */
        .stats-grid {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px; margin-bottom: 40px;
        }
        .stat-card {
            background: white; padding: 25px; border-radius: 12px;
            text-align: center; box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s; border-top: 4px solid var(--primary);
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card h3 { color: #666; font-size: 0.9rem; text-transform: uppercase; margin-bottom: 15px; }
        .stat-card .value { font-size: 1.8rem; font-weight: bold; color: var(--text-dark); }
        .stat-card .sub { color: #888; font-size: 0.8rem; margin: 6px 0 0; }
        .stat-link { text-decoration: none; display: block; }

        /* Stat icon — hidden on desktop, shown on mobile */
        .stat-icon {
            display: none;
            width: 36px; height: 36px; border-radius: 8px;
            align-items: center; justify-content: center;
            font-size: 18px; margin-bottom: 10px;
        }

        /* Next class date box — hidden on desktop */
        .next-date-box { display: none; }

        /* Announcement cards */
        .ann-card {
            background: white; padding: 20px; border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border-left: 5px solid #28a745;
        }
        .ann-card h4 { margin: 0 0 5px; color: #333; }
        .ann-card p { margin: 0; color: #666; font-size: 0.9rem; }
        .ann-footer { margin-top: 10px; display: flex; justify-content: space-between; align-items: center; }
        .ann-footer small { color: #aaa; }
        .ann-footer a { color: var(--primary); font-weight: bold; text-decoration: none; font-size: 0.85rem; }

        /* Section label — hidden on desktop */
        .section-label { display: none; }

        /* ── Mobile styles ── */
        @media (max-width: 768px) {
            .content-container { margin: 12px auto; padding: 0 12px; }

            .welcome-banner { padding: 22px 18px; border-radius: 12px; margin-bottom: 16px; }
            .welcome-banner h2 { font-size: 1.3rem; }
            .welcome-banner p { font-size: 0.85rem; margin-top: 6px; }

            .section-label {
                display: block; font-size: 11px; color: #888;
                text-transform: uppercase; letter-spacing: 0.05em;
                font-weight: 600; margin: 16px 0 8px;
            }

            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px; margin-bottom: 0;
            }

            .stat-card {
                padding: 14px; text-align: center;
                border-top: none; border-left: none; box-shadow: none;
                border: 1px solid #e8ede9; border-radius: 12px;
            }
            .stat-card:hover { transform: none; }
            .stat-card h3 { font-size: 0.7rem; margin-bottom: 4px; }
            .stat-card .value { font-size: 1.5rem; }
            .stat-card .sub { font-size: 0.72rem; }

            /* Show icons */
            .stat-icon { display: flex; }
            .stat-icon.green { background: #eaf3de; color: #3b6d11; }
            .stat-icon.blue  { background: #e6f1fb; color: #185fa5; }

            /* Next class spans full width with date box */
            .stat-card.next-class-card {
                grid-column: span 2;
                display: flex; align-items: center; gap: 14px;
            }
            .next-date-box {
                display: block;
                background: #eaf3de; border-radius: 8px;
                padding: 10px 14px; text-align: center;
                min-width: 58px; flex-shrink: 0;
            }
            .next-date-box .nd-day { font-size: 10px; color: #3b6d11; text-transform: uppercase; font-weight: 600; }
            .next-date-box .nd-num { font-size: 24px; font-weight: 700; color: #27500a; line-height: 1.1; }
            .next-date-box .nd-mon { font-size: 11px; color: #3b6d11; }
            .next-class-card .value { font-size: 0.95rem; font-weight: 600; }
            .next-class-card h3 { margin-bottom: 4px; }

            /* Hide plain value on next class card (shown in date box instead) */
            .next-class-card .value-text { display: none; }

            /* Lighter announcement cards */
            .ann-card {
                padding: 14px; box-shadow: none;
                border-left: 3px solid #28a745;
                border-radius: 0 10px 10px 0;
                border-top: 1px solid #e8f5e9;
                border-right: 1px solid #e8f5e9;
                border-bottom: 1px solid #e8f5e9;
            }
            .ann-card h4 { font-size: 0.85rem; }
            .ann-card p  { font-size: 0.8rem; }
            .ann-heading { display: none; }
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="header">
    <div class="header-left">
        <button class="open-btn" onclick="w3_open()">☰</button>
        <span style="font-size: 1.2rem; font-weight: bold; margin-left: 15px;"><?php echo $text['home']; ?></span> 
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
    <div class="welcome-banner">
        <h2><?php echo $text['welcome']; ?>, <?php echo htmlspecialchars($user_data['Full_Name']); ?>!</h2>
        <p><?php echo $text['youhave']; ?> <strong><?php echo $total_children; ?></strong> <?php echo $text['currenrolled']; ?>.</p>
    </div>

    <p class="section-label">Overview</p>
    <div class="stats-grid">
        <a href="attendance_history.php" class="stat-link">
            <div class="stat-card">
                <h3><?php echo $text['attnrate']; ?></h3>
                <div class="value"><?php echo $attendance_pct; ?>%</div>
                <p class="sub"><?php echo $text['avgacross']; ?></p>
            </div>
        </a>

        <a href="child_details.php" class="stat-link">
            <div class="stat-card">
                <h3><?php echo $text['registered']; ?></h3>
                <div class="value"><?php echo $total_children; ?></div>
                <p class="sub"><?php echo $text['activestud']; ?></p>
            </div>
        </a>

        <a href="schedule.php" class="stat-link" style="grid-column: span 1;">
            <div class="stat-card next-class-card">
                <?php 
                if ($next_class_date) {
                    $ts    = strtotime($next_class_date);
                    $dName = date("D", $ts);
                    $mName = date("M", $ts);
                    $dNum  = date("d", $ts);
                    $transDay   = $days[$langKey][$dName];
                    $transMonth = $months[$langKey][$mName];
                ?>
                <div class="next-date-box">
                    <div class="nd-day"><?php echo htmlspecialchars($transDay); ?></div>
                    <div class="nd-num"><?php echo htmlspecialchars($dNum); ?></div>
                    <div class="nd-mon"><?php echo htmlspecialchars($transMonth); ?></div>
                </div>
                <?php } ?>
                <div>
                    <h3><?php echo $text['nextclass']; ?></h3>
                    <div class="value value-text">
                        <?php 
                        if ($next_class_date) {
                            if ($langKey === 'cn') {
                                echo htmlspecialchars($transMonth . $dNum . "日 (" . $transDay . ")");
                            } else {
                                echo htmlspecialchars($transDay . ", " . $dNum . " " . $transMonth);
                            }
                        } else {
                            echo htmlspecialchars($text['none'] ?? 'None');
                        }
                        ?>
                    </div>
                    <p class="sub"><?php echo $text['upcomingclass']; ?></p>
                </div>
            </div>
        </a>
    </div>

    <div class="announcement-section">
        <p class="section-label"><?php echo $text['ann']; ?></p>
        <h3 style="margin-bottom: 15px; color: #444;" class="ann-heading"><?php echo $text['ann']; ?></h3>
        <div style="display: flex; flex-direction: column; gap: 12px;">
            <?php if (!empty($announcements)): ?>
                <?php foreach ($announcements as $ann): ?>
                    <div class="ann-card">
                        <h4><?php echo htmlspecialchars($ann['Title']); ?></h4>
                        <p><?php echo htmlspecialchars(substr($ann['Content'], 0, 150)) . '...'; ?></p>
                        <div class="ann-footer">
                            <small>
                                <?php 
                                $annTs = strtotime($ann['Date']);
                                $annM  = date("M", $annTs);
                                $annD  = date("d", $annTs);
                                $annY  = date("Y", $annTs);
                                $transAnnM = $months[$langKey][$annM];
                                if ($langKey === 'cn') {
                                    echo htmlspecialchars($annY . "年" . $transAnnM . $annD . "日");
                                } else {
                                    echo htmlspecialchars($annD . " " . $transAnnM . " " . $annY);
                                }
                                ?>
                            </small>
                            <a href="announcement_details.php?id=<?php echo $ann['Annonce_ID']; ?>"><?php echo $text['viewdetails']; ?> →</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="background: #eee; height: 100px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #888; border: 2px dashed #ccc;">
                    <?php echo $text['noann']; ?>.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
    function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
    function changeLang(lang) {
        const url = new URL(window.location.href);
        url.searchParams.set('lang', lang);
        window.location.href = url.toString();
    }
</script>

</body>
</html>