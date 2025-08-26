<?php
session_start();
require 'connection.php'; // Database connection

// Check if cart_id is set in the POST request
if (isset($_POST['cart_id'])) {
    $cart_id = $_POST['cart_id'];

    try {
        // Prepare DELETE query to remove the item
        $query = $pdo->prepare("DELETE FROM cart WHERE cart_id = :cart_id");
        $query->bindParam(':cart_id', $cart_id, PDO::PARAM_INT);
        $query->execute();

        // Return a success response if the item was removed
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        // In case of error, return a failure response
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    // Return an error if no cart_id is provided
    echo json_encode(['success' => false, 'message' => 'No cart_id provided']);
}
