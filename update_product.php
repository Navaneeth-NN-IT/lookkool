<?php
// update_product.php (Corrected and Final Version)
header('Content-Type: application/json');
require 'connection.php';

// --- VALIDATION: Check for all required fields ---
if (
    !isset($_POST['product_id']) || !isset($_POST['product_name']) || 
    !isset($_POST['base_price']) || !isset($_POST['mrp']) ||
    !isset($_POST['priority']) || !isset($_POST['category_id']) ||
    !isset($_POST['is_active'])
) {
    echo json_encode(['success' => false, 'message' => 'Invalid request: Missing required product data.']);
    exit;
}

// --- DATA PREPARATION ---
$product_id = $_POST['product_id'];
$product_name = trim($_POST['product_name']);
$description = trim($_POST['description'] ?? '');
$base_price = $_POST['base_price'];
$mrp = $_POST['mrp'];
$label = !empty(trim($_POST['label'])) ? trim($_POST['label']) : null;
$priority = $_POST['priority'];
$category_id = $_POST['category_id'];
$is_active = $_POST['is_active'];

if (empty($product_id) || empty($product_name)) {
    echo json_encode(['success' => false, 'message' => 'Product ID and Name cannot be empty.']);
    exit;
}

try {
    // --- SQL UPDATE with Named Placeholders for all fields ---
    $sql = "UPDATE products SET 
                product_name = :product_name, description = :description, 
                base_price = :base_price, mrp = :mrp, label = :label,
                priority = :priority, category_id = :category_id, 
                is_active = :is_active 
            WHERE product_id = :product_id";
            
    $stmt = $pdo->prepare($sql);
    
    $stmt->execute([
        ':product_name' => $product_name,
        ':description' => $description,
        ':base_price' => $base_price,
        ':mrp' => $mrp,
        ':label' => $label,
        ':priority' => $priority,
        ':category_id' => $category_id,
        ':is_active' => $is_active,
        ':product_id' => $product_id
    ]);
    
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>