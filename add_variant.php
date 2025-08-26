<?php
header('Content-Type: application/json');
require 'connection.php';

// --- VALIDATION ---
if (
    !isset($_POST['product_id']) || !isset($_POST['color']) || 
    !isset($_POST['size']) || !isset($_POST['stock_count'])
) {
    echo json_encode(['success' => false, 'message' => 'Invalid request: Missing data.']);
    exit;
}

$product_id = $_POST['product_id'];
$color = trim($_POST['color']);
$size = trim($_POST['size']);
$stock_count = $_POST['stock_count'];
$hexcode = trim($_POST['hexcode'] ?? '');

if (empty($color) || empty($size)) {
    echo json_encode(['success' => false, 'message' => 'Color and Size cannot be empty.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Insert the new variant
    $stmt = $pdo->prepare("INSERT INTO productvariants (product_id, color, size, stock_count, hexcode) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$product_id, $color, $size, $stock_count, $hexcode]);
    $variant_id = $pdo->lastInsertId();

    // Handle image uploads
    if (isset($_FILES['images']) && count($_FILES['images']['name']) > 0) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
            if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                $file_name = uniqid() . '-' . basename($_FILES['images']['name'][$key]);
                $target_file = $upload_dir . $file_name;
                
                if (move_uploaded_file($tmp_name, $target_file)) {
                    $imgStmt = $pdo->prepare("INSERT INTO productimages (variant_id, image_path) VALUES (?, ?)");
                    $imgStmt->execute([$variant_id, $target_file]);
                }
            }
        }
    }

    $pdo->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>