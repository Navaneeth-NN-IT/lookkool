<?php
session_start();
include('connection.php');

// Check if the request is a POST request
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Get the raw POST data and decode the JSON
    $data = json_decode(file_get_contents('php://input'), true);
    $imageId = $data['deleteImageId'] ?? null;
    $productId = $data['productId'] ?? null;

    // Debugging statements
    error_log("Received imageId: " . $imageId);
    error_log("Received productId: " . $productId);

    // Check if image ID and product ID are provided
    if ($imageId !== null && $productId !== null) {
        // Fetch the product from the database
        $stmt = $pdo->prepare("SELECT * FROM products WHERE ID = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        // Check if the product exists
        if ($product) {
            // Retrieve the array of image filenames from the product's IMAGE column
            $imageArray = explode(",", $product['IMAGE']);

            // Find the index of the image ID in the array
            $index = array_search($imageId, $imageArray);

            // If the image ID is found in the array, remove it
            if ($index !== false) {
                unset($imageArray[$index]);

                // Handle case when all images are deleted
                if (empty($imageArray)) {
                    $updatedImages = null;
                } else {
                    $updatedImages = implode(",", $imageArray);
                }

                // Update the product's IMAGE column with the updated array of image filenames
                $stmt = $pdo->prepare("UPDATE products SET IMAGE = ? WHERE ID = ?");
                $stmt->execute([$updatedImages, $productId]);

                // Delete the image file from the server
                $targetDir = "images/";
                $imageName = basename($imageId); // Assuming the image ID is the filename
                $targetFile = $targetDir . $imageName;
                if (file_exists($targetFile)) {
                    unlink($targetFile); // Delete the file
                }

                // Send a success response
                echo "Image deleted successfully";
            } else {
                // Image ID not found in the array
                echo "Image ID not found";
            }
        } else {
            // Product not found
            echo "Product not found";
        }
    } else {
        // Image ID or product ID not provided
        echo "Image ID or Product ID not provided";
    }
} else {
    // Invalid request method
    echo "Invalid request method";
}
?>
