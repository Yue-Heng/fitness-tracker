<?php
session_start();
include '../db_connect.php';
require '../lang.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$parent_id = $_SESSION['user_id'];
$amount = $_POST['amount'] ?? 0;
$method = $_POST['method'] ?? 'Online Transfer';
$months_paid = $_POST['months_paid'] ?? 1;

// --- 1. SAFELY HANDLE STUDENT IDS ---
$raw_stud_ids = $_POST['stud_ids'] ?? [];

if (is_array($raw_stud_ids)) {
    // Coming from payment.php (Array format)
    $selected_students = $raw_stud_ids;
    $stud_ids_string = implode(',', $selected_students);
} else {
    // Coming from the hidden input in this file (String format "1,3,4,6")
    $stud_ids_string = $raw_stud_ids;
    // Explode turns the string back into an array so array_map can use it
    $selected_students = !empty($stud_ids_string) ? explode(',', $stud_ids_string) : [];
}

// --- 2. FETCH NAMES FOR DISPLAY ---
$student_names = [];
if (!empty($selected_students)) {
    // Now array_map will work because $selected_students is guaranteed to be an array
    $clean_ids = array_map('intval', $selected_students);
    $ids_for_query = implode(',', $clean_ids);
    
    $res = $conn->query("SELECT Name FROM student WHERE Stud_ID IN ($ids_for_query)");
    while($row = $res->fetch_assoc()) { 
        $student_names[] = $row['Name']; 
    }
}

$current_month_year = date("F Y");

// --- 3. DATABASE INSERTION ---
if (isset($_POST['confirm_payment'])) {
    $stmt = $conn->prepare("INSERT INTO payment (Parent_ID, Stud_ID, Month_Year, Amount, Method, Status, Date) VALUES (?, ?, ?, ?, ?, 'Pending', NOW())");
    $stmt->bind_param("issds", $parent_id, $stud_ids_string, $current_month_year, $amount, $method);
    
    if ($stmt->execute()) {
        header("Location: payment.php?status=success");
        exit();
    } else {
        echo "Error: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $text['confpaym']; ?></title>
    <link rel="stylesheet" href="../main.css">
    <link rel="stylesheet" href="user.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="content-container">
        <div class="card" style="max-width: 600px; margin: 40px auto; text-align: center;">
            <i class="fas fa-university" style="font-size: 3rem; color: #2563eb; margin-bottom: 20px;"></i>
            <h2><?php echo $text['payinst']; ?></h2>
            <p><?php echo $text['transfer']; ?>:</p>
            
            <div style="background: #f8fafc; padding: 20px; border-radius: 12px; margin: 20px 0; text-align: left; border: 1px solid #e2e8f0;">
                <strong><?php echo $text['bank']; ?>:</strong> Maybank<br>
                <strong><?php echo $text['accname']; ?>:</strong> Wellness Fitness Center<br>
                <strong><?php echo $text['accnum']; ?>:</strong> 1234-5678-9012<br>
                <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 10px 0;">
                <strong><?php echo $text['totalam']; ?>:</strong> <span style="font-size: 1.2rem; color: #ef4444; font-weight: bold;">RM <?php echo number_format($amount, 2); ?></span><br>
                <strong><?php echo $text['forstud']; ?>:</strong> <?php echo implode(', ', $student_names); ?><br>
                <strong><?php echo $text['period']; ?>:</strong> <?php echo "$months_paid Month(s) - $current_month_year"; ?>
            </div>

            <form action="" method="POST">
                <input type="hidden" name="amount" value="<?php echo $amount; ?>">
                <input type="hidden" name="method" value="<?php echo $method; ?>">
                <input type="hidden" name="stud_ids" value="<?php echo $stud_ids_string; ?>">
                <input type="hidden" name="months_paid" value="<?php echo $months_paid; ?>"> <button type="submit" name="confirm_payment" class="btn-submit" style="background: #2563eb;">
                    <?php echo $text['confnnotify']; ?>
                </button>
                <a href="payment.php" style="display: block; margin-top: 15px; color: #64748b; text-decoration: none;"><?php echo $text['cannback']; ?></a>
            </form>
        </div>
    </div>
</body>
</html>