<?php
include 'connection.php';

// Check if the service ID is provided in the URL
if (isset($_GET['id'])) {
    // Retrieve the service ID from the URL
    $service_id = $_GET['id'];

    try {
        // Fetch service details from the services table
        $sql = "SELECT * FROM services WHERE service_id = :service_id LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['service_id' => $service_id]);
        $service = $stmt->fetch(PDO::FETCH_ASSOC);

        // Check if the service is found
        if ($service) {
            $images_string = $service['images'];
            $images_array = $images_string ? explode(',', $images_string) : []; // Convert images string to array
            $service_name = $service['service_name'];
            $service_description = $service['service_description'];
            $brief_description = $service['brief_description'];

            // Fetch video details from the service_videos table
            $sql = "SELECT video_path FROM service_videos WHERE service_id = :service_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['service_id' => $service_id]);
            $video_urls = $stmt->fetchAll(PDO::FETCH_COLUMN, 0); // Fetch video paths as an array
        } else {
            echo "No service found with this ID.";
            exit;
        }
    } catch (PDOException $e) {
        // If an exception (error) occurs during database operation, catch and handle it
        echo "Error: " . $e->getMessage();
        exit;
    }
} else {
    echo "Service ID not provided.";
    exit;
}

// Function to convert YouTube, Instagram link, YouTube Shorts, or local video file to embed HTML
function getEmbedHtml($url) {
    if (strpos($url, 'youtube.com/watch?v=') !== false) {
        $embedUrl = str_replace('watch?v=', 'embed/', $url);
        return '<iframe src="' . $embedUrl . '" frameborder="0" allowfullscreen></iframe>';
    } elseif (strpos($url, 'youtu.be/') !== false) {
        $embedUrl = str_replace('youtu.be/', 'youtube.com/embed/', $url);
        return '<iframe src="' . $embedUrl . '" frameborder="0" allowfullscreen></iframe>';
    } elseif (strpos($url, 'youtube.com/shorts/') !== false) {
        $embedUrl = str_replace('shorts/', 'embed/shorts/', $url);
        return '<iframe src="' . $embedUrl . '" frameborder="0" allowfullscreen></iframe>';
    } elseif (strpos($url, 'instagram.com/') !== false) {
        // Use Instagram oEmbed API to get embed HTML
        $apiUrl = 'https://graph.instagram.com/oembed?url=' . urlencode($url);
        $json = file_get_contents($apiUrl);
        $data = json_decode($json, true);
        return $data['html'];
    } else {
        // Assume the URL is a local video file
        return '<video controls>
                    <source src="' . $url . '" type="video/mp4">
                    Your browser does not support the video tag.
                </video>';
    }
}

// Function to get thumbnail HTML for video previews
function getThumbnailHtml($url) {
    if (strpos($url, 'youtube.com/watch?v=') !== false) {
        preg_match('/v=([^&]+)/', $url, $matches);
        $thumbnailUrl = 'https://img.youtube.com/vi/' . $matches[1] . '/0.jpg';
        return '<div class="video-thumbnail-wrapper" data-url="' . $url . '">
                    <img src="' . $thumbnailUrl . '" class="video-thumbnail">
                    <div class="play-button-overlay">▶️</div>
                </div>';
    } elseif (strpos($url, 'youtu.be/') !== false) {
        preg_match('/youtu.be\/([^?]+)/', $url, $matches);
        $thumbnailUrl = 'https://img.youtube.com/vi/' . $matches[1] . '/0.jpg';
        return '<div class="video-thumbnail-wrapper" data-url="' . $url . '">
                    <img src="' . $thumbnailUrl . '" class="video-thumbnail">
                    <div class="play-button-overlay">▶️</div>
                </div>';
    } elseif (strpos($url, 'youtube.com/shorts/') !== false) {
        preg_match('/shorts\/([^?]+)/', $url, $matches);
        $thumbnailUrl = 'https://img.youtube.com/vi/' . $matches[1] . '/0.jpg';
        return '<div class="video-thumbnail-wrapper" data-url="' . $url . '">
                    <img src="' . $thumbnailUrl . '" class="video-thumbnail">
                    <div class="play-button-overlay">▶️</div>
                </div>';
    } elseif (strpos($url, 'instagram.com/') !== false) {
        // Use Instagram thumbnail URL
        return '<div class="video-thumbnail-wrapper" data-url="' . $url . '">
                    <img src="path_to_instagram_thumbnail.jpg" class="video-thumbnail">
                    <div class="play-button-overlay">▶️</div>
                </div>';
    } else {
        // Use a video element to capture a frame for local videos
        return '<div class="video-thumbnail-wrapper" data-url="' . $url . '">
                    <video class="local-video-thumbnail">
                        <source src="' . $url . '" type="video/mp4">
                    </video>
                    <div class="play-button-overlay">▶️</div>
                </div>';
    }
}

