<?php
session_start();
include('connection.php');

// Redirect user to login page if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];

if (isset($_POST['product_ids'], $_POST['product_quantities'], $_POST['selected_colors'], $_POST['selected_sizes'])) {
    $productIds = $_POST['product_ids'];
    $productQuantities = $_POST['product_quantities'];
    $productColors = $_POST['selected_colors'];
    $productSizes = $_POST['selected_sizes'];

    $razorpayPaymentId = $_POST['razorpay_payment_id'];
    $razorpayOrderId = $_POST['razorpay_order_id'];
    $razorpaySignature = $_POST['razorpay_signature'];

    // Verify the payment signature using Razorpay's API
    $apiKey = 'rzp_test_sk8YF416YqOFEu';
    $apiSecret = 'ZYluRE95GtaFLBrNJ59pzZyX';

    // Generate the expected signature
    $generatedSignature = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, $apiSecret);

    if ($generatedSignature !== $razorpaySignature) {
        echo "Invalid payment signature.";
        exit;
    }

    // Prepare the query to insert orders for each product
    $stmt = $pdo->prepare("INSERT INTO orders (user_id, product_id, quantity, total_amount, payment_method, size, payment_id, order_id, color) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

    try {
        // Begin a transaction
        $pdo->beginTransaction();

        // Iterate over each product in the cart
        foreach ($productIds as $index => $productId) {
            // Validate product quantity for each product ID using the productId as the key
            if (isset($productQuantities[$productId]) && is_numeric($productQuantities[$productId]) && intval($productQuantities[$productId]) > 0) {
                $quantity = intval($productQuantities[$productId]);
                $color = isset($productColors[$productId]) ? $productColors[$productId] : '';
                $size = isset($productSizes[$productId]) ? $productSizes[$productId] : '';

                // Retrieve product details from the database
                $stmtProduct = $pdo->prepare("SELECT * FROM products WHERE ID = ?");
                $stmtProduct->execute([$productId]);
                $product = $stmtProduct->fetch(PDO::FETCH_ASSOC);

                if ($product) {
                    $totalAmount = $product['PRICE'] * $quantity;

                    // Insert order details into the orders table
                    $stmt->execute([$userId, $productId, $quantity, $totalAmount, 'Razorpay', $size, $razorpayPaymentId, $razorpayOrderId, $color]);
                } else {
                    throw new Exception("Product with ID $productId not found.");
                }
            } else {
                throw new Exception("Invalid quantity specified for product ID $productId.");
            }
        }

        // Commit the transaction
        $pdo->commit();

        // Clear the cart session if applicable
        // unset($_SESSION['cart']);

        // Redirect user to a confirmation page or any other desired location
        header("Location: order_confirmation.php");
        exit;
    } catch (Exception $e) {
        // Rollback the transaction on error
        $pdo->rollBack();
        echo "Failed to place order: " . $e->getMessage();
        exit;
    }
} else {
    echo "Failed to place order. Missing required data.";
    exit;
}
?>
