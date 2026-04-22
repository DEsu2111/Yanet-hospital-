<?php
$host = 'localhost';
$dbname = 'health_desu';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    file_put_contents('debug.log', "DB Connection Successful\n", FILE_APPEND);
} catch (PDOException $e) {
    file_put_contents('debug.log', "DB Connection Error: " . $e->getMessage() . "\n", FILE_APPEND);
    die("Connection failed: " . $e->getMessage());
}
