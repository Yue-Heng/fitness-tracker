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

// --- 1. FETCH STUDENTS LINKED TO THIS PARENT ---
$students_query = $conn->prepare("SELECT Stud_ID, Name, Monthly_Fee FROM student WHERE Parent_ID = ?");
$students_query->bind_param("i", $user_id);
$students_query->execute();
$students_list = $students_query->get_result();

// --- 2. HANDLE PAYMENT SUBMISSION ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_payment'])) {
    $amount = $_POST['amount'] ?? 0;
    $method = $_POST['method'] ?? 'Online Transfer';
    $selected_students = $_POST['stud_ids'] ?? []; 
    
    // Ensure the parent ID is retrieved from the session
    $parent_id = $_SESSION['user_id']; 

    if (empty($selected_students)) {
        $message = "<div class='alert error'>Please select at least one student.</div>";
    } else {
        $stud_ids_string = implode(',', $selected_students);
        
        $target_file = "";
        if (!empty($_FILES["receipt"]["name"])) {
            $target_dir = "../uploads/receipts/";
            if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
            $target_file = $target_dir . time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "_", basename($_FILES["receipt"]["name"]));
            move_uploaded_file($_FILES["receipt"]["tmp_name"], $target_file);
        }

        // ADD 'Parent_ID' to the field list and '?' to values
        $stmt = $conn->prepare("INSERT INTO payment (Parent_ID, Stud_ID, Amount, Method, Receipt_Image, Status, Date) VALUES (?, ?, ?, ?, ?, 'Pending', NOW())");
        
        // Update bind_param: "isdss" (i = integer for parent_id, s = string for stud_ids)
        $stmt->bind_param("isdss", $parent_id, $stud_ids_string, $amount, $method, $target_file);
        
        if ($stmt->execute()) {
            $message = "<div class='alert success'><i class='fas fa-check-circle'></i> Payment submitted!</div>";
        } else {
            $message = "<div class='alert error'>Error: " . $conn->error . "</div>";
        }
    }
}

// --- 3. CALCULATE CURRENT DUE FROM BILLING ---
$stmt_due = $conn->prepare("SELECT SUM(Amount_Due) as total_due FROM billing WHERE Parent_ID = ? AND Status != 'Paid'");
$stmt_due->bind_param("i", $user_id);
$stmt_due->execute();
$current_due = $stmt_due->get_result()->fetch_assoc()['total_due'] ?? 0.00;

// --- 4. FETCH BILLING BREAKDOWN ---
$stmt_bills = $conn->prepare("SELECT b.*, s.Name FROM billing b JOIN student s ON b.Stud_ID = s.Stud_ID WHERE b.Parent_ID = ? AND b.Status != 'Paid' ORDER BY b.Due_Date ASC");
$stmt_bills->bind_param("i", $user_id);
$stmt_bills->execute();
$unpaid_bills = $stmt_bills->get_result();

