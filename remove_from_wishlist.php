<?php
// remove_from_wishlist.php

if (session_status() === PHP_SESSION_NONE) session_start();
include 'connection.php';

header('Content-Type: application/json');
$response = ['success' => false, 'message' => 'An error occurred.'];

if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'User not logged in.';
    echo json_encode($response);
    exit();
}

$user_id = $_SESSION['user_id'];
$product_id = $_POST['product_id'] ?? null;

if (!$product_id) {
    $response['message'] = 'Product ID missing.';
    echo json_encode($response);
    exit();
}

try {
    $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
    if ($stmt->execute([$user_id, $product_id])) {
        $response['success'] = true;
        $response['message'] = 'Item removed from wishlist.';
    } else {
        $response['message'] = 'Failed to remove item.';
    }
} catch (PDOException $e) {
    // For debugging: error_log($e->getMessage());
    $response['message'] = 'Database error.';
}

echo json_encode($response);
?>