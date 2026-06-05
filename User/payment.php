<?php
session_start();
include '../db_connect.php'; 
require '../lang.php'; 

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";

// Display a quick success alert if redirected back from a successful payment transaction
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $message = "<div style='padding: 15px; background: #d1fae5; color: #065f46; border-radius: 8px; margin-bottom: 20px; font-weight: bold;'>✓ Payment recorded successfully! Balance updated.</div>";
}

// --- 1. FETCH STUDENTS LINKED TO THIS PARENT WITH THEIR EXACT OUTSTANDING BALANCES ---
$students_query = $conn->prepare("
    SELECT s.Stud_ID, s.Name, s.Monthly_Fee, s.Credit_Balance,
    IFNULL((SELECT SUM(b.Amount_Due) FROM billing b WHERE b.Stud_ID = s.Stud_ID AND b.Status = 'Unpaid'), 0.00) as Total_Student_Due 
    FROM student s 
    WHERE s.Parent_ID = ?
");
$students_query->bind_param("i", $user_id);
$students_query->execute();
$students_list = $students_query->get_result();

// --- 2. CALCULATE CURRENT TOTAL DUE (ONLY 'Unpaid' INVOICES) ---
$stmt_due = $conn->prepare("SELECT SUM(Amount_Due) as total_due FROM billing WHERE Parent_ID = ? AND Status = 'Unpaid'");
$stmt_due->bind_param("i", $user_id);
$stmt_due->execute();
$current_due = $stmt_due->get_result()->fetch_assoc()['total_due'] ?? 0.00;

// --- 3. FETCH BILLING BREAKDOWN ---
$stmt_bills = $conn->prepare("SELECT b.*, s.Name FROM billing b JOIN student s ON b.Stud_ID = s.Stud_ID WHERE b.Parent_ID = ? AND b.Status = 'Unpaid' ORDER BY b.Due_Date ASC");
$stmt_bills->bind_param("i", $user_id);
$stmt_bills->execute();
$unpaid_bills = $stmt_bills->get_result();

// --- 4. FETCH TRANSACTION HISTORY ---
$stmt_hist = $conn->prepare("
    SELECT p.*, 
    (SELECT GROUP_CONCAT(Name SEPARATOR ', ') 
     FROM student 
     WHERE FIND_IN_SET(Stud_ID, p.Stud_ID)) as StudentNames
    FROM payment p 
    WHERE p.Parent_ID = ? 
    ORDER BY p.Date DESC
"); 
$stmt_hist->bind_param("i", $user_id);
$stmt_hist->execute();
$history = $stmt_hist->get_result();
?>

<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $text['billnpay']; ?></title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="user.css">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .payment-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; margin-top: 20px; }
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); margin-bottom: 20px; }
        .student-selector { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 10px; margin: 15px 0; }
        .student-option { border: 2px solid #e2e8f0; padding: 15px; border-radius: 10px; cursor: pointer; text-align: center; transition: 0.3s; position: relative; }
        .student-option.selected { border-color: #10b981; background: #ecfdf5; }
        .student-option.is-paid { border-style: dashed; background: #f8fafc; }
        .btn-submit { background: #10b981; color: white; border: none; padding: 15px; border-radius: 8px; width: 100%; font-weight: bold; cursor: pointer; font-size: 1rem; transition: 0.2s; }
        .btn-submit:hover { background: #059669; }
        .status-pill { padding: 4px 10px; border-radius: 20px; font-size: 0.7rem; font-weight: bold; }
        .status-Success { background: #d1fae5; color: #065f46; }
        .status-Pending { background: #fef3c7; color: #92400e; }
        .history-container { grid-column: span 2; }
        .badge-due { display: block; font-size: 0.75rem; color: #ef4444; font-weight: bold; margin-top: 4px; }
        .badge-clean { display: block; font-size: 0.75rem; color: #10b981; font-weight: bold; margin-top: 4px; }
        .badge-credit { display: block; font-size: 0.7rem; color: #2563eb; margin-top: 2px; }

        /* ── Mobile ── */
        @media (max-width: 768px) {
            .content-container { padding: 0 12px; }

            /* Stack grid to single column */
            .payment-grid {
                grid-template-columns: 1fr;
                gap: 0;
                margin-top: 12px;
            }

            .history-container { grid-column: span 1; }

            .card {
                padding: 16px;
                border-radius: 12px;
                margin-bottom: 14px;
            }

            /* Total due amount — smaller on mobile */
            .card div[style*="2.5rem"] { font-size: 1.8rem !important; }

            /* Student selector — 2 columns max */
            .student-selector {
                grid-template-columns: repeat(2, 1fr);
            }
            .student-option { padding: 12px 8px; font-size: 0.85rem; }

            /* Month + amount inputs stack */
            div[style*="display: flex; gap: 25px"] {
                flex-direction: column !important;
                gap: 12px !important;
            }

            /* Transaction history table → cards */
            .history-container table thead { display: none; }
            .history-container table,
            .history-container table tbody,
            .history-container table tr { display: block !important; width: 100% !important; }

            .history-container table tr {
                background: #f8fafc;
                border-radius: 10px;
                border: 1px solid #e8ede9;
                padding: 12px;
                margin-bottom: 10px;
                box-sizing: border-box;
                display: grid !important;
                grid-template-columns: 1fr 1fr;
                grid-template-rows: auto auto;
                gap: 4px 8px;
            }

            .history-container table td {
                display: block !important;
                border: none !important;
                padding: 0 !important;
                font-size: 0.85rem;
            }

            /* Date — top left */
            .history-container table td:nth-child(1) {
                font-size: 0.75rem;
                color: #94a3b8;
                grid-column: 1;
            }

            /* Status pill — top right */
            .history-container table td:nth-child(5) {
                grid-column: 2;
                text-align: right;
            }

            /* Student name — bottom left */
            .history-container table td:nth-child(2) {
                grid-column: 1;
                font-size: 0.88rem;
            }

            /* Amount — bottom right */
            .history-container table td:nth-child(3) {
                grid-column: 2;
                text-align: right;
                font-weight: bold;
                color: #1e293b;
            }

            /* Method — hide on mobile to save space */
            .history-container table td:nth-child(4) { display: none !important; }

            .btn-submit { padding: 16px; font-size: 0.95rem; }
            .btn-submit:hover { transform: none; }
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
        <h1><?php echo $text['billnpay']; ?></h1>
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
    <?php echo $message; ?>

    <div class="payment-grid">
        <div class="column">
            <div class="card" style="border-top: 6px solid #ef4444;">
                <span style="color: #64748b; font-size: 0.8rem; font-weight: bold;"><?php echo $text['totalout']; ?></span>
                <div style="font-size: 2.5rem; font-weight: bold;">RM <?php echo number_format($current_due, 2); ?></div>
                
                <div style="margin-top: 15px;">
                    <span style="font-size: 0.75rem; color: #64748b; text-transform: uppercase;"><?php echo $text['unpaidbreak']; ?></span>
                    <?php 
                    $unpaid_bills->data_seek(0); 
                    if ($unpaid_bills->num_rows > 0): 
                        while($bill = $unpaid_bills->fetch_assoc()): ?>
                            <div style="display:flex; justify-content:space-between; align-items:center; font-size:0.85rem; padding: 8px 0; border-bottom: 1px dashed #eee;">
                                <div>
                                    <div style="font-weight: bold; color: #1e293b;"><?php echo htmlspecialchars($bill['Name']); ?></div>
                                    <div style="font-size: 0.75rem; color: #64748b;"><?php echo htmlspecialchars($bill['Month_Year']); ?></div>
                                </div>
                                <strong style="color: #ef4444;">RM <?php echo number_format($bill['Amount_Due'], 2); ?></strong>
                            </div>
                        <?php endwhile; 
                    else: ?>
                        <p style="color: #10b981; font-size: 0.85rem; margin-top: 5px;"><?php echo $text['billsettle']; ?>!</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="column">
            <div class="card">
                <h3><i class="fas fa-credit-card" style="color: #10b981;"></i> <?php echo $text['paydet']; ?></h3>
                <form action="make_payment.php" method="POST">
                    <label><?php echo $text['select']; ?></label>
                    
                    <div class="student-selector">
                        <?php $students_list->data_seek(0);
                        while($s = $students_list->fetch_assoc()): 
                            $hasDebt = $s['Total_Student_Due'] > 0;
                            $credit = floatval($s['Credit_Balance']);
                            ?>
                            <label class="student-option <?php echo !$hasDebt ? 'is-paid' : ''; ?>" onclick="toggleStudent(this)">
                                <input type="checkbox" name="stud_ids[]" value="<?php echo $s['Stud_ID']; ?>" 
                                       data-actual-due="<?php echo $s['Total_Student_Due']; ?>" 
                                       data-base-fee="<?php echo $s['Monthly_Fee']; ?>"
                                       class="student-checkbox" style="display:none;">
                                <i class="fas fa-user" style="color: <?php echo $hasDebt ? '#ef4444' : '#10b981'; ?>;"></i><br>
                                <span style="font-weight:600;"><?php echo htmlspecialchars($s['Name']); ?></span>
                                
                                <?php if($hasDebt): ?>
                                    <span class="badge-due"><?php echo $text['due']; ?>: RM <?php echo number_format($s['Total_Student_Due'], 2); ?></span>
                                <?php else: ?>
                                    <span class="badge-clean">✓ <?php echo $text['paid']; ?></span>
                                <?php endif; ?>

                                <?php if($credit > 0): ?>
                                    <span class="badge-credit">Credit: RM <?php echo number_format($credit, 2); ?></span>
                                <?php endif; ?>
                            </label>
                        <?php endwhile; ?>
                    </div>

                    <div style="display: flex; gap: 25px; margin-bottom: 15px;"> 
                        <div style="flex: 1;">
                            <label style="display: block; margin-bottom: 5px;"><?php echo $text['month']; ?></label>
                            <input type="number" name="months_paid" id="months_paid" value="1" min="1" oninput="calculateTotal()" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;">
                        </div>
                        <div style="flex: 2;">
                            <label style="display: block; margin-bottom: 5px;"><?php echo $text['totalpay']; ?> (RM)</label>
                            <input type="number" step="0.01" name="amount" id="total_amount" readonly style="width:100%; padding:10px; background:#f8fafc; border:1px solid #ddd; border-radius:8px; font-weight:bold;">
                        </div>
                    </div>

                    <label style="margin-top:15px; display:block;"><?php echo $text['selectmethod']; ?></label>
                    <select name="method" style="width:100%; padding:12px; margin-bottom:15px; border-radius:8px; border:1px solid #ddd;">
                        <option value="Online Transfer">FPX / Online Transfer</option>
                        <option value="TNG eWallet">TNG eWallet</option>
                    </select>

                    <button type="submit" name="submit_payment" class="btn-submit" style="padding: 15px;">
                        <?php echo $text['havepaid']; ?> RM <span id="btn_amt">0.00</span>
                    </button>
                    <p style="font-size: 0.75rem; color: #94a3b8; text-align: center; margin-top: 10px;">
                        *<?php echo $text['notify']; ?>.
                    </p>
                </form>
            </div>
        </div>

        <div class="history-container">
            <div class="card">
                <h3><i class="fas fa-history"></i> <?php echo $text['transhis']; ?></h3>
                <table style="width:100%; border-collapse:collapse; margin-top:10px;">
                    <thead>
                        <tr style="text-align:left; color:#64748b; font-size:0.8rem; background:#f8fafc;">
                            <th style="padding:12px;"><?php echo $text['date']; ?></th>
                            <th><?php echo $text['student']; ?></th>
                            <th><?php echo $text['amount']; ?></th>
                            <th><?php echo $text['method']; ?></th>
                            <th><?php echo $text['status']; ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $history->data_seek(0);
                        if($history->num_rows > 0):
                            while($row = $history->fetch_assoc()): ?>
                            <tr style="border-top:1px solid #eee;">
                                <td style="padding:12px 0;"><?php echo date("d M Y", strtotime($row['Date'])); ?></td>
                                <td style="font-size:0.8rem; color:#1e293b; font-weight: 500;">
                                    <?php echo htmlspecialchars($row['StudentNames'] ?: 'N/A'); ?> 
                                    <br><small style="color:#64748b; font-weight: normal;">
                                        <?php echo htmlspecialchars($row['Month_Year']); ?>
                                    </small>
                                </td>
                                <td style="font-weight:bold;">RM <?php echo number_format($row['Amount'], 2); ?></td>
                                <td><?php echo htmlspecialchars($row['Method']); ?></td>
                                <td><span class="status-pill status-<?php echo $row['Status']; ?>"><?php echo $text[strtolower($row['Status'])] ?? $row['Status']; ?></span></td>
                            </tr>
                            <?php endwhile; 
                        else: ?>
                            <tr><td colspan="5" style="text-align:center; padding:20px; color:#94a3b8;"><?php echo $text['no_paym']; ?>.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function toggleStudent(el) {
    const cb = el.querySelector('.student-checkbox');
    cb.checked = !cb.checked;
    el.classList.toggle('selected', cb.checked);
    calculateTotal();
}

function calculateTotal() {
    let totalDue = 0;
    const monthsInput = document.getElementById('months_paid');
    const monthsValue = parseInt(monthsInput.value) || 1;
    
    // Grab all checked students
    const checkedStudents = document.querySelectorAll('.student-checkbox:checked');
    
    checkedStudents.forEach(cb => {
        const dbOutstanding = parseFloat(cb.getAttribute('data-actual-due')) || 0;
        const baseMonthlyFee = parseFloat(cb.getAttribute('data-base-fee')) || 0;

        if (dbOutstanding > 0) {
            // Unpaid Student: Add their exact current database bill amount directly
            totalDue += dbOutstanding;
        } else {
            // Paid Student: Calculate advance payment wallet credit allocation
            totalDue += (baseMonthlyFee * monthsValue);
        }
    });

    // Update form text strings and input prices instantly
    document.getElementById('total_amount').value = totalDue.toFixed(2);
    document.getElementById('btn_amt').innerText = totalDue.toFixed(2);
}

function changeLang(lang) {
    const url = new URL(window.location.href); url.searchParams.set('lang', lang); window.location.href = url.toString();
}

function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
function w3_close() { document.getElementById("mySidebar").classList.remove("active"); }

// Calculate baseline amounts as soon as the DOM loads
document.addEventListener("DOMContentLoaded", function() {
    calculateTotal();
});
</script>
</body>
</html>