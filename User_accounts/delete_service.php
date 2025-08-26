<?php
session_start();
include('connection.php');

// Check if service ID is provided
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $data = json_decode(file_get_contents('php://input'), true);
    $serviceId = $data['service_id'] ?? null;

    if ($serviceId) {
        // Fetch the service from the database to get file paths
        $stmt = $pdo->prepare("SELECT * FROM services WHERE service_id = ?");
        $stmt->execute([$serviceId]);
        $service = $stmt->fetch(PDO::FETCH_ASSOC);

        // Check if the service exists
        if ($service) {
            // Delete associated files (icon, images, videos if not a YouTube link)
            if ($service['icon']) {
                $iconPath = $service['icon'];
                if (file_exists($iconPath)) {
                    unlink($iconPath);
                }
            }

            if ($service['images']) {
                $imagePaths = explode(',', $service['images']);
                foreach ($imagePaths as $imagePath) {
                    if (file_exists($imagePath)) {
                        unlink($imagePath);
                    }
                }
            }

            if ($service['videos'] && !filter_var($service['videos'], FILTER_VALIDATE_URL)) {
                $videoPath = $service['videos'];
                if (file_exists($videoPath)) {
                    unlink($videoPath);
                }
            }

            // Delete the service from the database
            $stmt = $pdo->prepare("DELETE FROM services WHERE service_id = ?");
            $stmt->execute([$serviceId]);

            // Send a success response
            echo "Service deleted successfully";
        } else {
            // Service not found
            echo "Service not found";
        }
    } else {
        // Service ID not provided
        echo "Service ID not provided";
    }
} else {
    // Invalid request method
    echo "Invalid request method";
}
?>
