<?php
// Include your database connection
include('connection.php');

// Check if the request is a POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate input data (productId and quantity)
    if (isset($_POST['productId']) && isset($_POST['quantity'])) {
        $productId = $_POST['productId'];
        $quantity = $_POST['quantity'];

        try {
            // Update quantity in the cart table
            $sqlUpdate = "UPDATE cart SET quantity = ? WHERE product_id = ?";
            $stmtUpdate = $pdo->prepare($sqlUpdate);
            $stmtUpdate->execute([$quantity, $productId]);

            // Respond with success message
            echo json_encode(['status' => 'success', 'message' => 'Quantity updated successfully']);
        } catch (PDOException $e) {
            // Log or handle database errors
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
        }
    } else {
        // Respond with error if required parameters are missing
        echo json_encode(['status' => 'error', 'message' => 'Missing productId or quantity']);
    }
} else {
    // Respond with error for unsupported request method
    echo json_encode(['status' => 'error', 'message' => 'Unsupported request method']);
}
?>
