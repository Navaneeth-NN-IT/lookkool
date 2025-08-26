<?php
header('Content-Type: application/json');
require 'connection.php';

if (!isset($_POST['variant_id']) || !isset($_POST['stock_count'])) {
    echo json_encode(['success' => false, 'message' => 'Missing variant ID or stock count.']);
    exit;
}

$variantId = $_POST['variant_id'];
$stockCount = $_POST['stock_count'];

// Validate stock count is a non-negative integer
if (!is_numeric($stockCount) || $stockCount < 0 || floor($stockCount) != $stockCount) {
    echo json_encode(['success' => false, 'message' => 'Stock count must be a non-negative integer.']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE productvariants SET stock_count = ? WHERE variant_id = ?");
    $stmt->execute([$stockCount, $variantId]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true]);
    } else {
        // This can happen if the stock value was already the same or variant_id is invalid
        echo json_encode(['success' => false, 'message' => 'No changes were made. Variant may not exist or stock is already set to this value.']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>