<?php
// update_priority.php
header('Content-Type: application/json');
require 'connection.php';

// Check if the product_ids array is sent
if (!isset($_POST['product_ids']) || !is_array($_POST['product_ids'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid data received.']);
    exit;
}

$productIds = $_POST['product_ids'];

// Use a transaction to ensure all updates succeed or none do
$pdo->beginTransaction();

try {
    $sql = "UPDATE products SET priority = :priority WHERE product_id = :product_id";
    $stmt = $pdo->prepare($sql);

    // Loop through the received array of IDs
    // The index of the array is the new priority
    foreach ($productIds as $index => $productId) {
        // We use $index + 1 so priority starts from 1, not 0
        $priority = $index + 1; 
        
        $stmt->bindParam(':priority', $priority, PDO::PARAM_INT);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->execute();
    }

    // If all updates were successful, commit the transaction
    $pdo->commit();

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    // If any update fails, roll back the entire transaction
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>