<?php
// On-The-Fly Image Optimizer Script

// --- CONFIGURATION ---
// Set the desired quality for the output JPEGs. 80 is a good balance.
define('JPEG_QUALITY', 80); 
// PNG compression level (0 = no compression, 9 = max). 8 is a safe choice.
define('PNG_COMPRESSION', 8); 
// --- END CONFIGURATION ---

// Get the path of the requested image from the .htaccess rule
$requested_path = $_GET['path'] ?? '';

// --- SECURITY CHECKS ---
// Prevent malicious path traversal (e.g., /../) and ensure it's an image file
if (empty($requested_path) || strpos($requested_path, '..') !== false || !preg_match('/\.(jpg|jpeg|png)$/i', $requested_path)) {
    http_response_code(400);
    die('Invalid image request.');
}

// Construct the full, absolute path to the original image
$original_file_path = __DIR__ . '/' . $requested_path;

if (!file_exists($original_file_path)) {
    http_response_code(404);
    die('Image not found.');
}

try {
    $info = getimagesize($original_file_path);
    if ($info === false) {
        throw new Exception('Could not read image info.');
    }
    $mime_type = $info['mime'];

    // Create a new image resource from the original file
    switch ($mime_type) {
        case 'image/jpeg':
            $source_image = imagecreatefromjpeg($original_file_path);
            break;
        case 'image/png':
            $source_image = imagecreatefrompng($original_file_path);
            // Preserve transparency for PNGs
            imagealphablending($source_image, false);
            imagesavealpha($source_image, true);
            break;
        default:
            throw new Exception('Unsupported image type.');
    }

    if ($source_image === false) {
        throw new Exception('Could not create image resource.');
    }

    // --- The Optimization Step: Overwrite the original file with compressed version ---
    switch ($mime_type) {
        case 'image/jpeg':
            imagejpeg($source_image, $original_file_path, JPEG_QUALITY);
            break;
        case 'image/png':
            imagepng($source_image, $original_file_path, PNG_COMPRESSION);
            break;
    }

    // Free up server memory
    imagedestroy($source_image);

    // --- Serve the newly optimized image ---
    header('Content-Type: ' . $mime_type);
    readfile($original_file_path);
    exit;

} catch (Exception $e) {
    // Fallback: If optimization fails, serve the original image and log the error
    error_log('Image Optimizer Error: ' . $e->getMessage() . ' for file ' . $original_file_path);
    header('Content-Type: ' . ($mime_type ?? 'application/octet-stream'));
    readfile($original_file_path);
    exit;
}

?>