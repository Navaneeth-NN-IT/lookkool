<?php
header('Content-Type: application/json');
require 'connection.php';

if (!isset($_POST['variant_id']) || !isset($_FILES['images'])) {
    echo json_encode(['success' => false, 'message' => 'Missing variant ID or image files.']);
    exit;
}

$variantId = $_POST['variant_id'];
$pdo->beginTransaction();

try {
    $uploadDir = 'uploads/'; // Make sure this directory exists and is writable
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    $imgStmt = $pdo->prepare("INSERT INTO productimages (variant_id, image_path) VALUES (?, ?)");
    $imageCount = 0;

    foreach ($_FILES['images']['tmp_name'] as $key => $tmpName) {
        if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
            $fileName = uniqid() . '-' . basename($_FILES['images']['name'][$key]);
            $targetPath = $uploadDir . $fileName;

            if (move_uploaded_file($tmpName, $targetPath)) {
                $imgStmt->execute([$variantId, $targetPath]);
                $imageCount++;
            }
        }
    }

    if ($imageCount == 0) {
        throw new Exception("No valid images were uploaded.");
    }

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => "$imageCount images added."]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}
?>