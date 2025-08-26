<?php
// addToCart.php

session_start();
header('Content-Type: application/json');

require 'connection.php';

// This check acts as a server-side security layer.
// If the user's session doesn't exist, we stop execution immediately.
if (!isset($_SESSION['user_id'])) {
    http_response_code(401); // 401 Unauthorized
    echo json_encode(['success' => false, 'message' => 'Authentication required. Please log in.']);
    exit;
}

// --- If the script reaches this point, the user is confirmed to be logged in ---

// BUG FIX: The variable definitions and validation must happen BEFORE the stock check.

// 1. Get and sanitize input from the POST request
$user_id = $_SESSION['user_id'];
$product_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
$color = $_POST['color'] ?? null;
$size = $_POST['size'] ?? null;
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

// 2. Basic validation: ensure all required fields are present and valid
if (!$product_id || !$color || !$size || !$quantity || $quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product data provided.']);
    exit;
}

try {
    // 3. Server-side stock validation (Now in the correct logical order)
    $stmt = $pdo->prepare("SELECT stock_count FROM productvariants WHERE product_id = ? AND color = ? AND size = ?");
    $stmt->execute([$product_id, $color, $size]);
    
    // fetchColumn() returns the value of the first column, or false if no row is found.
    $stock_count = $stmt->fetchColumn();

    // Check if the variant exists (stock_count is not false) and has enough stock
    if ($stock_count === false || $stock_count < $quantity) {
        // If not, send a failure message and stop the script
        echo json_encode(['success' => false, 'message' => 'Sorry, this item is out of stock or not available in the requested quantity.']);
        exit();
    }

    // 4. If stock is available, proceed to check the cart and add/update the item.
    // Check if the product already exists in the cart for this user
    $checkStmt = $pdo->prepare("
        SELECT cart_id, quantity 
        FROM cart 
        WHERE user_id = :user_id 
        AND product_id = :product_id 
        AND color = :color 
        AND size = :size
    ");

    $checkStmt->execute([
        'user_id' => $user_id,
        'product_id' => $product_id,
        'color' => $color,
        'size' => $size
    ]);

    $existingCartItem = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if ($existingCartItem) {
        // If product exists, update the quantity
        $newQuantity = $existingCartItem['quantity'] + $quantity;

        // An additional check to ensure the new total quantity in the cart doesn't exceed stock
        if ($newQuantity > $stock_count) {
             echo json_encode(['success' => false, 'message' => 'Cannot add to cart. The total quantity would exceed available stock.']);
             exit();
        }

        $updateStmt = $pdo->prepare("
            UPDATE cart 
            SET quantity = :quantity 
            WHERE cart_id = :cart_id
        ");

        $updateStmt->execute([
            'quantity' => $newQuantity,
            'cart_id' => $existingCartItem['cart_id']
        ]);

        if ($updateStmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Product quantity updated in cart!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update cart.']);
        }
    } else {
        // If product doesn't exist, insert a new row
        $insertStmt = $pdo->prepare("
            INSERT INTO cart (user_id, product_id, color, size, quantity) 
            VALUES (:user_id, :product_id, :color, :size, :quantity)
        ");

        $insertStmt->execute([
            'user_id' => $user_id,
            'product_id' => $product_id,
            'color' => $color,
            'size' => $size,
            'quantity' => $quantity
        ]);

        if ($insertStmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Product added to cart!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to add product to cart.']);
        }
    }
} catch (PDOException $e) {
    error_log('Add to cart error: ' . $e->getMessage()); // Log the detailed error for you
    echo json_encode(['success' => false, 'message' => 'A database error occurred.']); // Show a generic message to the user
}
?>