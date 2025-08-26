<?php
header('Content-Type: application/json');
require 'connection.php';

// --- VALIDATION ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['product_id']) || !isset($_POST['color']) || !isset($_POST['sizes'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request: Missing required data.']);
    exit;
}

$product_id = $_POST['product_id'];
$color = trim($_POST['color']);
$hexcode = trim($_POST['hexcode'] ?? '');
$original_color = trim($_POST['original_color'] ?? ''); // Used for edits to identify the group
$submitted_sizes = $_POST['sizes'];

if (empty($color)) {
    echo json_encode(['success' => false, 'message' => 'Color name cannot be empty.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Determine which color group to work with (for edits vs. new)
    $target_color = !empty($original_color) ? $original_color : $color;

    // Get all existing variants for this product and color from the DB
    $stmt = $pdo->prepare("SELECT variant_id, size FROM productvariants WHERE product_id = ? AND color = ?");
    $stmt->execute([$product_id, $target_color]);
    $existing_variants = $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // Creates an array like ['S' => 101, 'M' => 102]

    $processed_variant_ids = [];

    // Loop through all submitted sizes
    foreach ($submitted_sizes as $size => $data) {
        // Only process sizes that were checked as "available"
        if (isset($data['available'])) {
            $stock = $data['stock'] ?? 0;
            
            // Check if this size already exists in the DB for this color
            if (isset($existing_variants[$size])) {
                // --- UPDATE EXISTING VARIANT ---
                $variant_id = $existing_variants[$size];
                $updateStmt = $pdo->prepare("UPDATE productvariants SET stock_count = ?, color = ?, hexcode = ? WHERE variant_id = ?");
                $updateStmt->execute([$stock, $color, $hexcode, $variant_id]);
                $processed_variant_ids[] = $variant_id;
            } else {
                // --- INSERT NEW VARIANT ---
                $insertStmt = $pdo->prepare("INSERT INTO productvariants (product_id, color, size, stock_count, hexcode) VALUES (?, ?, ?, ?, ?)");
                $insertStmt->execute([$product_id, $color, $size, $stock, $hexcode]);
            }
        }
    }

    // --- DELETE UNCHECKED VARIANTS ---
    // Find which variants were in the DB but not processed (meaning they were unchecked)
    $variants_to_delete = array_diff(array_values($existing_variants), $processed_variant_ids);

    if (!empty($variants_to_delete)) {
        // Create placeholders for the IN clause like (?, ?, ?)
        $placeholders = implode(',', array_fill(0, count($variants_to_delete), '?'));
        $deleteStmt = $pdo->prepare("DELETE FROM productvariants WHERE variant_id IN ($placeholders)");
        $deleteStmt->execute($variants_to_delete);
    }
    
    // If the color name was changed, update all processed variants to the new color name
    if (!empty($original_color) && $original_color !== $color && !empty($processed_variant_ids)) {
         $placeholders = implode(',', array_fill(0, count($processed_variant_ids), '?'));
         $updateColorStmt = $pdo->prepare("UPDATE productvariants SET color = ?, hexcode = ? WHERE variant_id IN ($placeholders)");
         $params = array_merge([$color, $hexcode], $processed_variant_ids);
         $updateColorStmt->execute($params);
    }

    $pdo->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>