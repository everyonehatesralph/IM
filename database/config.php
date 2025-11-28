<?php

$host = "localhost";
$port = 3307; // adjust if your MySQL uses a non-default port
$user = "root";
$password = "";
$database = "users_db";

$conn = new mysqli($host, $user, $password, $database, $port);

if ($conn->connect_error) {
    error_log('Database connection failed: ' . $conn->connect_error);
    die('Database connection failed. Check server logs.');
}

?>