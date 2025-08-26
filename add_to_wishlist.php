<?php
// add_to_wishlist.php

// Start session to get user_id
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'connection.php';

// Prepare a JSON response
header('Content-Type: application/json');
$response = ['success' => false, 'message' => 'An error occurred.'];

// --- Step 1: Check if the user is logged in ---
if (!isset($_SESSION['user_id'])) {
    $response['isLoggedIn'] = false;
    $response['message'] = 'User not logged in.';
    echo json_encode($response);
    exit();
}

// --- Step 2: Get and validate input ---
$user_id = $_SESSION['user_id'];
$product_id = $_POST['product_id'] ?? null;

if (empty($product_id)) {
    $response['message'] = 'Product ID is missing.';
    echo json_encode($response);
    exit();
}


try {
    // --- Step 3: Check if the item is already in the wishlist ---
    $check_stmt = $pdo->prepare("SELECT wishlist_id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $check_stmt->execute([$user_id, $product_id]);
    $existing_item = $check_stmt->fetch();

    if ($existing_item) {
        // --- Item EXISTS, so REMOVE it ---
        $delete_stmt = $pdo->prepare("DELETE FROM wishlist WHERE wishlist_id = ?");
        $delete_stmt->execute([$existing_item['wishlist_id']]);
        
        $response['success'] = true;
        $response['action'] = 'removed'; // Tell the frontend it was removed
        $response['message'] = 'Removed from wishlist.';

    } else {
        // --- Item does NOT exist, so ADD it ---
        $insert_stmt = $pdo->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
        $insert_stmt->execute([$user_id, $product_id]);

        $response['success'] = true;
        $response['action'] = 'added'; // Tell the frontend it was added
        $response['message'] = 'Added to wishlist.';
    }

} catch (PDOException $e) {
    // For debugging: error_log($e->getMessage());
    $response['message'] = 'Database error.';
}


// --- Step 4: Send the final JSON response ---
echo json_encode($response);

?>