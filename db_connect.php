<?php

$host = "localhost";
$user = "root";
$password = "";
$database = "wellness_fitness_tracker_app";

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

?>