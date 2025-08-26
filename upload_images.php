<?php
// Include the database connection
include('connection.php');

// Check if the variant_id and images are received
if (isset($_POST['variant_id']) && isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {

    $variant_id = $_POST['variant_id'];
    $images = $_FILES['images'];

    // Directory to store the images
    $target_dir = "images/"; // Make sure this folder is writable

    // Loop through the files and upload them
    $uploaded_files = [];
    $file_error = false;
    foreach ($images['name'] as $key => $name) {
        $tmp_name = $images['tmp_name'][$key];
        $file_size = $images['size'][$key];
        $file_error = $images['error'][$key];

        // Generate a unique name for the file
        $file_name = time() . '_' . basename($name);
        $target_file = $target_dir . $file_name;

        // Check for file upload errors
        if ($file_error !== UPLOAD_ERR_OK) {
            $file_error = true;
            break;
        }

        // Move the uploaded file to the target directory
        if (move_uploaded_file($tmp_name, $target_file)) {
            // Store the file path (relative to the uploads folder)
            $uploaded_files[] = $target_file;
        } else {
            $file_error = true;
            break;
        }
    }

    // If files were uploaded successfully, save to the database
    if (!$file_error) {
        foreach ($uploaded_files as $file_path) {
            // Insert the image into the productimages table
            $stmt = $pdo->prepare("INSERT INTO productimages (variant_id, image_path) VALUES (?, ?)");
            $stmt->execute([$variant_id, $file_path]);
        }

        // Return success response
        echo json_encode(['success' => true, 'message' => 'Images uploaded successfully!']);
    } else {
        // Return error response
        echo json_encode(['success' => false, 'message' => 'Failed to upload one or more images.']);
    }
} else {
    // If variant_id or images are missing
    echo json_encode(['success' => false, 'message' => 'Invalid request. File or variant ID is missing.']);
}
?>
