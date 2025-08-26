<?php
session_start();
require "connection.php";

// Set header to return JSON
header('Content-Type: application/json');

// Security check
if (!isset($_SESSION["user_id"])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in.']);
    exit();
}

$user_id = $_SESSION["user_id"];

try {
    // The same robust query from cart.php
    $query = $pdo->prepare("
        SELECT 
            c.quantity,
            p.product_name,
            COALESCE(pv.stock_count, 0) AS stock_count
        FROM cart c
        LEFT JOIN products p ON c.product_id = p.product_id
        LEFT JOIN productvariants pv 
            ON pv.product_id = c.product_id 
            AND pv.color = c.color 
            AND pv.size = c.size
        WHERE c.user_id = :user_id
    ");
    $query->execute(['user_id' => $user_id]);
    $cartItems = $query->fetchAll(PDO::FETCH_ASSOC);

    if (empty($cartItems)) {
        echo json_encode(['success' => false, 'message' => 'Your cart is empty.']);
        exit();
    }

    // --- The Core Validation Logic ---
    foreach ($cartItems as $item) {
        // If the quantity in cart is greater than the actual stock available...
        if ((int)$item['quantity'] > (int)$item['stock_count']) {
            // ...the validation fails.
            $errorMessage = 'The quantity for "' . htmlspecialchars($item['product_name']) . '" exceeds the available stock (' . $item['stock_count'] . '). Please update your cart.';
            
            echo json_encode([
                'success' => false,
                'message' => $errorMessage
            ]);
            exit(); // Stop checking on the first error found
        }
    }

    // If the loop completes without finding any errors, the cart is valid.
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    // Return a server error message
    echo json_encode([
        'success' => false, 
        'message' => 'A server error occurred while validating your cart. Please try again later.'
    ]);
}