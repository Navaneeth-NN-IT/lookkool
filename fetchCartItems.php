<?php
session_start();
require 'connection.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // Fetch the cart items
    $query = $pdo->prepare("
    SELECT 
        c.cart_id,
        c.product_id,
        c.color,
        c.size,
        c.quantity,
        p.product_name,
        p.base_price,
        pv.stock_count,
        (SELECT pi.image_path 
         FROM productimages pi 
         WHERE pi.variant_id = pv.variant_id 
         LIMIT 1) AS image_path
    FROM cart c
    JOIN products p ON c.product_id = p.product_id
    JOIN productvariants pv ON pv.product_id = c.product_id AND pv.color = c.color
    WHERE c.user_id = :user_id
    GROUP BY c.cart_id
    ");

    $query->execute(['user_id' => $user_id]);
    $cartItems = $query->fetchAll(PDO::FETCH_ASSOC);

    // Generate HTML output for each cart item
    if (count($cartItems) > 0) {
        foreach ($cartItems as $item) {
            echo '<div class="cart-item" data-cart-id="' . htmlspecialchars($item['cart_id']) . '">';
            echo '<img src="' . htmlspecialchars($item['image_path'] ?? 'default_image.jpg') . '" alt="Product Image">';
            echo '<div class="cart-item-details">';
            echo '<div class="cart-item-name fw-bold">' . htmlspecialchars($item['product_name']) . '</div>';
            echo '<div class="cart-item-meta">Color: ' . htmlspecialchars($item['color']) . '</div>';
            echo '<div class="size">';
          
            echo '<div class="cart-item-meta">Size: ' . htmlspecialchars($item['size']) . '</div>';
            echo '</div>';
            echo '<div class="cart-item-meta">Price: ₹' . htmlspecialchars($item['base_price']) . '</div>';
            echo '</div>';
            echo '<div class="cart-item-actions">';
            echo '<div class="cart-item-meta">';
            if ($item['stock_count'] < $item['quantity']) {
                echo '<span class="text-danger">Out of Stock</span>';
            } else {
                echo '<span>Stock Available: ' . htmlspecialchars($item['stock_count']) . '</span>';
            }
            echo '</div>';
            echo '<div class="quantity-control d-flex align-items-center">';
            echo '<button class="btn decrease-btn" data-cart-id="' . htmlspecialchars($item['cart_id']) . '" style="border: none;"><i class="fas fa-minus"></i></button>';
            echo '<span class="quantity-display mx-2">' . htmlspecialchars($item['quantity']) . '</span>';
            echo '<button class="btn increase-btn" data-cart-id="' . htmlspecialchars($item['cart_id']) . '" style="border: none;"><i class="fas fa-plus"></i></button>';
            echo '</div>';
            echo '<div class="remove-btn mt-2" data-cart-id="' . htmlspecialchars($item['cart_id']) . '">Remove</div>';
            echo '</div>';
            echo '</div>';
        }
    } else {
        echo '<p>Your cart is empty.</p>';
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error fetching cart items: ' . $e->getMessage()]);
    exit;
}
?>
