<?php
session_start();
include('connection.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Check if the request is sent via POST method

    // Retrieve the category name from the POST data
    $categoryName = $_POST['categoryName'];

    // Prepare and execute SQL statement to insert the new category
    $stmt = $pdo->prepare("INSERT INTO categories (category_name) VALUES (?)");
    $stmt->execute([$categoryName]);

    // Return a success message (optional)
    echo "Category added successfully!";
} else {
    // Redirect to an error page or display an error message
    echo "Error: Invalid request!";
}
?>