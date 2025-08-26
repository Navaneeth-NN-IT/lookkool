<?php
session_start();
include('connection.php');

// Function to generate a random 5-digit number
function generateRandomFilename($extension) {
    return rand(10000, 99999) . '.' . $extension;
}

// Function to handle file upload and return the new filename
function uploadFile($file, $targetDir) {
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $newFilename = generateRandomFilename($extension);
    $targetFile = $targetDir . $newFilename;
    if (move_uploaded_file($file['tmp_name'], $targetFile)) {
        return $targetFile;
    }
    return null;
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $serviceName = $_POST['service_name'];
    $serviceDescription = $_POST['service_description'];
    $briefDescription = $_POST['brief_description'];
    $iconFile = $_FILES['icon'];
    $imageFiles = $_FILES['images'];
    $videoLinks = $_POST['video_links'];
    $videoFiles = $_FILES['video_files'];

    // Handle icon upload
    $iconPath = '';
    if ($iconFile && $iconFile['error'] == 0) {
        $iconPath = uploadFile($iconFile, 'images/');
    }

    // Handle image uploads
    $imagePaths = [];
    if ($imageFiles) {
        foreach ($imageFiles['name'] as $index => $imageName) {
            $imageFile = [
                'name' => $imageFiles['name'][$index],
                'tmp_name' => $imageFiles['tmp_name'][$index],
                'error' => $imageFiles['error'][$index]
            ];
            $uploadedImagePath = uploadFile($imageFile, 'images/');
            if ($uploadedImagePath) {
                $imagePaths[] = $uploadedImagePath;
            }
        }
    }
    $images = implode(',', $imagePaths);

    // Insert the new service into the database
    $stmt = $pdo->prepare("INSERT INTO services (service_name, service_description, brief_description, icon, images) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$serviceName, $serviceDescription, $briefDescription, $iconPath, $images]);
    $serviceId = $pdo->lastInsertId();

    // Handle YouTube video links
    $videoLinksArray = array_map('trim', explode(',', $videoLinks));
    foreach ($videoLinksArray as $videoLink) {
        if (!empty($videoLink)) {
            $stmt = $pdo->prepare("INSERT INTO service_videos (service_id, video_path) VALUES (?, ?)");
            $stmt->execute([$serviceId, $videoLink]);
        }
    }

    // Handle video file uploads
    if ($videoFiles) {
        foreach ($videoFiles['name'] as $index => $videoName) {
            $videoFile = [
                'name' => $videoFiles['name'][$index],
                'tmp_name' => $videoFiles['tmp_name'][$index],
                'error' => $videoFiles['error'][$index]
            ];
            $uploadedVideoPath = uploadFile($videoFile, 'videos/');
            if ($uploadedVideoPath) {
                $stmt = $pdo->prepare("INSERT INTO service_videos (service_id, video_path) VALUES (?, ?)");
                $stmt->execute([$serviceId, $uploadedVideoPath]);
            }
        }
    }

    // Redirect to the admin page
    header("Location: admin.php");
    exit;
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Service</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            font-family: 'Roboto', sans-serif;
            background-color: #f8f9fa;
            color: #343a40;
        }
        .container {
            margin-top: 50px;
            background: #fff;
            padding: 30px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
        }
        h2 {
            font-family: 'Montserrat', sans-serif;
            margin-bottom: 20px;
        }
        .form-group label {
            font-weight: 600;
        }
        .btn-primary {
            background-color: #0069d9;
            border-color: #0069d9;
            font-weight: 500;
            font-size: 16px;
            transition: all 0.3s;
        }
        .btn-primary:hover {
            background-color: #0056b3;
            border-color: #0056b3;
        }
        .form-control, .form-control-file {
            border-radius: 5px;
            box-shadow: none;
            transition: all 0.3s;
        }
        .form-control:focus, .form-control-file:focus {
            border-color: #0069d9;
            box-shadow: 0 0 5px rgba(0, 105, 217, 0.3);
        }
        .mt-2 {
            margin-top: 1rem !important;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Add Service</h2>
        <form method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="service_name">Service Name:</label>
                <input type="text" class="form-control" id="service_name" name="service_name" required>
            </div>
            <div class="form-group">
                <label for="service_description">Service Description (240 characters):</label>
                <textarea class="form-control" id="service_description" name="service_description" rows="2" required></textarea>
            </div>
            <div class="form-group">
                <label for="brief_description">Brief Description (2000 characters):</label>
                <textarea class="form-control" id="brief_description" name="brief_description" rows="6" required></textarea>
            </div>
            <div class="form-group">
                <label for="icon">Icon (SVG file):</label>
                <input type="file" class="form-control-file" id="icon" name="icon" accept=".svg" required>
            </div>
            <div class="form-group">
                <label for="images">Images:</label>
                <input type="file" class="form-control-file" id="images" name="images[]" multiple>
            </div>
            <div class="form-group">
                <label for="video_links">Video (YouTube links):</label>
                <textarea class="form-control" id="video_links" name="video_links" rows="3" placeholder="Comma separated YouTube links"></textarea>
            </div>
            <div class="form-group">
                <label for="video_files">Videos (Files):</label>
                <input type="file" class="form-control-file" id="video_files" name="video_files[]" multiple>
            </div>
            <button type="submit" class="btn btn-primary mt-2">Submit</button>
        </form>
    </div>
</body>
</html>
