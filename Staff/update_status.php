<?php
$conn = mysqli_connect("localhost","root","","wellness_fitness_tracker_app");

if(isset($_POST['status'])){

    foreach($_POST['status'] as $id => $status){

        $sql = "UPDATE class 
                SET Status='$status' 
                WHERE Class_ID='$id'";

        mysqli_query($conn, $sql);
    }

    echo "<script>
            alert('Status updated successfully!');
            window.location.href='schedule.php';
          </script>";
}
?>