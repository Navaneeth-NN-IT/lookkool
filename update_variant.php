<?php
header('Content-Type: application/json');
require 'connection.php';

// --- VALIDATION ---
if (
    !isset($_POST['variant_id']) || !isset($_POST['color']) ||
    !isset($_POST['size']) || !isset($_POST['stock_count'])
) {
    echo json_encode(['success' => false, 'message' => 'Invalid request: Missing data for update.']);
    exit;
}

$variant_id = $_POST['variant_id'];
$color = trim($_POST['color']);
$size = trim($_POST['size']);
$stock_count = $_POST['stock_count'];
$hexcode = trim($_POST['hexcode'] ?? '');

if (empty($variant_id) || empty($color) || empty($size)) {
    echo json_encode(['success' => false, 'message' => 'Variant ID, Color, and Size are required.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Update the variant details
    $stmt = $pdo->prepare("UPDATE productvariants SET color = ?, size = ?, stock_count = ?, hexcode = ? WHERE variant_id = ?");
    $stmt->execute([$color, $size, $stock_count, $hexcode, $variant_id]);

    // Handle image uploads (add new images, doesn't replace old ones)
    if (isset($_FILES['images']) && count($_FILES['images']['name']) > 0 && $_FILES['images']['error'][0] !== UPLOAD_ERR_NO_FILE) {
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