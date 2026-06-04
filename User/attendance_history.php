<?php
session_start();
include '../db_connect.php';
require '../lang.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 1. Fetch children and calculate their individual attendance percentages
$query = "SELECT s.Stud_ID, s.Name, 
          ROUND((SUM(CASE WHEN a.Status = 'Present' THEN 1 ELSE 0 END) / COUNT(a.attn_ID)) * 100) as percentage
          FROM student s
          LEFT JOIN attendance a ON s.Stud_ID = a.Stud_ID
          WHERE s.Parent_ID = ?
          GROUP BY s.Stud_ID";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$summary_result = $stmt->get_result();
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
        .summary-table { width: 100%; border-collapse: collapse; background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
        .summary-table th, .summary-table td { padding: 18px; text-align: left; border-bottom: 1px solid #f1f5f9; }
        .summary-table tr.child-row { cursor: pointer; transition: background 0.2s; }
        .summary-table tr.child-row:hover { background-color: #f8fafc; }
        
        .details-row { display: none; background-color: #fcfdfe; }
        .details-container { padding: 20px; border-left: 4px solid #10b981; margin: 10px; background: white; border-radius: 8px; box-shadow: inset 0 2px 4px rgba(0,0,0,0.05); }
        
        .status-present { color: #16a34a; font-weight: bold; }
        .status-absent { color: #dc2626; font-weight: bold; }
        .status-excused { color: #ca8a04; font-weight: bold; }
        
        .percentage-badge { background: #e2e8f0; padding: 4px 12px; border-radius: 20px; font-weight: bold; color: #1e293b; }
        .high-attendance { background: #dcfce7; color: #166534; }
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

<div class="child-main-wrapper">
    <h3 style="margin-bottom: 20px; color: #334155;"><?php echo $text['attnover']; ?></h3>
    
    <table class="summary-table">
        <thead>
            <tr>
                <th><?php echo $text['sname']; ?></th>
                <th><?php echo $text['attnrate']; ?></th>
                <th><?php echo $text['action']; ?></th>
            </tr>
        </thead>
        <tbody>
            <?php while($child = $summary_result->fetch_assoc()): ?>
                <tr class="child-row" onclick="toggleDetails('details-<?php echo $child['Stud_ID']; ?>')">
                    <td><strong><?php echo htmlspecialchars($child['Name']); ?></strong></td>
                    <td>
                        <span class="percentage-badge <?php echo ($child['percentage'] >= 80) ? 'high-attendance' : ''; ?>">
                            <?php echo $child['percentage'] ?? 0; ?>%
                        </span>
                    </td>
                    <td style="color: #10b981; font-size: 0.9rem;"><?php echo $text['viewdetails']; ?>↓</td>
                </tr>

                <tr id="details-<?php echo $child['Stud_ID']; ?>" class="details-row">
                    <td colspan="3">
                        <div class="details-container">
                            <h4 style="margin-top:0;"><?php echo $text['chistory']; ?></h4>
                            <?php
                            // Fetch specific details for this child
                            $det_query = "SELECT a.Date, a.Status, c.Class_Name 
                                          FROM attendance a 
                                          JOIN class c ON a.Class_ID = c.Class_ID 
                                          WHERE a.Stud_ID = ? 
                                          ORDER BY a.Date DESC";
                            $stmt_det = $conn->prepare($det_query);
                            $stmt_det->bind_param("i", $child['Stud_ID']);
                            $stmt_det->execute();
                            $details = $stmt_det->get_result();

                            if($details->num_rows > 0): ?>
                                <table style="width:100%; border-collapse: collapse;">
                                    <tr style="border-bottom: 1px solid #eee; color: #64748b; font-size: 0.85rem;">
                                        <th style="padding: 10px; text-align: left;"><?php echo $text['date']; ?></th>
                                        <th style="padding: 10px; text-align: left;"><?php echo $text['cname']; ?></th>
                                        <th style="padding: 10px; text-align: left;"><?php echo $text['status']; ?></th>
                                    </tr>
                                    <?php while($row = $details->fetch_assoc()): ?>
                                    <tr style="border-bottom: 1px solid #f9f9f9;">
                                        <td style="padding: 10px;"><?php echo date("d M Y", strtotime($row['Date'])); ?></td>
                                        <td style="padding: 10px;"><?php echo htmlspecialchars($row['Class_Name']); ?></td>
                                        <td style="padding: 10px;" class="status-<?php echo strtolower($row['Status']); ?>">
                                            <?php echo $text[strtolower($row['Status'])] ?? $row['Status']; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </table>
                            <?php else: ?>
                                <p style="color: #94a3b8; font-size: 0.9rem;"><?php echo $text['norec']; ?>.</p>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<script>
     function changeLang(lang) { 
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.set('lang', lang);
        window.location.href = 'attendance_history.php?' + urlParams.toString();
    }

function toggleDetails(id) {
    var element = document.getElementById(id);
    if (element.style.display === "table-row") {
        element.style.display = "none";
    } else {
        // Hide all other open details first for a cleaner look
        var allDetails = document.getElementsByClassName("details-row");
        for (var i = 0; i < allDetails.length; i++) {
            allDetails[i].style.display = "none";
        }
        element.style.display = "table-row";
    }
}

function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }
</script>

</body>
</html>