<?php
session_start();
include('connection.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Check if the form is submitted via POST method

    // Retrieve order ID and new status from the form
    $order_id = $_POST['order_id'];
    $new_status = $_POST['change_status'];

    // Prepare and execute SQL statement to update the order status
    $stmt = $pdo->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
    $stmt->execute([$new_status, $order_id]);

    // Redirect back to the admin page after updating the status
    header("Location: admin.php");
    exit();
} else {
    // Redirect to admin page if accessed directly without POST request
    header("Location: admin.php");
    exit();
}
?>