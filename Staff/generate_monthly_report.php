<?php
include('../db_connect.php');

// 1. Determine the month and year to report (The previous month)
$report_month = date('n', strtotime('last month'));
$report_year  = date('Y', strtotime('last month'));
$report_name  = date('F Y', strtotime('last month'));

// 2. Calculate Total Revenue from Approved payments
$stmt = $conn->prepare("SELECT SUM(Amount) as total_revenue, COUNT(Payment_ID) as transaction_count 
                        FROM payment 
                        WHERE Status = 'Approved' 
                        AND MONTH(Date) = ? 
                        AND YEAR(Date) = ?");
$stmt->bind_param("ii", $report_month, $report_year);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

$total_revenue = $data['total_revenue'] ?? 0.00;
$total_tx = $data['transaction_count'] ?? 0;

// 3. Save to a reports table (Ensure you create this table in MySQL first)
/*
CREATE TABLE reports (
    Report_ID INT AUTO_INCREMENT PRIMARY KEY,
    Month_Year VARCHAR(50),
    Total_Revenue DECIMAL(10,2),
    Total_Transactions INT,
    Generated_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
*/
$stmt_insert = $conn->prepare("INSERT INTO reports (Month_Year, Total_Revenue, Total_Transactions) VALUES (?, ?, ?)");
$stmt_insert->bind_param("sdi", $report_name, $total_revenue, $total_tx);

if ($stmt_insert->execute()) {
    echo "Monthly report for $report_name generated successfully.";
} else {
    echo "Error generating report: " . $conn->error;
}
?>