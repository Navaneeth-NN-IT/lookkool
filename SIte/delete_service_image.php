<?php
session_start();
include('connection.php');

// Check if the request is a GET request
if ($_SERVER["REQUEST_METHOD"] === "GET") {
    // Get the image path and service ID from the GET data
    $imagePath = $_GET['image_path'] ?? null;
    $serviceId = $_GET['service_id'] ?? null;

    // Check if both image path and service ID are provided
    if ($imagePath !== null && $serviceId !== null) {
        // Fetch the service from the database
        $stmt = $pdo->prepare("SELECT * FROM services WHERE service_id = ?");
        $stmt->execute([$serviceId]);
        $service = $stmt->fetch(PDO::FETCH_ASSOC);

        // Check if the service exists
        if ($service) {
            // Retrieve the array of image filenames from the service's images column
            $imageArray = explode(",", $service['images']);

            // Find the index of the image to delete
            $imageIndex = array_search($imagePath, $imageArray);

            // Check if the image is found in the array
            if ($imageIndex !== false) {
                // Remove the image at the specified index
                unset($imageArray[$imageIndex]);

                // Update the service's images column with the updated array of image filenames
                $updatedImages = implode(",", $imageArray);
                $stmt = $pdo->prepare("UPDATE services SET images = ? WHERE service_id = ?");
                $stmt->execute([$updatedImages, $serviceId]);

                // Delete the image file from the server
                $targetFile = 'images/' . basename($imagePath);
                if (file_exists($targetFile)) {
                    unlink($targetFile);
                }

                // Redirect back to the edit service page with a success message
                header("Location: edit_service.php?id=$serviceId&msg=Image+deleted+successfully");
                exit;
            } else {
                // Image not found in the array
                echo "Image not found";
            }
        } else {
            // Service not found
            echo "Service not found";
        }
    } else {
        // Image path or service ID not provided
        echo "Image path or Service ID not provided";
    }
} else {
    // Invalid request method
    echo "Invalid request method";
}
?>