// --- 5. FETCH TRANSACTION HISTORY ---
$stmt_hist = $conn->prepare("SELECT p.* FROM payment p JOIN student s ON FIND_IN_SET(s.Stud_ID, p.Stud_ID) WHERE s.Parent_ID = ? GROUP BY p.Payment_ID ORDER BY p.Date DESC");
$stmt_hist->bind_param("i", $user_id);
$stmt_hist->execute();
$history = $stmt_hist->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Billing & Payments</title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="user.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .payment-grid { 
            display: grid; 
            grid-template-columns: 1fr 1fr; /* Two equal columns for Summary and Form */
            gap: 25px; 
            margin-top: 20px; }  
         .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); margin-bottom: 20px; }
        .student-selector { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 10px; margin: 15px 0; }
        .student-option { border: 2px solid #e2e8f0; padding: 15px; border-radius: 10px; cursor: pointer; text-align: center; transition: 0.3s; }
        .student-option.selected { border-color: #10b981; background: #ecfdf5; }
        .month-stepper { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; }
        .btn-submit { background: #10b981; color: white; border: none; padding: 15px; border-radius: 8px; width: 100%; font-weight: bold; cursor: pointer; }
        .status-pill { padding: 4px 10px; border-radius: 20px; font-size: 0.7rem; font-weight: bold; }
        .status-Pending { background: #fef3c7; color: #92400e; }
        .history-container {
            grid-column: span 2; 
            margin-top: 10px;
        }

        /* Ensure images/receipts in the table are responsive */
        .data-table img {
            max-width: 50px;
            border-radius: 4px;
        }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="header">
    <div class="header-left">
        <button class="open-btn" onclick="w3_open()">☰</button>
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

<div class="content-container">
    <?php echo $message; ?>

    <div class="payment-grid">
        
        <div class="column">
            <div class="card" style="border-top: 6px solid #ef4444;">
                <span style="color: #64748b; font-size: 0.8rem; font-weight: bold;">TOTAL OUTSTANDING</span>
                <div style="font-size: 2.5rem; font-weight: bold;">RM <?php echo number_format($current_due, 2); ?></div>
                
                <div style="margin-top: 15px;">
                    <span style="font-size: 0.75rem; color: #64748b; text-transform: uppercase;">Unpaid Breakdown</span>
                    <?php 
                    $unpaid_bills->data_seek(0); 
                    if ($unpaid_bills->num_rows > 0): 
                        while($bill = $unpaid_bills->fetch_assoc()): ?>
                            <div style="display:flex; justify-content:space-between; align-items:center; font-size:0.85rem; padding: 8px 0; border-bottom: 1px dashed #eee;">
                                <div>
                                    <div style="font-weight: bold; color: #1e293b;"><?php echo $bill['Name']; ?></div>
                                    <div style="font-size: 0.75rem; color: #64748b;"><?php echo $bill['Month_Year']; ?></div>
                                </div>
                                <strong style="color: #ef4444;">RM <?php echo number_format($bill['Amount_Due'], 2); ?></strong>
                            </div>
                        <?php endwhile; 
                    else: ?>
                        <p style="color: #10b981; font-size: 0.85rem; margin-top: 5px;">All bills are settled! Great job.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="column">
            <div class="card">
                <h3><i class="fas fa-file-invoice-dollar" style="color: #10b981;"></i> Submit Payment</h3>
                <form action="" method="POST" enctype="multipart/form-data">
                    <label>Select Students</label>
                    <div class="student-selector">
                        <?php $students_list->data_seek(0);
                        while($s = $students_list->fetch_assoc()): ?>
                            <label class="student-option" onclick="toggleStudent(this)">
                                <input type="checkbox" name="stud_ids[]" value="<?php echo $s['Stud_ID']; ?>" data-fee="<?php echo $s['Monthly_Fee']; ?>" class="student-checkbox" style="display:none;">
                                <i class="fas fa-user"></i><br>
                                <span><?php echo $s['Name']; ?></span>
                            </label>
                        <?php endwhile; ?>
                    </div>

                    <div style="display: flex; gap: 25px; margin-bottom: 15px;"> <div style="flex: 1;">
                            <label style="display: block; margin-bottom: 5px;">Months</label>
                            <input type="number" name="months_paid" id="months_paid" value="1" min="1" 
                                oninput="calculateTotal()" 
                                style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px;">
                        </div>
                        <div style="flex: 2;">
                            <label style="display: block; margin-bottom: 5px;">Amount (RM)</label>
                            <input type="number" step="0.01" name="amount" id="total_amount" readonly 
                                style="width:100%; padding:10px; background:#f8fafc; border:1px solid #ddd; border-radius:8px; font-weight:bold;">
                        </div>
                    </div>

                    <label style="margin-top:15px; display:block;">Payment Method</label>
                    <select name="method" style="width:100%; padding:12px; margin-bottom:15px; border-radius:8px; border:1px solid #ddd;">
                        <option value="Online Transfer">Online Transfer</option>
                        <option value="TNG eWallet">TNG eWallet</option>
                    </select>

                    <label>Upload Receipt</label>
                    <input type="file" name="receipt" required style="margin-bottom:15px; display:block;">

                    <button type="submit" name="submit_payment" class="btn-submit">Confirm RM <span id="btn_amt">0.00</span> Payment</button>
                </form>
            </div>
        </div>

        <div class="history-container">
            <div class="card">
                <h3><i class="fas fa-history"></i> Transaction History</h3>
                <table style="width:100%; border-collapse:collapse; margin-top:10px;">
                    <thead>
                        <tr style="text-align:left; color:#64748b; font-size:0.8rem; background:#f8fafc;">
                            <th style="padding:12px;">DATE</th>
                            <th>STUDENTS</th>
                            <th>AMOUNT</th>
                            <th>METHOD</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $history->data_seek(0);
                        if($history->num_rows > 0):
                            while($row = $history->fetch_assoc()): ?>
                            <tr style="border-top:1px solid #eee;">
                                <td style="padding:12px 0;"><?php echo date("d M Y", strtotime($row['Date'])); ?></td>
                                <td style="font-size:0.8rem; color:#64748b;"><?php echo $row['Stud_ID']; ?></td>
                                <td style="font-weight:bold;">RM <?php echo number_format($row['Amount'], 2); ?></td>
                                <td><?php echo $row['Method']; ?></td>
                                <td><span class="status-pill status-<?php echo $row['Status']; ?>"><?php echo $row['Status']; ?></span></td>
                            </tr>
                            <?php endwhile; 
                        else: ?>
                            <tr><td colspan="5" style="text-align:center; padding:20px; color:#94a3b8;">No transaction history found.</td></tr>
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
    let base = 0;
    const months = document.getElementById('months_paid').value || 1;
    document.querySelectorAll('.student-checkbox:checked').forEach(cb => {
        base += parseFloat(cb.getAttribute('data-fee'));
    });
    const total = base * months;
    document.getElementById('total_amount').value = total.toFixed(2);
    document.getElementById('btn_amt').innerText = total.toFixed(2);
}
calculateTotal();
</script>
</body>
</html>