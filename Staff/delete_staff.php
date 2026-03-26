<?php
session_start();
include '../db_connect.php';

/* Security check: If user not logged in → stop */
if (!isset($_SESSION['user'])) {
    header("Location: ../index.php");
    exit();
}

/* 1. Check if ID is provided in the URL */
if (isset($_GET['id'])) {
    $staff_id = mysqli_real_escape_string($conn, $_GET['id']);

    /* 2. Execute the DELETE query */
    // Using a prepared statement is safer for security
    $sql = "DELETE FROM staff WHERE Staff_ID = '$staff_id'";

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