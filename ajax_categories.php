<?php
require_once 'connection.php';

header('Content-Type: application/json');

$response = [
    'success' => false,
    'message' => '',
    'data' => [],
];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Add a new category
        if (isset($_POST['category_name'])) {
            $categoryName = trim($_POST['category_name']);
            $stmt = $pdo->prepare("INSERT INTO categories (category_name) VALUES (:category_name)");
            $stmt->execute(['category_name' => $categoryName]);

            $response['success'] = true;
            $response['message'] = 'Category added successfully!';
        }

        // Delete a category
        if (isset($_POST['delete_category_id'])) {
            $categoryId = (int)$_POST['delete_category_id'];
            $stmt = $pdo->prepare("DELETE FROM categories WHERE category_id = :category_id");
            $stmt->execute(['category_id' => $categoryId]);

            $response['success'] = true;
            $response['message'] = 'Category deleted successfully!';
        }

        // Fetch all categories
        $categories = $pdo->query("SELECT * FROM categories ORDER BY category_id DESC")->fetchAll();
        $response['data'] = $categories;
    }
} catch (Exception $e) {
    $response['message'] = 'An error occurred: ' . $e->getMessage();
}

echo json_encode($response);
