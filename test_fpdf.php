<?php
$host = 'localhost';
$db_name = 'health_desu';
$db_user = 'root';
$db_pass = '';
try {
    $conn = new PDO("mysql:host=$host;dbname=$db_name", $db_user, $db_pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "Connection successful!";
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
