<?php
session_start();
include('connection.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Check if the request is sent via POST method

    // Retrieve the category ID from the POST data
    $category_id = $_POST['category_id'];

    // Prepare and execute SQL statement to delete the category
    $stmt = $pdo->prepare("DELETE FROM categories WHERE category_id = ?");
    $stmt->execute([$category_id]);

    // Redirect back to the admin page after deletion
    echo "<script>window.location.href = 'admin.php';</script>";
    exit();
} else {
    // Redirect to an error page or display an error message
    echo "<script>window.location.href = 'admin.php';</script>";
    exit();
}
?>