<?php
session_start();
include('connection.php');

// Check if the request is a POST request
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Get the raw POST data and decode the JSON
    $data = json_decode(file_get_contents('php://input'), true);
    $serviceId = $data['service_id'] ?? null;

    // Check if service ID is provided
    if ($serviceId !== null) {
        try {
            // Delete all images associated with the service ID
            $stmt = $pdo->prepare("UPDATE services SET images = NULL WHERE service_id = ?");
            $stmt->execute([$serviceId]);

            // Send a success response
            echo "All images deleted successfully";
        } catch (PDOException $e) {
            // Handle database errors
            echo "Error deleting all images: " . $e->getMessage();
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
