<?php
header('Content-Type: application/json');
require 'connection.php';

if (!isset($_POST['image_id'])) {
    echo json_encode(['success' => false, 'message' => 'Image ID not provided.']);
    exit;
}

$imageId = $_POST['image_id'];
$pdo->beginTransaction();

try {
    // First, get the path of the image file to delete it from the server
    $stmt_path = $pdo->prepare("SELECT image_path FROM productimages WHERE image_id = ?");
    $stmt_path->execute([$imageId]);
    $image = $stmt_path->fetch(PDO::FETCH_ASSOC);

    if ($image) {
        // Delete the database record
        $stmt_delete = $pdo->prepare("DELETE FROM productimages WHERE image_id = ?");
        $stmt_delete->execute([$imageId]);

        // If the database record was deleted, delete the physical file
        if ($stmt_delete->rowCount() > 0) {
            if (file_exists($image['image_path'])) {
                unlink($image['image_path']);
            }
        }
    } else {
        throw new Exception("Image not found in the database.");
    }
    
    $pdo->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>