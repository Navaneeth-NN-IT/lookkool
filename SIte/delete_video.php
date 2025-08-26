<?php
include('connection.php');

// Check if service_id and video_path are provided in the URL
if (!isset($_GET['service_id']) || !isset($_GET['video_path'])) {
    echo "Invalid request.";
    exit;
}

// Get parameters from the URL
$serviceId = $_GET['service_id'];
$videoPath = $_GET['video_path'];

// Delete video from the database
$stmt = $pdo->prepare("DELETE FROM service_videos WHERE service_id = ? AND video_path = ?");
$stmt->execute([$serviceId, $videoPath]);

header("Location: edit_service.php?id=" . $serviceId);
exit;
?>
