<?php

// Use deployment env vars on Vercel, with local defaults for XAMPP/dev.
$servername = getenv('MYSQLHOST') ?: getenv('DB_HOST') ?: 'localhost';
$username = getenv('MYSQLUSER') ?: getenv('DB_USER') ?: 'root';
$password = getenv('MYSQLPASSWORD') ?: getenv('DB_PASSWORD') ?: '';
$dbname = getenv('MYSQLDATABASE') ?: getenv('DB_NAME') ?: 'traindb';
$port = (int) (getenv('MYSQLPORT') ?: getenv('DB_PORT') ?: 3306);

$conn = @new mysqli($servername, $username, $password, $dbname, $port);

if ($conn->connect_error) {
    http_response_code(500);
    die('Database connection failed. Check your Vercel environment variables.');
}

$conn->set_charset('utf8mb4');
?>
