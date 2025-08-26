<?php
session_start();
include('connection.php');

// Check if user is logged in and is an admin
// if (!isset($_SESSION['user_id']) || $_SESSION['is_admin'] !== 1) {
//     header("Location: login.php");
//     exit;
// }

// Fetch all categories from the database
$stmt = $pdo->query("SELECT * FROM categories");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Get form data
    $productName = $_POST['productName'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $categoryId = $_POST['categoryId']; // Use the selected category ID
    $color = $_POST['color'];
    $brand = $_POST['brand'];
    $specification = $_POST['specification'];
    $warrantyInfo = $_POST['warrantyInfo'];

    // File upload handling
    $imageNames = []; // Initialize an empty array to store image names
    foreach ($_FILES['images']['tmp_name'] as $index => $tmpName) {
        $targetDir = "images/";
        $imageName = basename($_FILES["images"]["name"][$index]);
        $targetFile = $targetDir . $imageName;
        move_uploaded_file($_FILES["images"]["tmp_name"][$index], $targetFile);
        $imageNames[] =$targetFile; // Store the image name in the array
    }

    // Convert array of image names to comma-separated string
    $imageNamesString = implode(",", $imageNames);

    // Insert new product details into the database
    $stmt = $pdo->prepare("INSERT INTO products (PRODUCT_NAME, DESCRIPTION, PRICE, category_id, color, brand, specification, warranty_info, IMAGE, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
    $stmt->execute([$productName, $description, $price, $categoryId, $color, $brand, $specification, $warrantyInfo, $imageNamesString]);

    // Redirect to product listing page after insertion
    header("Location: admin.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>

<body>
    <div class="container">
        <h2>Add New Product</h2>
        <form method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="productName">Product Name:</label>
                <input type="text" class="form-control" id="productName" name="productName" required>
            </div>

            <div class="form-group">
                <label for="description">Description:</label>
                <textarea class="form-control" id="description" name="description" rows="3" ></textarea>
            </div>
            <div class="form-group">
                <label for="price">Price:</label>
                <input type="number" class="form-control" id="price" name="price" step="0.01" required>
            </div>
            <div class="form-group">
                <label for="categoryId">Category:</label>
                <select class="form-control" id="categoryId" name="categoryId" required>
                    <?php foreach ($categories as $category): ?>
                    <option value="<?php echo $category['category_id']; ?>"><?php echo $category['category_name']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="color">Color:</label>
                <input type="text" class="form-control" id="color" name="color" required>
            </div>
            <div class="form-group">
                <label for="brand">Brand:</label>
                <input type="text" class="form-control" id="brand" name="brand" >
            </div>
            <div class="form-group">
                <label for="specification">Specification:</label>
                <textarea class="form-control" id="specification" name="specification" rows="3" ></textarea>
            </div>
            <div class="form-group">
                <label for="warrantyInfo">Warranty Info:</label>
                <textarea class="form-control" id="warrantyInfo" name="warrantyInfo" rows="3" ></textarea>
            </div>
            <div class="form-group">
                <label for="images">Product Images:</label>
                <input type="file" class="form-control-file" id="images" name="images[]" multiple required>
                <small class="form-text text-muted">Select multiple images by pressing Ctrl (Cmd on Mac) while
                    clicking.</small>
            </div>
            <button type="submit" class="btn btn-primary">Submit</button>
        </form>
    </div>
</body>

</html>