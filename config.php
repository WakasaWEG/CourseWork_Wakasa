<?php
if (!session_id()) {
    session_start();
}

$host = "localhost";
$user = "root";
$pass = "";
$dbname = "cruise_booking_system";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Ошибка подключения к базе данных: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>
