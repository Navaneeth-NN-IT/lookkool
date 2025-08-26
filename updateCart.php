<?php
session_start();
require 'connection.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in.']);
    exit;
}

$cart_id = $_POST['cart_id'] ?? null;
$newSize = $_POST['size'] ?? null;
$newQuantity = $_POST['quantity'] ?? null;

try {
    if ($newSize) {
        $stmt = $pdo->prepare("UPDATE cart SET size = :size WHERE cart_id = :cart_id");
        $stmt->execute(['size' => $newSize, 'cart_id' => $cart_id]);
        echo json_encode(['success' => true, 'message' => 'Size updated successfully.']);
    } elseif ($newQuantity) {
        $stmt = $pdo->prepare("UPDATE cart SET quantity = :quantity WHERE cart_id = :cart_id");
        $stmt->execute(['quantity' => $newQuantity, 'cart_id' => $cart_id]);
        echo json_encode(['success' => true, 'message' => 'Quantity updated successfully.']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error updating cart: ' . $e->getMessage()]);
}
