<?php
session_start();
include '../db_connect.php'; 

if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

$session_user = $_SESSION['user'];

// 1. Fetch user details and verify Admin role
$stmt = $conn->prepare("SELECT Staff_ID, Role, Full_name FROM staff WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

if (!$user_data || $user_data['Role'] !== 'Admin') {
    header("Location: main.php");
    exit();
}

$full_name = $user_data['Full_name'];

// --- AUTOMATIC MONTHLY RESET ---
// If today is the 1st day of the month, reset all students to 'Unpaid'
if (date('d') === '01') {
    $conn->query("UPDATE student SET Monthly_Status = 'Unpaid' WHERE Monthly_Status = 'Paid'");
}

// --- TWO WEEKS CONDITION ---
// Day of the month without leading zeros (1 to 31). 15 means 14 days (2 weeks) have passed.
$current_day_of_month = (int)date('j');
$show_outstanding_fees = ($current_day_of_month >= 15);

// --- DATA QUERIES ---

// 2. Financial Metrics
$revenue_res = $conn->query("SELECT SUM(Amount) as total FROM payment WHERE MONTH(Date) = MONTH(CURRENT_DATE()) AND YEAR(Date) = YEAR(CURRENT_DATE())");
$total_revenue = $revenue_res->fetch_assoc()['total'] ?? 0;

$paid_count = $conn->query("SELECT COUNT(*) as total FROM student WHERE Monthly_Status = 'Paid'")->fetch_assoc()['total'];
$unpaid_count = $conn->query("SELECT COUNT(*) as total FROM student WHERE Monthly_Status = 'Unpaid'")->fetch_assoc()['total'];

// 3. Operational Stats
$staff_count = $conn->query("SELECT COUNT(*) as total FROM staff WHERE Role = 'Coach'")->fetch_assoc()['total'];
$student_count = $conn->query("SELECT COUNT(*) as total FROM student")->fetch_assoc()['total'];

// 4. Recent Transactions
$recent_payments = $conn->query("SELECT p.Amount, p.Date, s.Name FROM payment p JOIN student s ON p.Stud_ID = s.Stud_ID ORDER BY p.Date DESC LIMIT 5");

// 5. Upcoming Classes
$upcoming_classes_query = "SELECT c.Class_ID, c.Class_Name, c.Date, c.start_time, c.Level FROM class c WHERE c.Date >= CURDATE() AND c.Status != 'Canceled' ORDER BY c.Date ASC LIMIT 3";
$upcoming_classes_res = $conn->query($upcoming_classes_query);

// 6. Unpaid Students (Only query if we are actually going to display it)
$unpaid_res = null;
if ($show_outstanding_fees) {
    $unpaid_res = $conn->query("SELECT s.Stud_ID, s.Name, p.Phone_Number FROM student s LEFT JOIN parent p ON s.Parent_ID = p.Parent_ID WHERE s.Monthly_Status = 'Unpaid' LIMIT 5");
}

require '../lang.php';
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <title><?php echo $text['addash']; ?></title>
    <style>
        .admin-grid { display: grid; grid-template-columns: 1.5fr 1fr 1fr; gap: 20px; margin-bottom: 30px; }
        .report-card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); transition: 0.3s; }
        
        /* Merged Revenue & Status Style */
        .financial-flex { display: flex; justify-content: space-between; align-items: center; }
        .rev-section { border-right: 1px solid #eee; padding-right: 20px; flex: 1; }
        .status-section { padding-left: 20px; flex: 1; }
        .rev-text { font-size: 2.2em; font-weight: bold; color: #28a745; margin: 5px 0; }
        
        /* Individual Management Cards */
        .management-card { text-align: center; text-decoration: none; color: inherit; display: block; }
        .management-card:hover { transform: translateY(-5px); }
        .count-text { font-size: 2.5em; font-weight: bold; margin: 10px 0; display: block; }
        .coach-color { color: #007bff; }
        .student-color { color: #6f42c1; }

        .modern-table { width: 100%; border-collapse: separate; border-spacing: 0 10px; }
        .modern-table td { padding: 15px; background: #fff; border-top: 1px solid #eee; border-bottom: 1px solid #eee; }
        .amt-badge { font-weight: bold; color: #28a745; background: #e8f5e9; padding: 5px 12px; border-radius: 6px; }
        .unpaid-item { border-left: 5px solid #dc3545; display: flex; justify-content: space-between; padding: 15px; margin-bottom: 10px; background: #fff; text-decoration: none; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        
        /* Dynamic Grid Layout Adjustments */
        .middle-grid { display: grid; gap: 20px; }
        .grid-2-col { grid-template-columns: 1fr 1fr; }
        .grid-1-col { grid-template-columns: 1fr; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="header">
    <div class="header-left">
        <button class="open-btn" onclick="w3_open()">☰</button>
        <h1><?php echo $text['adminoverview'];  ?></h1>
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
        <h2><?php echo $text['welcome']; ?> <?php echo htmlspecialchars($full_name); ?></h2>
    </div>

    <div class="admin-grid">
        <a href="check_payment.php" style="text-decoration: none; color: inherit;" class="report-card">
            <h3 style="margin-top:0;"><?php echo $text['financialsum']; ?></h3>
            <div class="financial-flex">
                <div class="rev-section">
                    <small><?php echo $text['totalrev']; ?></small>
                    <div class="rev-text">RM <?php echo number_format($total_revenue, 2); ?></div>
                </div>
                <div class="status-section">
                    <div style="color: #28a745;">✅ <?php echo $text['paid']; ?>: <strong><?php echo $paid_count; ?></strong></div>
                    <div style="color: #dc3545; margin-top: 10px;">❌ <?php echo $text['unpaid']; ?>: <strong><?php echo $unpaid_count; ?></strong></div>
                </div>
            </div>
        </a>

        <a href="staff.php" class="report-card management-card">
            <h3><?php echo $text['coaches']; ?></h3>
            <span class="count-text coach-color"><?php echo $staff_count; ?></span>
            <small><?php echo $text['managestaff']; ?> &rarr;</small>
        </a>

        <a href="studentlist.php" class="report-card management-card">
            <h3><?php echo $text['activestud']; ?></h3>
            <span class="count-text student-color"><?php echo $student_count; ?></span>
            <small><?php echo $text['manageenroll']; ?> &rarr;</small>
        </a>
    </div>

    <div class="middle-grid <?php echo $show_outstanding_fees ? 'grid-2-col' : 'grid-1-col'; ?>">
        <div class="upcoming-section">
            <h3><?php echo $text['upcomingclass']; ?> </h3>
            <?php while($row = $upcoming_classes_res->fetch_assoc()): ?>
                <a href="class_details.php?id=<?php echo $row['Class_ID']; ?>" class="unpaid-item" style="border-left-color: #28a745;">
                    <span><strong><?php echo htmlspecialchars($row['Class_Name']); ?></strong></span>
                    <span style="color: #666;"><?php echo date('d M, h:i A', strtotime($row['Date'] . ' ' . $row['start_time'])); ?></span>
                </a>
            <?php endwhile; ?>
        </div>

        <?php if ($show_outstanding_fees && $unpaid_res): ?>
            <div class="upcoming-section">
                <h3><?php echo $text['outstandingfees']; ?> </h3>
                <?php while($row = $unpaid_res->fetch_assoc()): ?>
                    <a href="student_details.php?id=<?php echo $row['Stud_ID']; ?>" class="unpaid-item">
                        <span><strong><?php echo htmlspecialchars($row['Name']); ?></strong></span>
                        <span style="color: #dc3545; font-weight: bold;">📞 <?php echo htmlspecialchars($row['Phone_Number']); ?></span>
                    </a>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="report-card" style="margin-top: 20px; margin-bottom: 30px;">
        <h3><?php echo $text['recenttrans']; ?> </h3>
        <table class="modern-table">
            <?php while($row = $recent_payments->fetch_assoc()): ?>
                <tr>
                    <td><strong><?php echo date('d M', strtotime($row['Date'])); ?></strong></td>
                    <td><?php echo htmlspecialchars($row['Name']); ?></td>
                    <td style="text-align: right;"><span class="amt-badge">+ RM <?php echo number_format($row['Amount'], 2); ?></span></td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

<script>
function changeLang(lang) { 
    const urlParams = new URLSearchParams(window.location.search);
    urlParams.set('lang', lang);
    window.location.search = urlParams.toString();
}
function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
</script>

</body>
</html>