<?php
session_start();
include '../db_connect.php';
require '../lang.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch children and their attendance percentages
$query = "SELECT s.Stud_ID, s.Name, s.Level,
          ROUND((SUM(CASE WHEN a.Status = 'Present' THEN 1 ELSE 0 END) / NULLIF(COUNT(a.attn_ID),0)) * 100) as percentage,
          COUNT(a.attn_ID) as total_sessions
          FROM student s
          LEFT JOIN attendance a ON s.Stud_ID = a.Stud_ID
          WHERE s.Parent_ID = ?
          GROUP BY s.Stud_ID";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$summary_result = $stmt->get_result();
$children = $summary_result->fetch_all(MYSQLI_ASSOC);

// Fetch attendance history for each child
$histories = [];
foreach ($children as $child) {
    $det_query = "SELECT a.Date, a.Status, c.Class_Name
                  FROM attendance a
                  JOIN class c ON a.Class_ID = c.Class_ID
                  WHERE a.Stud_ID = ?
                  ORDER BY a.Date DESC";
    $stmt_det = $conn->prepare($det_query);
    $stmt_det->bind_param("i", $child['Stud_ID']);
    $stmt_det->execute();
    $histories[$child['Stud_ID']] = $stmt_det->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getInitials($name) {
    $words = explode(' ', trim($name));
    $initials = '';
    foreach (array_slice($words, 0, 2) as $w) {
        $initials .= strtoupper(mb_substr($w, 0, 1));
    }
    return $initials;
}

$avatarColors = [
    'blue'  => ['bg' => '#e6f1fb', 'text' => '#0c447c'],
    'green' => ['bg' => '#eaf3de', 'text' => '#27500a'],
    'amber' => ['bg' => '#faeeda', 'text' => '#633806'],
    'purple'=> ['bg' => '#eeedfe', 'text' => '#3c3489'],
    'coral' => ['bg' => '#faece7', 'text' => '#4a1b0c'],
];
$colorKeys = array_keys($avatarColors);
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $text['checkattn']; ?></title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="user.css">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <style>
        /* ── Shared ── */
        .attn-wrapper { max-width: 900px; margin: 30px auto; padding: 0 20px; }

        .page-title { font-size: 1.1rem; font-weight: 600; color: #334155; margin-bottom: 20px; }

        .child-card {
            background: white;
            border-radius: 14px;
            border: 1px solid #e8ede9;
            margin-bottom: 16px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .child-card-header {
            padding: 18px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            cursor: pointer;
            transition: background 0.2s;
        }
        .child-card-header:hover { background: #f8fafc; }

        .avatar {
            width: 46px; height: 46px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 15px; font-weight: 600;
            flex-shrink: 0;
        }

        .child-info { flex: 1; }
        .child-name { font-size: 1rem; font-weight: 600; color: #1e293b; margin: 0 0 3px; }
        .child-sub  { font-size: 0.8rem; color: #94a3b8; margin: 0; }

        .pct-pill {
            padding: 5px 14px; border-radius: 20px;
            font-size: 0.9rem; font-weight: 700;
        }
        .pct-high { background: #dcfce7; color: #166534; }
        .pct-low  { background: #e2e8f0; color: #475569; }

        .chevron-icon {
            color: #94a3b8; font-size: 1rem;
            transition: transform 0.2s;
        }
        .child-card.open .chevron-icon { transform: rotate(180deg); }

        /* History panel */
        .history-panel { display: none; border-top: 1px solid #f1f5f9; }
        .child-card.open .history-panel { display: block; }

        .history-panel-inner { padding: 8px 20px 16px; }

        .hist-header {
            font-size: 0.75rem; font-weight: 600; color: #94a3b8;
            text-transform: uppercase; letter-spacing: 0.05em;
            display: grid; grid-template-columns: 18px 110px 1fr 80px;
            gap: 10px; padding: 10px 0 6px;
            border-bottom: 1px solid #f1f5f9;
        }

        .hist-row {
            display: grid; grid-template-columns: 18px 110px 1fr 80px;
            gap: 10px; align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f9fafb;
            font-size: 0.875rem;
        }
        .hist-row:last-child { border-bottom: none; }

        .hist-dot {
            width: 9px; height: 9px; border-radius: 50%;
            justify-self: center;
        }
        .dot-present { background: #22c55e; }
        .dot-absent  { background: #ef4444; }
        .dot-excused { background: #f59e0b; }

        .hist-date  { color: #64748b; }
        .hist-class { color: #1e293b; }
        .hist-status { font-weight: 600; text-align: right; }
        .status-present { color: #16a34a; }
        .status-absent  { color: #dc2626; }
        .status-excused { color: #d97706; }

        .no-records { color: #94a3b8; font-size: 0.85rem; padding: 12px 0; }

        /* ── Mobile ── */
        @media (max-width: 768px) {
            .attn-wrapper { margin: 12px auto; padding: 0 12px; }
            .page-title { font-size: 0.95rem; margin-bottom: 14px; }

            .child-card-header { padding: 14px; gap: 12px; }
            .avatar { width: 40px; height: 40px; font-size: 13px; }
            .child-name { font-size: 0.95rem; }

            /* History rows become stacked mini cards on mobile */
            .hist-header { display: none; }
            .hist-row {
                    display: grid;
                    grid-template-columns: 18px 1fr 1fr 70px;
                    gap: 8px;
                    align-items: center;
                    padding: 12px 0;
                }
                .hist-dot {
                    position: static;
                    justify-self: center;
                }
                .hist-date {
                    font-size: 0.78rem;
                    color: #94a3b8;
                }
                .hist-class {
                    font-size: 0.88rem;
                    font-weight: 500;
                    color: #1e293b;
                }
                .hist-status {
                    text-align: right;
                    font-size: 0.82rem;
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
        <h1><?php echo $text['checkattn']; ?></h1>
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

<div class="attn-wrapper">
    <p class="page-title"><?php echo $text['attnover']; ?></p>

    <?php foreach ($children as $i => $child):
        $colorKey   = $colorKeys[$i % count($colorKeys)];
        $color      = $avatarColors[$colorKey];
        $initials   = getInitials($child['Name']);
        $pct        = $child['percentage'] ?? 0;
        $pctClass   = ($pct >= 80) ? 'pct-high' : 'pct-low';
        $level      = $child['Level'] ?? '';
        $levelText  = strtolower($level) === 'advanced' ? ($text['advanced'] ?? 'Advanced') : ($text['beginner'] ?? 'Beginner');
        $sessions   = $child['total_sessions'] ?? 0;
        $history    = $histories[$child['Stud_ID']] ?? [];
    ?>
    <div class="child-card" id="card-<?php echo $child['Stud_ID']; ?>">
        <div class="child-card-header" onclick="toggleCard(<?php echo $child['Stud_ID']; ?>)">
            <div class="avatar" style="background:<?php echo $color['bg']; ?>; color:<?php echo $color['text']; ?>;">
                <?php echo htmlspecialchars($initials); ?>
            </div>
            <div class="child-info">
                <p class="child-name"><?php echo htmlspecialchars($child['Name']); ?></p>
                <p class="child-sub"><?php echo htmlspecialchars($levelText); ?> &middot; <?php echo $sessions; ?> <?php echo $text['session'] ?? 'sessions'; ?></p>
            </div>
            <span class="pct-pill <?php echo $pctClass; ?>"><?php echo $pct; ?>%</span>
            <span class="material-symbols-outlined chevron-icon">expand_more</span>
        </div>

        <div class="history-panel">
            <div class="history-panel-inner">
                <?php if (!empty($history)): ?>
                    <div class="hist-header">
                        <span></span>
                        <span><?php echo $text['date']; ?></span>
                        <span><?php echo $text['cname']; ?></span>
                        <span style="text-align:right;"><?php echo $text['status']; ?></span>
                    </div>
                    <?php foreach ($history as $row):
                        $statusLower = strtolower($row['Status']);
                        $statusText  = $text[$statusLower] ?? $row['Status'];
                    ?>
                    <div class="hist-row">
                        <span class="hist-dot dot-<?php echo $statusLower; ?>"></span>
                        <span class="hist-date"><?php echo date("d M Y", strtotime($row['Date'])); ?></span>
                        <span class="hist-class"><?php echo htmlspecialchars($row['Class_Name']); ?></span>
                        <span class="hist-status status-<?php echo $statusLower; ?>"><?php echo htmlspecialchars($statusText); ?></span>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="no-records"><?php echo $text['norec']; ?>.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<script>
function toggleCard(id) {
    var card = document.getElementById('card-' + id);
    var allCards = document.querySelectorAll('.child-card');
    allCards.forEach(function(c) {
        if (c.id !== 'card-' + id) c.classList.remove('open');
    });
    card.classList.toggle('open');
}

function changeLang(lang) {
    const url = new URL(window.location.href);
    url.searchParams.set('lang', lang);
    window.location.href = url.toString();
}

function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
</script>

</body>
</html>