<?php
session_start();
include '../db_connect.php';
require '../lang.php';

// Security: Only Admins allowed
$session_user = $_SESSION['user'];
$stmt = $conn->prepare("SELECT Role FROM staff WHERE Username = ?");
$stmt->bind_param("s", $session_user);
$stmt->execute();
$user_role = $stmt->get_result()->fetch_assoc()['Role'];

if ($user_role !== 'Admin') {
    header("Location: main.php");
    exit();
}

// --- DATA QUERIES ---
// 1. Total Revenue this month
$revenue_res = $conn->query("SELECT SUM(Amount) as total FROM payment WHERE MONTH(Date) = MONTH(CURRENT_DATE()) AND YEAR(Date) = YEAR(CURRENT_DATE())");
$total_revenue = $revenue_res->fetch_assoc()['total'] ?? 0;

// 2. Paid vs Unpaid counts
$paid_count = $conn->query("SELECT COUNT(*) as total FROM student WHERE Monthly_Status = 'Paid'")->fetch_assoc()['total'];
$unpaid_count = $conn->query("SELECT COUNT(*) as total FROM student WHERE Monthly_Status = 'Unpaid'")->fetch_assoc()['total'];

// 3. Recent Transactions
$recent_payments = $conn->query("
    SELECT p.Amount, p.Date, s.Name 
    FROM payment p 
    JOIN student s ON p.Stud_ID = s.Stud_ID 
    ORDER BY p.Date DESC LIMIT 5");
?>

<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <title>Admin Overview</title>
    <style>
        .admin-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .report-card { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .rev-text { font-size: 2em; font-weight: bold; color: #28a745; }
        /* Container styling */
.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 6px rgba(0,0,0,0.05);
}

/* Modern Table Styling */
.modern-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0 10px; /* Gap between rows */
}

.modern-table th {
    text-align: left;
    padding: 10px 15px;
    color: #888;
    font-size: 0.85em;
    text-transform: uppercase;
    letter-spacing: 1px;
    border: none;
}

.modern-table tr.payment-row {
    background-color: #fff;
    transition: transform 0.2s;
    box-shadow: 0 2px 4px rgba(0,0,0,0.04);
}

.modern-table tr.payment-row:hover {
    transform: scale(1.01);
    background-color: #fcfcfc;
}

.modern-table td {
    padding: 15px;
    border-top: 1px solid #eee;
    border-bottom: 1px solid #eee;
}

/* Round the corners of the rows */
.modern-table td:first-child { border-left: 1px solid #eee; border-top-left-radius: 8px; border-bottom-left-radius: 8px; }
.modern-table td:last-child { border-right: 1px solid #eee; border-top-right-radius: 8px; border-bottom-right-radius: 8px; }

.amt-badge {
    font-weight: bold;
    color: #28a745;
    background: #e8f5e9;
    padding: 5px 12px;
    border-radius: 6px;
    display: inline-block;
}

.date-text { color: #666; font-size: 0.9em; }
.student-name { font-weight: 600; color: #333; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="header">
        <div class="header-left">
            <button class="open-btn" onclick="w3_open()">☰</button>
            <h1>Admin Dashboard</h1>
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
        <div class="admin-grid">
            <div class="report-card">
                <h3>Revenue (Current Month)</h3>
                <p class="rev-text">RM <?php echo number_format($total_revenue, 2); ?></p>
            </div>
            <div class="report-card">
                <h3>Collection Status</h3>
                <p>✅ Paid: <strong><?php echo $paid_count; ?></strong></p>
                <p>❌ Unpaid: <strong><?php echo $unpaid_count; ?></strong></p>
            </div>
        </div>

        <div class="card" style="margin-top: 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
        <h3 style="margin: 0;">Recent Financial Activity</h3>
        <a href="check_payment.php" style="color: #007bff; text-decoration: none; font-size: 0.9em;">View All Transactions</a>
    </div>

    <table class="modern-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Student</th>
                <th style="text-align: right;">Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($recent_payments->num_rows > 0): ?>
                <?php while($row = $recent_payments->fetch_assoc()): ?>
                    <tr class="payment-row">
                        <td class="date-text">
                            <span style="display: block; font-weight: bold; color: #444;">
                                <?php echo date('d M Y', strtotime($row['Date'])); ?>
                            </span>
                            <span style="font-size: 0.8em;"><?php echo date('h:i A', strtotime($row['Date'])); ?></span>
                        </td>
                        <td>
                            <div class="student-name"><?php echo htmlspecialchars($row['Name']); ?></div>
                            <div style="font-size: 0.75em; color: #999;">Monthly Fee</div>
                        </td>
                        <td style="text-align: right;">
                            <span class="amt-badge">+ RM <?php echo number_format($row['Amount'], 2); ?></span>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="3" style="text-align: center; padding: 40px; color: #999;">
                        No recent transactions found.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
    </div>
    <script>
        function changeLang(l) { window.location.href = 'check_payment.php?lang=' + l; }
    </script>
</body>
</html>