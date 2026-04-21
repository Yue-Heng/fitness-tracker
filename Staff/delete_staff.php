<?php
session_start();
include '../db_connect.php';

/* Security check: If user not logged in → stop */
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

/* 1. Check if ID is provided in the URL */
/* 1. Check if ID is provided in the URL */
if (isset($_GET['id'])) {
    $staff_id = mysqli_real_escape_string($conn, $_GET['id']);

    // --- NEW: Fetch name before deletion for the log ---
    $res = mysqli_query($conn, "SELECT Full_name FROM staff WHERE Staff_ID = '$staff_id'");
    $staff_node = mysqli_fetch_assoc($res);
    $deleted_name = $staff_node['Full_name'] ?? "Unknown";

    /* 2. Execute the DELETE query */
    $sql = "DELETE FROM staff WHERE Staff_ID = '$staff_id'";

    if (mysqli_query($conn, $sql)) {
        // --- AUDIT LOG START ---
        $log_action = "Deleted staff member: " . $deleted_name . " (ID: #" . $staff_id . ")";
        $log_stmt = $conn->prepare("INSERT INTO audit_logs (Staff_ID, Action) VALUES (?, ?)");
        $log_stmt->bind_param("ss", $_SESSION['full_name'], $log_action);
        $log_stmt->execute();

        header("Location: staff.php?msg=deleted");
        exit();
    }

    if (mysqli_query($conn, $sql)) {
        /* 3. Redirect back to the staff list with a success message */
        header("Location: staff.php?msg=deleted");
        exit();
    } else {
        /* Handle errors (e.g., foreign key constraints) */
        echo "Error deleting record: " . mysqli_error($conn);
    }
} else {
    /* If no ID was sent, just go back to the list */
    header("Location: staff.php");
    exit();
}
?>