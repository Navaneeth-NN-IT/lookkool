<?php
// 1. SETUP & SECURITY
// ----------------------------------------------------
require 'connection.php'; // Your database connection

// Set the response header to JSON
header('Content-Type: application/json');

// It's a good security practice to ensure this is a POST request.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

// TODO: Add an admin authentication check here.
// For example:
// session_start();
// if (!isset($_SESSION['admin_id'])) {
//     echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
//     exit;
// }


// 2. INPUT VALIDATION
// ----------------------------------------------------
if (!isset($_POST['product_id']) || !filter_var($_POST['product_id'], FILTER_VALIDATE_INT)) {
    echo json_encode(['success' => false, 'message' => 'Invalid or missing Product ID.']);
    exit;
}
$productId = (int)$_POST['product_id'];


// 3. DATABASE DELETION LOGIC (WITH TRANSACTION)
// ----------------------------------------------------
try {
    // Begin a transaction to ensure all or nothing is deleted
    $pdo->beginTransaction();

    // Step 1: Find all variant IDs associated with the product from your `productvariants` table.
    $stmt = $pdo->prepare("SELECT variant_id FROM productvariants WHERE product_id = ?");
    $stmt->execute([$productId]);
    $variantIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Step 2: If there are variants, delete all associated images from your `productimages` table.
    if (!empty($variantIds)) {
        // NOTE: This deletes the database records, not the physical files from your server.
        
        // We create placeholders (?,?,?) for the IN clause
        $placeholders = implode(',', array_fill(0, count($variantIds), '?'));
        
        $stmt = $pdo->prepare("DELETE FROM productimages WHERE variant_id IN ($placeholders)");
        $stmt->execute($variantIds);
    }

    // Step 3: Delete all variants for the product from your `productvariants` table.
    // This runs after images are deleted to respect foreign key constraints.
    $stmt = $pdo->prepare("DELETE FROM productvariants WHERE product_id = ?");
    $stmt->execute([$productId]);

    // Step 4: Finally, delete the product itself from the `products` table.
    $stmt = $pdo->prepare("DELETE FROM products WHERE product_id = ?");
    $stmt->execute([$productId]);

    // If all queries were successful, commit the transaction
    $pdo->commit();

    // Send a success response
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    // If any query fails, roll back the entire transaction
    $pdo->rollBack();

    // Send a detailed error response for debugging.
    // In a production environment, you should log this error instead of showing it to the user.
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}