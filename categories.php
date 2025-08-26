<?php

if (!defined('IS_ADMIN_PATH')) {
    // If not defined, redirect to the main admin page or show an error
    die("Direct access is not permitted.");
    // Alternatively, you could redirect them:
    // header("Location: admin.php");
    // exit();
}
// Include connection file
require_once 'connection.php';

// Fetch all categories for initial page load
$categories = $pdo->query("SELECT * FROM categories ORDER BY category_id DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <h2 class="text-center mb-4">Manage Categories</h2>

    <!-- Success or Error Messages -->
    <div id="messages"></div>

    <!-- Category Form -->
    <div class="card mb-4">
        <div class="card-body">
            <h4 class="card-title">Create Category</h4>
            <form id="categoryForm" method="POST">
                <div class="mb-3">
                    <label for="categoryName" class="form-label">Category Name</label>
                    <input type="text" class="form-control" id="categoryName" name="category_name" required>
                </div>
                <button type="submit" class="btn btn-primary">Add Category</button>
            </form>
        </div>
    </div>

    <!-- Categories List -->
    <div class="card">
        <div class="card-body">
            <h4 class="card-title">Available Categories</h4>
            <?php if (count($categories) > 0): ?>
                <table class="table table-bordered" id="categoriesTable">
                    <thead>
                    <tr>
                        <th>Category Name</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td><?= htmlspecialchars($category['category_name']) ?></td>
                            <td>
                                <button class="btn btn-danger btn-sm delete-btn" data-id="<?= $category['category_id'] ?>">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="text-center">No categories available.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Function to load categories dynamically
    function loadCategories(categories) {
        let rows = '';
        categories.forEach(category => {
            rows += `
                <tr>
                    <td>${category.category_name}</td>
                    <td>
                        <button class="btn btn-danger btn-sm delete-btn" data-id="${category.category_id}">Delete</button>
                    </td>
                </tr>
            `;
        });
        $('#categoriesTable tbody').html(rows);
    }

    // Function to display messages
    function showMessage(message, type = 'success') {
        $('#messages').html(`
            <div class="alert alert-${type}" role="alert">
                ${message}
            </div>
        `);
    }

    // Handle form submission for creating a category
    $('#categoryForm').on('submit', function (e) {
        e.preventDefault();
        const formData = $(this).serialize();

        $.post('ajax_categories.php', formData, function (response) {
            if (response.success) {
                showMessage(response.message);
                loadCategories(response.data);
                $('#categoryForm')[0].reset();
            } else {
                showMessage(response.message, 'danger');
            }
        }, 'json').fail(() => {
            showMessage('An error occurred while processing the request.', 'danger');
        });
    });

    // Handle category deletion
    $(document).on('click', '.delete-btn', function () {
        const categoryId = $(this).data('id');
        $.post('ajax_categories.php', { delete_category_id: categoryId }, function (response) {
            if (response.success) {
                showMessage(response.message);
                loadCategories(response.data);
            } else {
                showMessage(response.message, 'danger');
            }
        }, 'json').fail(() => {
            showMessage('An error occurred while processing the request.', 'danger');
        });
    });
</script>
</body>
</html>
