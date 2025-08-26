<?php
session_start();
include('connection.php');

// Check if service ID is provided in the URL
if (!isset($_GET['id'])) {
    echo "Service Id Not Present";
    exit;
}

// Get service ID from the URL
$serviceId = $_GET['id'];

// Fetch service details from the database
$stmt = $pdo->prepare("SELECT * FROM services WHERE service_id = ?");
$stmt->execute([$serviceId]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if service exists
if (!$service) {
    echo "Service Not Present";
    exit;
}

// Extract image and video file names from the respective columns
$serviceImages = explode(",", $service['images']);
$serviceVideos = $pdo->prepare("SELECT video_path FROM service_videos WHERE service_id = ?");
$serviceVideos->execute([$serviceId]);
$serviceVideos = $serviceVideos->fetchAll(PDO::FETCH_ASSOC);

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

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Check if there are any file upload errors
    if ($_FILES['icon']['error'] == UPLOAD_ERR_INI_SIZE || $_FILES['service_images']['error'][0] == UPLOAD_ERR_INI_SIZE || $_FILES['video_files']['error'][0] == UPLOAD_ERR_INI_SIZE) {
        echo "The uploaded file exceeds the maximum upload size.";
        exit;
    }

    // Get form data
    $serviceName = $_POST['service_name'] ?? null;
    $serviceDescription = $_POST['service_description'] ?? null;
    $briefDescription = $_POST['brief_description'] ?? null;
    $iconFile = $_FILES['icon'] ?? null;
    $imageFiles = $_FILES['service_images'] ?? null;
    $videoFiles = $_FILES['video_files'] ?? null;
    $videoLinks = $_POST['video_links'] ?? null;
    $serviceId = $_POST['service_id'] ?? null;

    // Handle icon upload
    if ($iconFile && $iconFile['error'] == 0) {
        $iconPath = uploadFile($iconFile, 'images/');
    } else {
        $iconPath = $service['icon'];
    }

    // Handle new image uploads
    $imagePaths = $serviceImages;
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

    // Update service details in the database
    $stmt = $pdo->prepare("UPDATE services SET service_name = ?, service_description = ?, brief_description = ?, icon = ?, images = ? WHERE service_id = ?");
    $stmt->execute([$serviceName, $serviceDescription, $briefDescription, $iconPath, $images, $serviceId]);

    header("Location: admin.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Service</title>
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
        .video-thumbnail-wrapper {
            position: relative;
            cursor: pointer;
            width: 200px; /* Set fixed width */
            height: 150px; /* Set fixed height */
            overflow: hidden;
            transition: transform 0.3s ease;
            margin-bottom: 10px;
        }
        .video-thumbnail-wrapper:hover {
            transform: scale(1.05);
        }
        .video-thumbnail, .local-video-thumbnail {
            width: 100%;
            height: 100%;
            object-fit: cover; /* Ensure the video covers the entire area */
        }
        .play-button-overlay {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 3rem;
            color: white;
            text-shadow: 0 0 10px rgba(0, 0, 0, 0.7);
            pointer-events: none; /* Allow click to pass through */
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Edit Service</h2>
        <form method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="service_name">Service Name:</label>
                <input type="text" class="form-control" id="service_name" name="service_name" value="<?php echo htmlspecialchars($service['service_name']); ?>" required>
            </div>
            <div class="form-group">
                <label for="service_description">Service Description:</label>
                <textarea class="form-control" id="service_description" name="service_description" rows="2" required><?php echo htmlspecialchars($service['service_description']); ?></textarea>
            </div>
            <div class="form-group">
                <label for="brief_description">Brief Description:</label>
                <textarea class="form-control" id="brief_description" name="brief_description" rows="6" required><?php echo htmlspecialchars($service['brief_description']); ?></textarea>
            </div>
            <div class="form-group">
                <label for="icon">Icon (SVG file):</label>
                <input type="file" class="form-control-file" id="icon" name="icon" accept=".svg">
                <?php if ($service['icon']): ?>
                <img src="<?php echo htmlspecialchars($service['icon']); ?>" alt="Service Icon" height="50">
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="service_images">Service Images:</label>
                <input type="file" class="form-control-file" id="service_images" name="service_images[]" multiple>
                <div>
                    <?php 
                        $imagePaths = explode(",", $service['images']);
                        foreach ($imagePaths as $image): 
                    ?>
                        <div class="image-wrapper">
                            <img src="<?php echo htmlspecialchars($image); ?>" alt="Service Image" height="50">
                            <a href="delete_service_image.php?service_id=<?php echo $serviceId; ?>&image_path=<?php echo urlencode($image); ?>" class="btn btn-danger btn-sm mt-2" onclick="return confirm('Are you sure you want to delete this image?')">Delete</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="form-group">
                <label for="video_files">Upload Video Files:</label>
                <input type="file" class="form-control-file" id="video_files" name="video_files[]" accept="video/*" multiple>
            </div>
            <div class="form-group">
                <label for="video_links">YouTube Video Links:</label>
                <input type="text" class="form-control" id="video_links" name="video_links" placeholder="Enter YouTube URL">
            </div>
            <div class="form-group">
                <label>Existing Videos:</label>
                <div class="row">
                    <?php foreach ($serviceVideos as $video): ?>
                        <div class="col-md-3 mb-3">
                            <div class="video-thumbnail-wrapper">
                                <?php if (filter_var($video['video_path'], FILTER_VALIDATE_URL) && strpos($video['video_path'], 'youtube.com') !== false): ?>
                                    <?php
                                        // Extract YouTube video ID
                                        $videoId = explode('v=', $video['video_path'])[1];
                                        // Embed YouTube video
                                        ?>
                                        <iframe class="video-thumbnail" src="https://www.youtube.com/embed/<?php echo htmlspecialchars($videoId); ?>" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                                    <?php
                                else:
                                    ?>
                                    <video class="local-video-thumbnail" controls>
                                        <source src="<?php echo htmlspecialchars($video['video_path']); ?>" type="video/mp4">
                                        Your browser does not support the video tag.
                                    </video>
                                <?php endif; ?>
                            </div>
                            <a href="delete_video.php?service_id=<?php echo $serviceId; ?>&video_path=<?php echo urlencode($video['video_path']); ?>" class="btn btn-danger btn-sm mt-2" onclick="return confirm('Are you sure you want to delete this video?')">Delete</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <input type="hidden" name="service_id" value="<?php echo $serviceId; ?>">
            <button type="submit" class="btn btn-primary">Save Changes</button>
        </form>
    </div>
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
