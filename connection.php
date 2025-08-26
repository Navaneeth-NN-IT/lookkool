<?php
// connection.php

$host = 'localhost'; // Database host (e.g., localhost)
$dbname = 'u791311696_lookkool'; // Database name
$username = 'root'; // Database username
$password = ''; 

try {

    date_default_timezone_set('Asia/Kolkata');

 
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);

    // Set PDO error mode to throw exceptions
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // ================== STEP 2: SET THE DATABASE SESSION TIMEZONE ==================
    // This is the CRUCIAL fix. It tells MySQL to use IST (+05:30) for this connection.
    // All queries using NOW() will now return the correct Indian time.
    $pdo->exec("SET time_zone = '+05:30'");

} catch (PDOException $e) {
    // If an exception (error) occurs during connection, catch and handle it
    echo "Database connection failed: " . $e->getMessage();
    echo "<br>";
    echo "Connection parameters:";
    echo "<br>";
    echo "Host: $host";
    echo "<br>";
    echo "Database name: $dbname";
    echo "<br>";
    echo "Username: $username";
    echo "<br>";
    // Include a detailed error trace for debugging
    echo "Error trace:";
    echo "<pre>";
    var_dump($e);
    echo "</pre>";
    // Terminate script execution upon connection failure
    die();
}

// Your entire application now uses $pdo and is correctly configured for IST.
?>