// Get embed HTML for the first video if available
$first_video_embed_html = !empty($video_urls) ? getEmbedHtml($video_urls[0]) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Details</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <style>
    body {
        font-family: 'Poppins', sans-serif;
    }
    h2, h3 {
        font-family: 'Roboto', sans-serif;
        font-weight: 600;
    }
    .full-screen-video {
        position: relative;
        padding-bottom: 56.25%; /* 16:9 */
        padding-top: 25px;
        height: 0;
        margin-bottom: 30px;
    }
    .full-screen-video iframe,
    .full-screen-video video {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
    }
    .video-thumbnails {
        display: flex;
        gap: 10px;
        margin-top: 20px;
        overflow-x: auto;
    }
    .video-thumbnail-wrapper {
        position: relative;
        cursor: pointer;
        width: 200px; /* Set fixed width */
        height: 150px; /* Set fixed height */
        overflow: hidden;
        transition: transform 0.3s ease;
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
    .image-gallery {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        margin-top: 20px;
    }
    .image-gallery img {
        width: calc(33.333% - 10px);
        height: calc(33.333% - 10px);
        border-radius: 8px;
        transition: transform 0.3s ease;
    }
    .image-gallery img:hover {
        transform: scale(1.05);
    }
</style>
</head>
<body>
<div id="navbar-container"></div>
<div class="container mt-5">
    <div class="row">
        <div class="col-12">
            <h2><?php echo htmlspecialchars($service_name); ?></h2>
           
            <p><?php echo htmlspecialchars($brief_description); ?></p>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <?php if (!empty($video_urls)): ?>
                <div class="full-screen-video" id="main-video">
                    <?php echo $first_video_embed_html; ?>
                </div>
            <?php else: ?>
                <p>No videos found.</p>
            <?php endif; ?>
        </div>
    </div>
    <?php if (!empty($video_urls) && count($video_urls) > 1): ?>
        <h3>More Videos</h3>
        <div class="video-thumbnails" id="video-thumbnails">
            <?php foreach ($video_urls as $index => $url): ?>
                <?php if ($index !== 0): // Skip the first video as it's already displayed ?>
                    <?php echo getThumbnailHtml($url); ?>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <h3>Image Gallery</h3>
    <div class="image-gallery">
        <?php if (!empty($images_array)): ?>
            <?php foreach ($images_array as $image): ?>
                <img src="<?php echo htmlspecialchars($image); ?>" alt="Service Image">
            <?php endforeach; ?>
        <?php else: ?>
            <p>No images found.</p>
        <?php endif; ?>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Navbar integration
        var navbarContainer = document.getElementById('navbar-container');
        fetch('navbar.html')
            .then(response => response.text())
            .then(data => {
                navbarContainer.innerHTML = data;
                // Execute any JavaScript code from the navbar.html file
                const hamburgerIcon = navbarContainer.querySelector('.hamburger-icon');
                const closeIcon = navbarContainer.querySelector('.close-icon');
                const navMenu = navbarContainer.querySelector('.nav');

                hamburgerIcon.addEventListener('click', function() {
                    navMenu.classList.toggle('active');
                    hamburgerIcon.style.display = 'none';
                    closeIcon.style.display = 'block';
                });

                closeIcon.addEventListener('click', function() {
                    navMenu.classList.remove('active');
                    hamburgerIcon.style.display = 'block';
                    closeIcon.style.display = 'none';
                });
            })
            .catch(error => {
                console.error('Error fetching navbar:', error);
            });

        // Video embedding functionality
        var thumbnailWrappers = document.querySelectorAll('.video-thumbnail-wrapper');
        
        function getEmbedHtml(url) {
            if (url.includes('youtube.com/watch?v=')) {
                var embedUrl = url.replace('watch?v=', 'embed/');
                return '<iframe src="' + embedUrl + '" frameborder="0" allowfullscreen></iframe>';
            } else if (url.includes('youtu.be/')) {
                var embedUrl = url.replace('youtu.be/', 'youtube.com/embed/');
                return '<iframe src="' + embedUrl + '" frameborder="0" allowfullscreen></iframe>';
            } else if (url.includes('youtube.com/shorts/')) {
                var embedUrl = url.replace('shorts/', 'embed/shorts/');
                return '<iframe src="' + embedUrl + '" frameborder="0" allowfullscreen></iframe>';
            } else if (url.includes('instagram.com/')) {
                return '<iframe src="' + url + '" frameborder="0" allowfullscreen></iframe>';
            } else {
                return '<video controls><source src="' + url + '" type="video/mp4">Your browser does not support the video tag.</video>';
            }
        }

        thumbnailWrappers.forEach(function (wrapper) {
            wrapper.addEventListener('click', function () {
                var url = wrapper.getAttribute('data-url');
                var embedHtml = getEmbedHtml(url);
                document.getElementById('main-video').innerHTML = embedHtml;
            });
        });
    });
</script>
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.2/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

</body>
</html>
