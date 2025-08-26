<?php
session_start();
include('connection.php');

$userId = $_SESSION['user_id'] ?? null;
$productId = $_POST['productId'] ?? null;
$quantity = $_POST['quantity'] ?? null;


if ($userId && $productId && $quantity ) {
  echo "User ID: $userId, Product ID: $productId, Quantity: $quantity"; // Debugging statement

  try {
    // Check if the product is already in the cart
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$userId, $productId]);
    $isInCart = $stmt->fetchColumn() > 0;

    if ($isInCart) {
      // If the product is already in the cart, send 'in_cart' response
      echo 'in_cart';
    } else {
      // If the product is not in the cart, insert it into the cart table
      $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?, ?)");
      $stmt->execute([$userId, $productId, $quantity]);
      echo 'added_to_cart';
    }
  } catch (PDOException $e) {
    echo 'error';
    echo 'Error: ' . $e->getMessage(); // Debugging statement
  }
} else {
  echo 'error';
}
?>