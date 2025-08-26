<?php
header('Content-Type: application/json');
require 'connection.php';

if (!isset($_POST['image_id'])) {
    echo json_encode(['success' => false, 'message' => 'Image ID is missing.']);
    exit;
}
$image_id = $_POST['image_id'];

try {
    $stmt = $pdo->prepare("SELECT image_path FROM productimages WHERE image_id = ?");
    $stmt->execute([$image_id]);
    $image = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($image) {
        $deleteStmt = $pdo->prepare("DELETE FROM productimages WHERE image_id = ?");
        $deleteStmt->execute([$image_id]);

        if ($deleteStmt->rowCount() > 0) {
            if (file_exists($image['image_path'])) {
                unlink($image['image_path']);
            }
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Image not found in database.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Image record not found.']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>