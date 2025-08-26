<?php
// Include connection file

if (!defined('IS_ADMIN_PATH')) {
    // If not defined, redirect to the main admin page or show an error
    die("Direct access is not permitted.");
    // Alternatively, you could redirect them:
    // header("Location: admin.php");
    // exit();
}
require_once 'connection.php';

// Initialize variables for form data and messages
$product_name = $description = $category_id = $base_price = $product_code = '';
$is_active = 0; // default to not active, will be updated from form
$success_message = ''; // To hold success or error messages


// Check if the form has been submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get form data and sanitize it
        $product_name = $_POST['product_name'];
        $description = $_POST['description'];
        $category_id = $_POST['category_id'];
        $base_price = $_POST['base_price'];
        $product_code = $_POST['product_code']; // Get the new product code
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        // =========================================================================
        // THE FIX: Add 2% and then use ceil() to round the result UP 
        // to the nearest whole number (e.g., 867.60 becomes 868).
        // =========================================================================
        $calculated_price = $base_price + ($base_price * 0.02);
        $final_price = ceil($calculated_price);

        // Prepare the insert query with the new product_code column
        $sql = "INSERT INTO products (product_name, description, category_id, base_price, is_active, product_code)
                VALUES (:product_name, :description, :category_id, :base_price, :is_active, :product_code)";

        $stmt = $pdo->prepare($sql);
        
        // Execute the query with all parameters, using the new final_price
        $stmt->execute([
            ':product_name' => $product_name,
            ':description' => $description,
            ':category_id' => $category_id,
            ':base_price' => $final_price, // Use the rounded-up final price
            ':is_active' => $is_active,
            ':product_code' => $product_code // Bind the new product code
        ]);

        // Set success message
        $success_message = 'Product added successfully!';

        // Clear form fields after successful submission
        $product_name = $description = $category_id = $base_price = $product_code = '';

    } catch (Exception $e) {
        // Handle any exceptions and display an error
        $success_message = 'Error: ' . $e->getMessage();
    }
}
// Fetch categories for the dropdown menu
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .form-container {
            max-width: 600px;
            margin: 0 auto;
            padding: 30px;
            background-color: #f9f9f9;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body>

<div class="container mt-5">
    <h2 class="text-center mb-4">Add New Product</h2>

    <?php if ($success_message): ?>
        <div class="alert <?= strpos($success_message, 'Error') === 0 ? 'alert-danger' : 'alert-success' ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($success_message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="form-container">
        <form action="" method="POST">
            <div class="mb-3">
                <label for="productName" class="form-label">Product Name</label>
                <input type="text" class="form-control" id="productName" name="product_name" required value="<?= htmlspecialchars($product_name) ?>">
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control" id="description" name="description" rows="4" required><?= htmlspecialchars($description) ?></textarea>
            </div>

            <!-- New Field for Product Code -->
            <div class="mb-3">
                <label for="productCode" class="form-label">Product Code</label>
                <input type="text" class="form-control" id="productCode" name="product_code" required value="<?= htmlspecialchars($product_code) ?>">
            </div>

            <div class="mb-3">
                <label for="category" class="form-label">Category</label>
                <select class="form-select" id="category" name="category_id" required>
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= $category['category_id'] ?>" <?= $category['category_id'] == $category_id ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label for="basePrice" class="form-label">Base Price</label>
                <input type="number" class="form-control" id="basePrice" name="base_price" step="0.01" required value="<?= htmlspecialchars($base_price) ?>">
            </div>
            
            <!-- is_active checkbox is missing from the original form, but you handle it in POST. 
                 It's good practice to add it to the form if the user should control it.
                 I am adding it here for completeness. -->
            <div class="mb-3 form-check">
                <input type="checkbox" class="form-check-input" id="isActive" name="is_active" value="1" checked>
                <label class="form-check-label" for="isActive">Product is Active</label>
            </div>


            <div class="text-center">
                <button type="submit" class="btn btn-primary">Add Product</button>
            </div>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>