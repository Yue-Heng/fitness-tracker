<?php
include "db_connect.php";

$username = $_POST['username'];
$password = $_POST['password'];

$sql = "SELECT * FROM user WHERE Username='$username' AND Password='$password'";
$result = mysqli_query($conn,$sql);

if(mysqli_num_rows($result) > 0){
    header("Location: User/main.html");
    exit();
}
else {
    $sql = "SELECT * FROM staff WHERE Username='$username' AND Password='$password'";
    $result = mysqli_query($conn,$sql);

        if(mysqli_num_rows($result) > 0){
            header("Location: Staff/main.html");
        exit();
        }
        else {
            header("Location: login.html?error=1");
        exit();
}
}
?>