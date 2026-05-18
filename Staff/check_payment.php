<?php
session_start();
// Check if the user is logged in as staff/admin
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

require '../lang.php';
include('../db_connect.php');

$message = "";

// --- 1. HANDLE STATUS UPDATE (FIXED FOR MULTIPLE STUDENTS) ---
if (isset($_GET['approve_id'])) {
    $payment_id = intval($_GET['approve_id']);
    
    $conn->begin_transaction();

    try {
        // 1. Update the Payment record status to 'Paid' (or 'Approved' based on your CSS)
        $stmt1 = $conn->prepare("UPDATE payment SET Status = 'Approved' WHERE Payment_ID = ?");
        $stmt1->bind_param("i", $payment_id);
        $stmt1->execute();

        // 2. Fetch IDs and Month from the payment record
        $res = $conn->query("SELECT Stud_ID, Month_Year FROM payment WHERE Payment_ID = $payment_id");
        if ($p_row = $res->fetch_assoc()) {
            $stud_id_string = $p_row['Stud_ID']; // e.g., "1,3,4"
            $month_year = $p_row['Month_Year'];

            // 3. CORRECTED UPDATE: Use FIND_IN_SET correctly
            // The column name (Stud_ID) must be the FIRST argument
            // The variable string ($stud_id_string) must be the SECOND argument
            $sql_billing = "UPDATE billing SET Status = 'Paid' 
                            WHERE FIND_IN_SET(Stud_ID, ?) AND Month_Year = ?";
            $stmt2 = $conn->prepare($sql_billing);
            $stmt2->bind_param("ss", $stud_id_string, $month_year);
            $stmt2->execute();

            // 4. ALSO UPDATE the main student table if you use 'Monthly_Status' there
            $sql_student = "UPDATE student SET Monthly_Status = 'Paid' WHERE FIND_IN_SET(Stud_ID, ?)";
            $stmt3 = $conn->prepare($sql_student);
            $stmt3->bind_param("s", $stud_id_string);
            $stmt3->execute();
        }
        
        $conn->commit();
        $message = "<div class='alert success'>Payment approved. All linked students are now marked as Paid.</div>";
    } catch (Exception $e) {
        $conn->rollback();
        $message = "<div class='alert error'>Update failed: " . $e->getMessage() . "</div>";
    }
}

// --- 2. NAVIGATION & DATE LOGIC ---
$view_month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$view_year  = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

$month_name = date("F", mktime(0, 0, 0, $view_month, 10));

// Generate a list of months for the dropdown
$months = [
    1 => "January", 2 => "February", 3 => "March", 4 => "April", 
    5 => "May", 6 => "June", 7 => "July", 8 => "August", 
    9 => "September", 10 => "October", 11 => "November", 12 => "December"
];

// --- 3. FETCH UNPAID STUDENTS ---
// Only shows students who are currently marked 'Unpaid'
$sql_unpaid = "SELECT s.Stud_ID, s.Name, s.Monthly_Status, p.Full_Name AS Parent_Name, p.Phone_Number 
               FROM student s
               LEFT JOIN parent p ON s.Parent_ID = p.Parent_ID
               WHERE s.Monthly_Status = 'Unpaid'
               ORDER BY s.Name ASC";
$result_unpaid = $conn->query($sql_unpaid);

