<?php
include('../db_connect.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $class_id = intval($_POST['class_id']);
    $class_name = $_POST['class_name'];
    $class_details = $_POST['class_details'];
    $date = $_POST['date'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $status = $_POST['status'];
    $level = $_POST['level']; 

    // Update the main class table
    $stmt = $conn->prepare("UPDATE class SET class_name=?, class_details=?, Date=?, start_time=?, end_time=?, Status=?, Level=? WHERE Class_ID=?");
    $stmt->bind_param("sssssssi", $class_name, $class_details, $date, $start_time, $end_time, $status, $level, $class_id);
    
    if ($stmt->execute()) {
        // --- Logic for updating coaches (class_coaches table) ---
        // 1. Delete old assignments
        $del = $conn->prepare("DELETE FROM class_coaches WHERE Class_ID = ?");
        $del->bind_param("i", $class_id);
        $del->execute();

        // 2. Insert new assignments
        if (!empty($_POST['instructor_ids'])) {
            foreach ($_POST['instructor_ids'] as $coach_id) {
                $ins = $conn->prepare("INSERT INTO class_coaches (Class_ID, Staff_ID) VALUES (?, ?)");
                $ins->bind_param("ii", $class_id, $coach_id);
                $ins->execute();
            }
        }
        
        $log_action = "Updated class details for: " . $class_name . " (ID: #" . $class_id . ")";
        $log_stmt = $conn->prepare("INSERT INTO audit_logs (Staff_ID, Action) VALUES (?, ?)");
        // Note: ensure $_SESSION['full_name'] is available or fetch it from DB
        $log_stmt->bind_param("ss", $_SESSION['full_name'], $log_action);
        $log_stmt->execute();

        echo "<script>alert('Update successful'); window.location.href='schedule.php';</script>";
    } else {
        echo "Error updating record: " . $conn->error;
    }
}
?>