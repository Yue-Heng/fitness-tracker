<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

require '../lang.php';
include('../db_connect.php');

// --- 1. MONTH NAVIGATION LOGIC ---
// Get month and year from URL, default to current month if not set
$view_month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$view_year  = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

// Calculate previous and next month links
$prev_month = ($view_month == 1) ? 12 : $view_month - 1;
$prev_year  = ($view_month == 1) ? $view_year - 1 : $view_year;
$next_month = ($view_month == 12) ? 1 : $view_month + 1;
$next_year  = ($view_month == 12) ? $view_year + 1 : $view_year;

$month_name = date("F", mktime(0, 0, 0, $view_month, 10));

// --- 2. FETCH UNPAID STUDENTS ---
// We check who is 'Unpaid' in the student table
$sql_unpaid = "SELECT s.Stud_ID, s.Name, s.Monthly_Status, p.Full_Name AS Parent_Name, p.Phone_Number 
               FROM student s
               LEFT JOIN parent p ON s.Parent_ID = p.Parent_ID
               WHERE s.Monthly_Status = 'Unpaid'
               ORDER BY s.Name ASC";
$result_unpaid = $conn->query($sql_unpaid);

// --- 3. FETCH PAYMENT HISTORY FOR SELECTED MONTH ---
// We pull records from the 'payment' table
$sql_history = "SELECT py.Amount, py.Date, s.Name AS Student_Name, p.Full_Name AS Parent_Name
                FROM payment py
                JOIN student s ON py.Stud_ID = s.Stud_ID
                LEFT JOIN parent p ON s.Parent_ID = p.Parent_ID
                WHERE MONTH(py.Date) = ? AND YEAR(py.Date) = ?
                ORDER BY py.Date DESC";
$stmt_hist = $conn->prepare($sql_history);
$stmt_hist->bind_param("ii", $view_month, $view_year);
$stmt_hist->execute();
$result_history = $stmt_hist->get_result();
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <title>Payment Tracking</title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <style>
        .month-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fff;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .nav-btn {
            text-decoration: none;
            padding: 8px 15px;
            background: #007bff;
            color: white;
            border-radius: 4px;
        }
        .history-section { margin-top: 40px; border-top: 2px solid #eee; padding-top: 20px; }
        .status-badge { padding: 5px 10px; border-radius: 20px; background-color: #dc3545; color: white; font-size: 0.85em; }
        .paid-badge { background-color: #28a745; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="header">
    <div class="header-left">
        <button class="open-btn" onclick="w3_open()">☰</button>
        <h1>Payment Overview</h1>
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

<div class="details-container">
    <div class="month-nav">
        <a href="?month=<?php echo $prev_month; ?>&year=<?php echo $prev_year; ?>" class="nav-btn">❮ Previous</a>
        <h2 style="margin:0;"><?php echo "$month_name $view_year"; ?></h2>
        <a href="?month=<?php echo $next_month; ?>&year=<?php echo $next_year; ?>" class="nav-btn">Next ❯</a>
    </div>

    <div class="card">
        <h3><?php echo $text['pending_payments'] ?? 'Unpaid Students (Current Status)'; ?></h3>
        <table class="details-table" style="width:100%">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Parent</th>
                    <th>Contact</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result_unpaid->num_rows > 0): ?>
                    <?php while($row = $result_unpaid->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['Name']); ?></td>
                            <td><?php echo htmlspecialchars($row['Parent_Name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($row['Phone_Number'] ?? 'N/A'); ?></td>
                            <td><span class="status-badge">UNPAID</span></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" style="text-align:center;">All students have cleared their payments!</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="history-section">
            <h3>Payment History for <?php echo "$month_name $view_year"; ?></h3>
            <table class="details-table" style="width:100%">
                <thead style="background:#f9f9f9;">
                    <tr>
                        <th>Date</th>
                        <th>Student</th>
                        <th>Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result_history->num_rows > 0): ?>
                        <?php while($row = $result_history->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date("d M Y", strtotime($row['Date'])); ?></td>
                                <td><?php echo htmlspecialchars($row['Student_Name']); ?></td>
                                <td>RM <?php echo number_format($row['Amount'], 2); ?></td>
                                <td><span class="status-badge paid-badge">PAID</span></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center;">No payment records found for this month.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function changeLang(l) { window.location.href = 'check_payment.php?lang=' + l; }
function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
</script>
</body>
</html>