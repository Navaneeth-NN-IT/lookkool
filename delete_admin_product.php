<?php
// delete_product.php
header('Content-Type: application/json');
require 'connection.php';

// Check if product_id is provided
if (!isset($_POST['product_id']) || empty($_POST['product_id'])) {
    echo json_encode(['success' => false, 'message' => 'Product ID is required.']);
    exit;
}

$productId = $_POST['product_id'];

// Start a transaction to ensure all or nothing is deleted
$pdo->beginTransaction();

try {
    // Step 1: Find all variant IDs associated with the product.
    $stmt_get_variants = $pdo->prepare("SELECT variant_id FROM productvariants WHERE product_id = ?");
    $stmt_get_variants->execute([$productId]);
    $variantIds = $stmt_get_variants->fetchAll(PDO::FETCH_COLUMN);

    // Step 2: If there are variants, delete their associated images.
    // This is crucial if you don't have ON DELETE CASCADE set up in your database.
    if (count($variantIds) > 0) {
        // Create placeholders for the IN clause (?,?,?)
        $placeholders = implode(',', array_fill(0, count($variantIds), '?'));

        // You might also need to delete the physical image files from your server here.
        // For now, we are just deleting the database records.
        $stmt_delete_images = $pdo->prepare("DELETE FROM productimages WHERE variant_id IN ($placeholders)");
        $stmt_delete_images->execute($variantIds);
    }

    // Step 3: Delete all variants for the product.
    $stmt_delete_variants = $pdo->prepare("DELETE FROM productvariants WHERE product_id = ?");
    $stmt_delete_variants->execute([$productId]);

    // Step 4: Finally, delete the product itself.
    $stmt_delete_product = $pdo->prepare("DELETE FROM products WHERE product_id = ?");
    $stmt_delete_product->execute([$productId]);

    // If all deletions were successful, commit the transaction.
    $pdo->commit();

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    // If any step fails, roll back the entire transaction.
    $pdo->rollBack();
    // Return an error message.
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>