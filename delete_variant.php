 <?php
    require 'connection.php';
    header('Content-Type: application/json');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
        exit;
    }

    $variant_id = $_POST['variant_id'] ?? null;

    if (!$variant_id) {
        echo json_encode(['success' => false, 'message' => 'Variant ID is missing.']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Step 1: Find all images associated with this variant.
        $image_query = $pdo->prepare("SELECT image_id, image_path FROM productimages WHERE variant_id = ?");
        $image_query->execute([$variant_id]);
        $images = $image_query->fetchAll(PDO::FETCH_ASSOC);

        // Step 2: Delete image files from the server and records from the database.
        foreach ($images as $image) {
            // Delete the physical file
            if (file_exists($image['image_path'])) {
                unlink($image['image_path']);
            }
            // Delete the database record for the image
            $delete_image_stmt = $pdo->prepare("DELETE FROM productimages WHERE image_id = ?");
            $delete_image_stmt->execute([$image['image_id']]);
        }
        
        // Step 3: Delete the variant itself.
        $variant_delete_stmt = $pdo->prepare("DELETE FROM productvariants WHERE variant_id = ?");
        $variant_delete_stmt->execute([$variant_id]);

        $pdo->commit();
        echo json_encode(['success' => true]);

    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Variant Deletion Error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'A database error occurred: ' . $e->getMessage()]);
    }
    ?>