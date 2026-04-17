<?php
include('../db_connect.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST['class_id'];
    $name = $_POST['class_name'];
    $details = $_POST['class_details'];
    $level = $_POST['level']; // New
    $capacity = $_POST['capacity']; // New
    $date = $_POST['date'];
    $stime = $_POST['start_time'];
    $etime = $_POST['end_time'];
    $status = $_POST['status'];
    
    // Array of coach IDs from checkboxes
    $selected_coaches = isset($_POST['instructor_ids']) ? $_POST['instructor_ids'] : [];

    // 1. Update the 'class' table including Level and Capacity
    $sql = "UPDATE class SET class_name=?, class_details=?, Level=?, Capacity=?, Date=?, start_time=?, end_time=?, Status=? WHERE Class_ID=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssissssi", $name, $details, $level, $capacity, $date, $stime, $etime, $status, $id);

    if ($stmt->execute()) {
        
        // 2. Update Coaches in the bridge table
        // First, remove old assignments for this class
        $delete_coaches = $conn->prepare("DELETE FROM class_coaches WHERE Class_ID = ?");
        $delete_coaches->bind_param("i", $id);
        $delete_coaches->execute();

        // Second, insert the new selection
        if (!empty($selected_coaches)) {
            $bridge_sql = "INSERT INTO class_coaches (Class_ID, Staff_ID) VALUES (?, ?)";
            $bridge_stmt = $conn->prepare($bridge_sql);
            foreach ($selected_coaches as $coach_id) {
                $bridge_stmt->bind_param("ii", $id, $coach_id);
                $bridge_stmt->execute();
            }
        }

        echo "<script>
                alert('Class and coach assignments updated successfully!');
                window.location.href='schedule.php';
              </script>";
    } else {
        echo "Error updating record: " . $conn->error;
    }
}
?>