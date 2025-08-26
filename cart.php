<?php
// 1. BOOTSTRAP THE APPLICATION
session_start();
require "connection.php";

// 2. SECURITY: Redirect if user is not logged in
if (!isset($_SESSION["user_id"])) {
    // We send a JSON response for AJAX calls or redirect for direct access
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        http_response_code(401); // Unauthorized
        echo json_encode(['success' => false, 'message' => 'Please login to proceed.']);
    } else {
        echo "<script>alert('Please login to proceed with the checkout.'); window.location.href = 'login.php';</script>";
    }
    exit();
}

// 3. INCLUDE THE NAVBAR
include 'header.php';

// 4. DATA FETCHING AND PREPARATION
$user_id = $_SESSION["user_id"];
$cart_is_valid_for_checkout = true;
$cartItems = [];
$subtotal = 0;

try {
    $query = $pdo->prepare("
        SELECT 
            c.cart_id, c.product_id, c.color, c.size, c.quantity,
            p.product_name, p.base_price,
            COALESCE(pv.stock_count, 0) AS stock_count,
            (SELECT pi.image_path 
             FROM productimages pi 
             JOIN productvariants pv_img ON pi.variant_id = pv_img.variant_id
             WHERE pv_img.product_id = c.product_id AND pv_img.color = c.color
             ORDER BY pi.image_id ASC
             LIMIT 1) AS image_path
        FROM cart c
        LEFT JOIN products p ON c.product_id = p.product_id
        LEFT JOIN productvariants pv 
            ON pv.product_id = c.product_id 
            AND pv.color = c.color 
            AND pv.size = c.size
        WHERE c.user_id = :user_id
        ORDER BY c.cart_id DESC
    ");
    $query->execute(["user_id" => $user_id]);
    $cartItems = $query->fetchAll(PDO::FETCH_ASSOC);

    // ==========================================================
    // MODIFIED: Calculate subtotal with 3XL price adjustment
    // ==========================================================
    foreach ($cartItems as &$item) { // Use reference to add calculated price
        $price_per_unit = $item['base_price'];
        // NEW: Check if the size is 3XL and add 100 to the price
        if ($item['size'] === '3XL') {
            $price_per_unit += 100;
        }
        $item['final_price_per_unit'] = $price_per_unit; // Store the adjusted price
        $subtotal += $price_per_unit * $item['quantity'];
        
        if ($item['quantity'] > $item['stock_count']) {
            $cart_is_valid_for_checkout = false;
        }
    }
    unset($item); // Unset the reference after the loop

} catch (Exception $e) {
    die("<div class='alert alert-danger m-3'>Error fetching cart items: " . htmlspecialchars($e->getMessage()) . "</div>");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart | Look Kool</title>
    <link rel="shortcut icon" href="images1/Logo.jpg" type="image/x-icon">
    
    <!-- External Stylesheets -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://kit.fontawesome.com/5dadae7ae0.js" crossorigin="anonymous"></script>

    <!-- ========================================================== -->
    <!-- EMBEDDED CSS FOR THE FINAL, RESPONSIVE DESIGN -->
    <!-- ========================================================== -->
    <style>
        body {
            background-color: #ffffff;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }
        .main-container {
            padding-top: 2rem;
            padding-bottom: 4rem;
        }
        .page-title {
            font-weight: 700;
            color: #111;
            font-size: 1.75rem;
        }
        .cart-content-wrapper, .order-summary-wrapper {
            background-color: #f8f9fa;
            border-radius: 0.5rem;
            padding: 1.5rem;
            border: 1px solid #e9ecef;
        }
        .cart-item {
            display: flex;
            padding: 1.5rem 0;
            border-bottom: 1px solid #dee2e6;
        }
        .cart-item:first-child {
            padding-top: 0;
        }
        .cart-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        .product-image {
            width: 90px;
            height: 90px;
            object-fit: cover;
            border-radius: 0.375rem;
        }
        .item-details {
            flex-grow: 1;
            padding-left: 1.5rem;
        }
        .item-name {
            font-weight: 600;
            color: #212529;
            text-decoration: none;
            display: block;
        }
        .item-meta {
            font-size: 0.875rem;
            color: #6c757d;
        }
        .item-price {
            font-weight: 600;
            margin-top: 0.25rem;
        }
        .item-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 1rem;
        }
        .quantity-selector {
            display: flex;
            align-items: center;
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
        }
        .quantity-btn {
            background: none;
            border: none;
            padding: 0.3rem 0.75rem;
            cursor: pointer;
            color: #495057;
        }
        .quantity-display {
            font-weight: 500;
            padding: 0 0.5rem;
        }
        .remove-button {
            background-color: #f1f3f5;
            color: #868e96;
            border: none;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            cursor: pointer;
            transition: background-color 0.2s, color 0.2s;
        }
        .remove-button:hover {
            background-color: #e63946;
            color: white;
        }
        .order-summary-title {
            font-weight: 600;
            font-size: 1.25rem;
            margin-bottom: 1.5rem;
        }
        .summary-line {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
        }
        .summary-line.total {
            font-weight: 700;
            font-size: 1.1rem;
            padding-top: 1rem;
            border-top: 1px solid #dee2e6;
        }
        .checkout-button {
            background-color: #470B49;
            color: white;
            font-weight: 600;
            border: none;
            padding: 0.8rem;
            border-radius: 0.375rem;
            transition: background-color 0.2s;
        }
        .checkout-button:disabled {
            background-color: #adb5bd;
            cursor: not-allowed;
        }
        /* Item invalid state */
        .cart-item-invalid {
            background-color: #fff5f5;
            padding: 1rem !important;
            margin: 0 -1rem;
            border-radius: 0.25rem;
            border: 1px solid #f08080;
        }
        .stock-error-info {
            font-size: 0.8rem;
            font-weight: 500;
            color: #c92a2a;
        }
        /* Empty cart state */
        .empty-cart-display { text-align: center; padding: 2rem; }
        .empty-cart-display i { font-size: 3rem; color: #ced4da; }
        .empty-cart-display h4 { margin-top: 1rem; font-weight: 600; }
        .empty-cart-display p { color: #6c757d; }
    </style>
</head>
<body>

<!-- Modals (Unchanged) -->
<div class="modal fade" id="removeConfirmModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Confirm Removal</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body">Are you sure you want to remove this item?</div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="button" class="btn btn-danger" id="confirmRemoveBtn">Remove</button></div></div></div></div>
<div class="modal fade" id="stockErrorModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Stock Issue</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><p id="stockErrorModalMessage"></p></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button></div></div></div></div>

<div class="container main-container">
    <h1 class="page-title mb-4">My Cart</h1>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="cart-content-wrapper">
                <?php if (empty($cartItems)): ?>
                    <div class="empty-cart-display">
                        <i class="fas fa-shopping-cart"></i>
                        <h4>Your cart is empty</h4>
                        <p>Add some items to get started.</p>
                        <a href="index.php" class="btn checkout-button mt-2">Continue Shopping</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($cartItems as $item): ?>
                        <?php
                            $stock = (int)$item['stock_count'];
                            $quantity = (int)$item['quantity'];
                            $isInvalid = ($quantity > $stock);
                        ?>
                        <div class="cart-item <?= $isInvalid ? 'cart-item-invalid' : '' ?>" data-cart-id="<?= $item['cart_id'] ?>">
                            <!-- Image container -->
                            <div>
                                <img src="<?= htmlspecialchars($item["image_path"] ?? "images1/default.jpg") ?>" alt="" class="product-image">
                            </div>
                            <!-- Details container -->
                            <div class="item-details">
                                <a href="productdet.php?product_id=<?= htmlspecialchars($item['product_id']) ?>" class="item-name"><?= htmlspecialchars($item['product_name']) ?></a>
                                <div class="item-meta">
                                    <?= htmlspecialchars($item['color']) ?> / <?= htmlspecialchars($item['size']) ?>
                                    <!-- NEW: Show price increase info for 3XL -->
                                    <?php if ($item['size'] === '3XL'): ?>
                                        <span class="text-success small">(+ ₹100.00)</span>
                                    <?php endif; ?>
                                </div>
                                <div class="item-price">
                                    <!-- MODIFIED: Display the calculated final price, not the base price -->
                                    ₹<?= number_format($item['final_price_per_unit'], 2) ?>
                                </div>
                                <div class="item-actions">
                                    <div class="quantity-selector">
                                        <button class="quantity-btn decrease-btn" data-cart-id="<?= $item['cart_id'] ?>"><i class="fas fa-minus"></i></button>
                                        <span class="quantity-display"><?= $quantity ?></span>
                                        <button class="quantity-btn increase-btn" data-cart-id="<?= $item['cart_id'] ?>" <?= ($quantity >= $stock) ? 'disabled' : '' ?>><i class="fas fa-plus"></i></button>
                                    </div>
                                    <button class="remove-button" title="Remove item" data-cart-id="<?= $item['cart_id'] ?>">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <?php if ($isInvalid): ?>
                                    <div class="mt-2 stock-error-info">
                                        Quantity exceeds available stock of <?= $stock ?>.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($cartItems)): ?>
        <div class="col-lg-4">
            <div class="order-summary-wrapper">
                <h3 class="order-summary-title">Order Summary</h3>
                <div class="summary-line">
                    <span>Subtotal</span>
                    <span>₹<?= number_format($subtotal, 2) ?></span>
                </div>
                <div class="summary-line">
                    <span>Shipping</span>
                    <span class="text-muted">Calculated at checkout</span>
                </div>
                <div class="summary-line total">
                    <span>Estimated Total</span>
                    <span>₹<?= number_format($subtotal, 2) ?></span>
                </div>
                <button class="btn checkout-button w-100 mt-3" <?= !$cart_is_valid_for_checkout ? 'disabled' : '' ?>>
                    Proceed to Checkout
                </button>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- SCRIPT LIBRARIES -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- CUSTOM JAVASCRIPT FOR THIS PAGE (UNCHANGED) -->
<script>
$(document).ready(function () {
    function refreshPage() {
        location.reload();
    }

    // Update quantity
    $('.quantity-btn').on('click', function () {
        const cartId = $(this).data('cart-id');
        let currentQuantity = parseInt($(this).siblings('.quantity-display').text());
        
        $(this).closest('.quantity-selector').find('button').prop('disabled', true);
        
        currentQuantity += $(this).hasClass('increase-btn') ? 1 : -1;
        currentQuantity = Math.max(1, currentQuantity);
        
        $.ajax({
            url: 'updateCart.php', method: 'POST',
            data: { cart_id: cartId, quantity: currentQuantity }, dataType: 'json'
        }).done(response => response.success ? refreshPage() : alert(response.message || 'Error updating.'));
    });

    // Show remove confirmation
    $('.remove-button').on('click', function () {
        $('#confirmRemoveBtn').data('cart-id', $(this).data('cart-id'));
        $('#removeConfirmModal').modal('show');
    });

    // Handle final removal
    $('#confirmRemoveBtn').on('click', function () {
        $('#removeConfirmModal').modal('hide');
        $.ajax({
            url: 'removeFromCart.php', method: 'POST',
            data: { cart_id: $(this).data('cart-id') }, dataType: 'json'
        }).done(response => response.success ? refreshPage() : alert(response.message || 'Error removing item.'));
    });

    // Checkout validation
    $('.checkout-button').on('click', function () {
        $.ajax({
            url: 'validateStock.php', method: 'POST', dataType: 'json'
        }).done(data => {
            if (data.success) {
                window.location.href = 'checkout.php';
            } else {
                $('#stockErrorModalMessage').text(data.message || 'An item in your cart is out of stock.');
                $('#stockErrorModal').modal('show');
            }
        });
    });
});
</script>

</body>
</html>