// --- 4. FETCH PAYMENT HISTORY FOR SELECTED MONTH ---
// Includes both Pending and Approved payments
$sql_history = "SELECT py.*, p.Full_Name AS Parent_Name
                FROM payment py
                LEFT JOIN parent p ON py.Parent_ID = p.Parent_ID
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
    <title><?php echo $text['ptrack'];  ?></title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="staff.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />
    <style>
        .month-nav { display: flex; justify-content: space-between; align-items: center; background: #fff; padding: 20px; border-radius: 12px; margin-bottom: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .nav-btn { text-decoration: none; padding: 10px 20px; background: #f1f5f9; color: #475569; border-radius: 8px; font-weight: bold; transition: 0.3s; }
        .nav-btn:hover { background: #e2e8f0; }
        
        .status-badge { padding: 6px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: bold; text-transform: uppercase; }
        .status-Unpaid { background: #fee2e2; color: #dc2626; }
        .status-Pending { background: #fef3c7; color: #92400e; }
        .status-Approved { background: #dcfce7; color: #166534; }

        .btn-approve { background: #10b981; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 0.8rem; font-weight: bold; }
        .btn-view { background: #64748b; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 0.8rem; }
        
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: bold; }
        .success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
    </style>
</head>
<body>

<?php include 'sidebar.php'; ?>

<div class="header">
    <div class="header-left">
        <button class="open-btn" onclick="w3_open()">☰</button>
        <a href="main.php" class="home-link">
        <span class="material-symbols-outlined"><?php echo $text['home'];  ?></span>
    </a>
        <h1><?php echo $text['pmanage'];  ?></h1>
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
    <?php echo $message; ?>

    <div class="month-nav">
    <div style="display: flex; gap: 10px; align-items: center;">
        <i class="fas fa-calendar-alt" style="color: #64748b; font-size: 1.2rem;"></i>
        
        <select id="select_month" class="nav-btn" style="border: 1px solid #e2e8f0; cursor: pointer;">
            <?php foreach ($months as $num => $name): ?>
                <option value="<?php echo $num; ?>" <?php if($view_month == $num) echo 'selected'; ?>>
                    <?php echo $name; ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select id="select_year" class="nav-btn" style="border: 1px solid #e2e8f0; cursor: pointer;">
            <?php 
                $currentYear = (int)date('Y');
                for($y = $currentYear - 2; $y <= $currentYear + 1; $y++): 
            ?>
                <option value="<?php echo $y; ?>" <?php if($view_year == $y) echo 'selected'; ?>>
                    <?php echo $y; ?>
                </option>
            <?php endfor; ?>
        </select>
    </div>

    <h2 style="margin:0; color: #1e293b;"><?php echo "$month_name $view_year"; ?></h2>
    
    <button type="button" onclick="updateView()" class="btn-approve" style="padding: 10px 20px;">
        <?php echo $text['go'];  ?> <i class="fas fa-sync-alt"></i>
    </button>
</div>

    <div class="card" style="margin-bottom: 30px;">
        <h3><i class="fas fa-exclamation-circle" style="color: #ef4444;"></i><?php echo $text['curr_unpaid'];  ?></h3>
        <table class="details-table" style="width:100%; border-collapse: collapse;">
            <thead>
                <tr style="text-align:left; background: #f8fafc; color: #64748b;">
                    <th style="padding: 15px;"><?php echo $text['student'];  ?></th>
                    <th><?php echo $text['parent'];  ?></th>
                    <th><?php echo $text['contact'];  ?></th>
                    <th><?php echo $text['status'];  ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result_unpaid->num_rows > 0): ?>
                    <?php while($row = $result_unpaid->fetch_assoc()): ?>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 15px;"><strong><?php echo htmlspecialchars($row['Name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['Parent_Name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($row['Phone_Number'] ?? 'N/A'); ?></td>
                            <td><span class="status-badge status-Unpaid"><?php echo $text['unpaid'];  ?></span></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" style="text-align:center; padding:30px; color: #64748b;"><?php echo $text['clear_pay'];  ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h3><i class="fas fa-file-invoice-dollar" style="color: #10b981;"></i> <?php echo $text['pay_subm'];  ?></h3>
        <table class="details-table" style="width:100%; border-collapse: collapse;">
            <thead>
                <tr style="text-align:left; background: #f8fafc; color: #64748b;">
                    <th style="padding: 15px;"><?php echo $text['date'];  ?></th>
                    <th><?php echo $text['p/s_id'];  ?></th>
                    <th><?php echo $text['amount'];  ?></th>
                    <th><?php echo $text['action'];  ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result_history->num_rows > 0): ?>
                    <?php while($row = $result_history->fetch_assoc()): ?>
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 15px;"><?php echo date("d M Y", strtotime($row['Date'])); ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($row['Parent_Name'] ?? 'Unknown'); ?></strong><br>
                                <small style="color:#64748b;">IDs: <?php echo $row['Stud_ID']; ?></small>
                            </td>
                            <td><strong>RM <?php echo number_format($row['Amount'], 2); ?></strong></td>
                            <td style="white-space: nowrap; width: 150px;"> <?php if($row['Status'] == 'Pending'): ?>
                                    <a href="?approve_id=<?php echo $row['Payment_ID']; ?>&month=<?php echo $view_month; ?>&year=<?php echo $view_year; ?>" 
                                    class="btn-approve" 
                                    onclick="return confirm('Confirm receipt of RM <?php echo $row['Amount']; ?>?')">
                                    <i class="fas fa-check"></i> <?php echo $text['approve'];  ?>
                                    </a>
                                <?php else: ?>
                                    <span class="status-badge status-Approved"><?php echo $text['approved'];  ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align:center; padding:30px; color: #64748b;"><?php echo $text['no_paym'];  ?>.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    function updateView() {
    const month = document.getElementById('select_month').value;
    const year = document.getElementById('select_year').value;
    // Redirect to the same page with new parameters
    window.location.href = `check_payment.php?month=${month}&year=${year}`;
}

// Optional: If you want it to update automatically when the dropdown changes
document.getElementById('select_month').addEventListener('change', updateView);
document.getElementById('select_year').addEventListener('change', updateView);

function changeLang(l) { window.location.href = 'check_payment.php?lang=' + l; }
function w3_open() { document.getElementById("mySidebar").classList.add("active"); }
</script>
</body>
</html>