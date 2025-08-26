<?php
header('Content-Type: application/json');
require 'connection.php';

// --- VALIDATION ---
if (
    !isset($_POST['product_id']) || empty($_POST['color']) || 
    !isset($_POST['sizes']) || !is_array($_POST['sizes']) ||
    !isset($_POST['stocks']) || !is_array($_POST['stocks']) ||
    // Images are required for a new color variant
    !isset($_FILES['images']) || empty(array_filter($_FILES['images']['name']))
) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields. Please provide color, at least one size/stock, and images.']);
    exit;
}

$productId = $_POST['product_id'];
$color = trim($_POST['color']);
$hexcode = !empty($_POST['hexcode']) ? trim($_POST['hexcode']) : null;
$sizes = $_POST['sizes'];
$stocks = $_POST['stocks'];

$pdo->beginTransaction();
$uploadedImagePaths = [];
$firstVariantIdForImages = null; // Will store the ID of the first variant created for this color

try {
    // --- 1. Handle Image Uploads First ---
    $uploadDir = 'uploads/'; // Make sure this directory exists and is writable
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    foreach ($_FILES['images']['tmp_name'] as $key => $tmpName) {
        // Ensure valid upload and file type (optional but recommended)
        if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK && getimagesize($tmpName)) {
            $fileName = uniqid() . '_' . basename($_FILES['images']['name'][$key]);
            $targetPath = $uploadDir . $fileName;
            
            if (move_uploaded_file($tmpName, $targetPath)) {
                $uploadedImagePaths[] = $targetPath;
            } else {
                throw new Exception("Failed to move uploaded file: " . $_FILES['images']['name'][$key]);
            }
        } elseif ($_FILES['images']['error'][$key] !== UPLOAD_ERR_NO_FILE) {
            // Log other errors besides no file chosen
            // throw new Exception("File upload error: " . $_FILES['images']['error'][$key] . " for " . $_FILES['images']['name'][$key]);
            // For now, just skip if not OK and not NO_FILE
        }
    }

    if (empty($uploadedImagePaths)) {
        // If images were required and none uploaded successfully, throw error
        throw new Exception("No valid images were uploaded or provided.");
    }
    
    // --- 2. Loop Through Sizes and Create Variants ---
    $stmt_variant = $pdo->prepare("INSERT INTO productvariants (product_id, color, size, stock_count, hexcode) VALUES (?, ?, ?, ?, ?)");
    $stmt_image = $pdo->prepare("INSERT INTO productimages (variant_id, image_path) VALUES (?, ?)");

    foreach ($sizes as $index => $size) {
        // Ensure size and corresponding stock are not empty
        if (empty(trim($size)) || !isset($stocks[$index]) || trim($stocks[$index]) === '') {
            continue; // Skip invalid rows
        }
        
        $stock = $stocks[$index];

        // Insert the variant for this size
        $stmt_variant->execute([$productId, $color, trim($size), $stock, $hexcode]);
        $variantId = $pdo->lastInsertId();

        // ONLY ASSOCIATE IMAGES WITH THE FIRST VARIANT CREATED FOR THIS COLOR BATCH
        if ($firstVariantIdForImages === null) {
            $firstVariantIdForImages = $variantId; // Store the ID of the first variant
            foreach ($uploadedImagePaths as $imagePath) {
                $stmt_image->execute([$firstVariantIdForImages, $imagePath]);
            }
        }
    }

    if ($firstVariantIdForImages === null) {
        throw new Exception("No valid size/stock combinations were provided to create variants.");
    }

    $pdo->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    $pdo->rollBack();
    // Clean up uploaded files on failure
    foreach ($uploadedImagePaths as $path) {
        if (file_exists($path)) {
            unlink($path); // Delete the physical file from the server
        }
    }
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}
?>