<?php
session_start();
require 'connection.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'User is not logged in'
    ]);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $query = $pdo->prepare("
        SELECT 
            SUM(c.quantity) AS total_items,
            SUM(c.quantity * p.base_price) AS total_price
        FROM cart c
        JOIN products p ON c.product_id = p.product_id
        WHERE c.user_id = :user_id
    ");
    $query->execute(['user_id' => $user_id]);
    $cartSummary = $query->fetch(PDO::FETCH_ASSOC);

    if ($cartSummary) {
        echo json_encode([
            'success' => true,
            'totalItems' => $cartSummary['total_items'] ?? 0,
            'totalPrice' => $cartSummary['total_price'] ?? 0
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to fetch cart summary']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
