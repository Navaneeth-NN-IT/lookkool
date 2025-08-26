<?php
session_start();

// Check if user_id is set in the session
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['redirect' => 'login.php']);
    exit;
}

$userId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['productId'])) {
    $productId = $_POST['productId'];

    if (!is_numeric($productId)) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid Product ID']);
        exit;
    }

    include 'connection.php';

    try {
        $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id) VALUES (?, ?)");
        $result = $stmt->execute([$userId, $productId]);

        if ($result) {
            echo json_encode(['success' => true]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to add product to cart.']);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Product ID not provided']);
}
?>
