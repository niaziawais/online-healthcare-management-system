<?php
// config.php
$host = "localhost";
$user = "root";       // XAMPP default user
$pass = "";           // XAMPP default password (empty)
$db   = "sourcecodester_healthcaredb";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8");
?>
