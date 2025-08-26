<?php
require 'connection.php';

$product_id = $_GET['product_id'] ?? null;
$color = $_GET['color'] ?? null;
$size = $_GET['size'] ?? null;

if (!$product_id || !$color || !$size) {
    die("Missing parameters.");
}

try {
    $query = $pdo->prepare("
        SELECT stock_count 
        FROM productvariants 
        WHERE product_id = :product_id AND color = :color AND size = :size
    ");
    $query->execute([
        'product_id' => $product_id,
        'color' => $color,
        'size' => $size
    ]);
    $variant = $query->fetch(PDO::FETCH_ASSOC);

    if ($variant) {
        echo json_encode(['stock_count' => $variant['stock_count']]);
    } else {
        echo json_encode(['stock_count' => 0]);
    }
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
