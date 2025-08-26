<?php
session_start();
include('connection.php');

// Check if product ID is provided in the URL
if (!isset($_GET['id'])) {
    header("Location: admin.php");
    exit;
}

// Get product ID from the URL
$productId = $_GET['id'];

// Fetch product details from the database
$stmt = $pdo->prepare("SELECT * FROM products WHERE ID = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if product exists
if (!$product) {
    header("Location: admin.php");
    exit;
}

// Extract image file names from the IMAGE column
$productImages = explode(",", $product['IMAGE']);

// Fetch all categories from the database
$stmt = $pdo->query("SELECT * FROM categories");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Get form data
    $productName = $_POST['productName'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $categoryId = $_POST['categoryId'];
    $color = $_POST['color'];
    $brand = $_POST['brand'];
    $specification = $_POST['specification'];
    $warrantyInfo = $_POST['warrantyInfo'];
    $status = $_POST['change_status'];
    $productId = $_POST['productId'];

    // Fetch current product images
    $stmt = $pdo->prepare("SELECT IMAGE FROM products WHERE ID = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    $currentImages = explode(",", $product['IMAGE']);

    // Handle new image uploads
    if (!empty($_FILES['productImages']['name'][0])) {
        foreach ($_FILES['productImages']['name'] as $index => $imageName) {
            $targetDir = "images/";
            $fileExtension = pathinfo($imageName, PATHINFO_EXTENSION);
            $randomFileName = rand(10000, 99999) . '.' . $fileExtension;
            $targetFile = $targetDir . $randomFileName;
            move_uploaded_file($_FILES["productImages"]["tmp_name"][$index], $targetFile);
            $currentImages[] = $targetFile;
        }
    }

    // Update product details and images in the database
   // Update product details and images in the database
$updatedImages = implode(",", $currentImages);

// Remove leading comma if it exists
$updatedImages = ltrim($updatedImages, ',');

$stmt = $pdo->prepare("UPDATE products SET PRODUCT_NAME = ?, DESCRIPTION = ?, PRICE = ?, category_id = ?, color = ?, brand = ?, specification = ?, warranty_info = ?, is_active = ?, IMAGE = ? WHERE ID = ?");
$stmt->execute([$productName, $description, $price, $categoryId, $color, $brand, $specification, $warrantyInfo, $status, $updatedImages, $productId]);


    // Redirect to product listing page after update
    header("Location: edit_product.php?id=" . $productId);
    exit;
}

// Handle image deletion
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['deleteImageId'])) {
    $deleteImageId = $_POST['deleteImageId'];

    // Fetch current product images
    $stmt = $pdo->prepare("SELECT IMAGE FROM products WHERE ID = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    $currentImages = explode(",", $product['IMAGE']);

    // Remove the selected image
    if (($key = array_search($deleteImageId, $currentImages)) !== false) {
        unset($currentImages[$key]);
        $updatedImages = implode(",", $currentImages);

        // Update product images in the database
        $stmt = $pdo->prepare("UPDATE products SET IMAGE = ? WHERE ID = ?");
        $stmt->execute([$updatedImages, $productId]);

        // Delete the image file from the server
        if (file_exists($deleteImageId)) {
            unlink($deleteImageId);
        }

        echo "Image deleted successfully";
    } else {
        echo "Image not found";
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>

<body>
    <div class="container">
        <h2>Edit Product</h2>
        <form method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="productName">Product Name:</label>
                <input type="text" class="form-control" id="productName" name="productName"
                    value="<?php echo $product['PRODUCT_NAME']; ?>">
            </div>
            <div class="form-group">
                <label for="description">Description:</label>
                <textarea class="form-control" id="description" name="description"
                    rows="3"><?php echo $product['DESCRIPTION']; ?></textarea>
            </div>
            <div class="form-group">
                <label for="price">Price:</label>
                <input type="number" class="form-control" id="price" name="price"
                    value="<?php echo $product['PRICE']; ?>" step="0.01">
            </div>
            <div class="form-group">
                <label for="categoryId">Category:</label>
                <select class="form-control" id="categoryId" name="categoryId">
                    <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['category_id']; ?>"
                        <?php echo ($category['category_id'] === $product['category_id']) ? 'selected' : ''; ?>>
                        <?php echo $category['category_name']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="color">Color:</label>
                <input type="text" class="form-control" id="color" name="color"
                    value="<?php echo $product['color']; ?>">
            </div>
            <div class="form-group">
                <label for="brand">Brand:</label>
                <input type="text" class="form-control" id="brand" name="brand"
                    value="<?php echo $product['brand']; ?>">
            </div>
            <div class="form-group">
                <label for="specification">Specification:</label>
                <textarea class="form-control" id="specification" name="specification"
                    rows="3"><?php echo $product['specification']; ?></textarea>
            </div>
            <div class="form-group">
                <label for="warrantyInfo">Warranty Info:</label>
                <textarea class="form-control" id="warrantyInfo" name="warrantyInfo"
                    rows="3"><?php echo $product['warranty_info']; ?></textarea>
            </div>
            <div class="form-group">
                <label for="productStatus">Product Status:</label>
                <select class="form-control" id="productStatus" name="change_status">
                    <option value="0" <?php echo ($product['is_active'] == 0) ? 'selected' : ''; ?>>Active</option>
                    <option value="1" <?php echo ($product['is_active'] == 1) ? 'selected' : ''; ?>>Disabled</option>
                </select>
            </div>

            <!-- Product Image -->
            <div class="form-group">
                <label for="productImages">Product Images:</label>
                <div class="row">
                    <?php foreach ($productImages as $index => $image): ?>
                    <div class="col-md-3">
                        <div class="image-container mb-2" data-image-id="<?php echo htmlspecialchars($image); ?>">
                            <img src="<?php echo htmlspecialchars($image); ?>" alt="No image" height="100">
                            <div class="mt-2">
                                <button type="button" class="btn btn-danger btn-sm mt-2 delete-image"
                                    data-image-id="<?php echo htmlspecialchars($image); ?>">Delete</button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="form-group">
                <input type="file" class="form-control-file" id="productImages" name="productImages[]" multiple>
            </div>

            <input type="hidden" name="productId" value="<?php echo $product['ID']; ?>">
            <button type="submit" class="btn btn-primary mt-2">Submit</button>
        </form>
    </div>
    <script>
     document.addEventListener('DOMContentLoaded', function() {
        const deleteButtons = document.querySelectorAll('.delete-image');
        const productId = document.querySelector('input[name="productId"]').value;

        deleteButtons.forEach(function(button) {
            button.addEventListener('click', function() {
                const imageId = this.dataset.imageId;
                if (imageId && productId) {
                    fetch('delete_image.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({ deleteImageId: imageId, productId: productId })
                    })
                    .then(response => response.text())
                    .then(data => {
                        if (data === 'Image deleted successfully') {
                            this.closest('.image-container').remove();
                        } else {
                            console.error('Error deleting image:', data);
                        }
                    })
                    .catch(error => {
                        console.error('Error deleting image:', error);
                    });
                }
            });
        });
    });
    </script>
</body>

</html>
