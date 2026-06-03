<?php
// Connect to database
$dsn = "mysql:host=localhost; dbname=urban_garden24;charset=utf8mb4";
$dbusername = "root";
$dbpassword = "";

// Try to connect to database
try {
    $pdo = new PDO($dsn, $dbusername, $dbpassword);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // Throw error;
    die("Connection failed" . $e->getMessage());
}
