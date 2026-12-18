<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "she_bakes";
$port = 3306;

$conn = mysqli_connect($host, $user, $pass, $db, $port);

if (!$conn) {
    die("Database Connection Failed: " . mysqli_connect_error());
}
?>