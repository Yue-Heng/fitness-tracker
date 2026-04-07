<?php
include('../db_connect.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST['class_id'];
    $name = $_POST['class_name'];
    $details = $_POST['class_details'];
    $date = $_POST['date'];
    $status = $_POST['status'];

    // Update all fields
    $sql = "UPDATE class SET class_name = ?, class_details = ?, Date = ?, Status = ? WHERE Class_ID = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssi", $name, $details, $date, $status, $id);

    if ($stmt->execute()) {
        echo "<script>
                alert('Class updated successfully!');
                window.location.href='schedule.php';
              </script>";
    } else {
        echo "Error updating record: " . $conn->error;
    }
}
?>