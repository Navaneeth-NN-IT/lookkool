<?php
// get_variants.php (Corrected and Final Version)
header('Content-Type: application/json');
require 'connection.php';

if (!isset($_GET['product_id'])) {
    echo json_encode(['success' => false, 'message' => 'Product ID is missing.']);
    exit;
}
$product_id = $_GET['product_id'];

$response = [
    'success' => true,
    'product' => null,
    'variants' => []
];

try {
    // MODIFIED: Explicitly select all required columns, including the new ones.
    $productStmt = $pdo->prepare("
        SELECT 
            p.product_id, p.product_name, p.description, 
            p.base_price, p.mrp, p.label, p.priority, 
            p.category_id, p.is_active, c.category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.category_id 
        WHERE p.product_id = ?
    ");
    $productStmt->execute([$product_id]);
    $response['product'] = $productStmt->fetch(PDO::FETCH_ASSOC);
    
    // If no product is found, exit gracefully
    if (!$response['product']) {
        echo json_encode(['success' => false, 'message' => 'Product not found.']);
        exit;
    }

    $variantsStmt = $pdo->prepare("SELECT * FROM productvariants WHERE product_id = ? ORDER BY color, size");
    $variantsStmt->execute([$product_id]);
    $variants = $variantsStmt->fetchAll(PDO::FETCH_ASSOC);

    // This is more efficient than running a query inside the loop
    if (!empty($variants)) {
        $variant_ids = array_column($variants, 'variant_id');
        $placeholders = implode(',', array_fill(0, count($variant_ids), '?'));
        
        $imagesStmt = $pdo->prepare("SELECT image_id, variant_id, image_path FROM productimages WHERE variant_id IN ($placeholders) ORDER BY image_id");
        $imagesStmt->execute($variant_ids);
        $all_images = $imagesStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Group images by their variant_id for easy lookup
        $imagesByVariant = [];
        foreach ($all_images as $image) {
            $imagesByVariant[$image['variant_id']][] = $image;
        }

        // Attach the grouped images to each variant
        foreach ($variants as &$variant) {
            $variant['images'] = $imagesByVariant[$variant['variant_id']] ?? [];
        }
        unset($variant); // Unset the reference
    }

    $response['variants'] = $variants;

} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = 'Database error: ' . $e->getMessage();
    http_response_code(500); // Set a server error status code
}

echo json_encode($response);
?>