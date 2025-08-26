<?php
$host = 'localhost'; // Database host (e.g., localhost)
$dbname = 'u753025310_lookkool'; // Database name
$username = 'u753025310_lookkool'; // Database username
$password = 'Navaneethng07#'; // Database password

try {
    // Create a new PDO instance to establish a database connection
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);

    // Set PDO error mode to throw exceptions
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

   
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

