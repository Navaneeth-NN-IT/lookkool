<?php
require 'connection.php'; // Use require for better error handling
include 'header.php';

// Ensure the user is logged in before showing the page
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// =========================================================================
//  LOGIC TO FETCH ORDER HISTORY FROM THE DATABASE
// =========================================================================

// STEP 1: Fetch all unique orders for the user from the `orders` table.
$ordersQuery = $pdo->prepare("
    SELECT order_id, razorpay_order_id, order_date, total_amount, status
    FROM orders
    WHERE user_id = :user_id
    ORDER BY order_date DESC
");
$ordersQuery->execute(['user_id' => $user_id]);
$userOrders = $ordersQuery->fetchAll(PDO::FETCH_ASSOC);

// STEP 2: For each unique order, fetch its associated items from `order_items`.
foreach ($userOrders as $key => $order) {
    $itemsQuery = $pdo->prepare("
        SELECT
            oi.quantity,
            oi.price_per_unit,
            p.product_name,
            pv.color,
            pv.size,
            (SELECT pi.image_path
             FROM productimages pi
             JOIN productvariants pv_img ON pi.variant_id = pv_img.variant_id
             WHERE pv_img.product_id = p.product_id AND pv_img.color = pv.color
             ORDER BY pi.image_id ASC
             LIMIT 1) AS image_path
        FROM order_items oi
        JOIN products p ON oi.product_id = p.product_id
        JOIN productvariants pv ON oi.variant_id = pv.variant_id
        WHERE oi.order_id = :order_id
    ");
    $itemsQuery->execute(['order_id' => $order['order_id']]);
    
    // Add the list of items to the order array.
    $userOrders[$key]['items'] = $itemsQuery->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Look Kool</title>
    <link rel="shortcut icon" href="images1/Logo.jpg" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://kit.fontawesome.com/5dadae7ae0.js" crossorigin="anonymous"></script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&family=Inter:wght@400;500&display=swap');

        :root {
            --primary-color: #470B49;
            --font-heading: 'Poppins', sans-serif;
            --font-body: 'Inter', sans-serif;
            --text-dark: #212529;
            --text-light: #6c757d;
            --border-color: #e9ecef;
            --background-light: #f8f9fa;
        }

        body {
            font-family: var(--font-body);
            background-color: var(--background-light);
        }

        .orders-container {
            max-width: 900px;
            margin: 40px auto;
            padding: 0 15px;
        }

        .page-header {
            font-family: var(--font-heading);
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 30px;
            text-align: center;
        }

        .order-card {
            background-color: #fff;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            overflow: hidden;
            transition: box-shadow 0.3s ease;
        }

        .order-card:hover {
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
        }

        .order-header {
            padding: 15px 20px;
            background-color: #fdfaff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border-color);
            flex-wrap: wrap;
        }

        .order-header-details {
            display: flex;
            gap: 25px;
            font-size: 0.9rem;
            flex-wrap: wrap;
        }

        .order-header-details span {
            color: var(--text-light);
        }

        .order-header-details strong {
            color: var(--text-dark);
            font-weight: 600;
        }

        .order-id {
            font-size: 0.9rem;
            color: var(--text-light);
            text-align: right;
            margin-top: 5px;
        }

        .order-body {
            padding: 20px;
        }

        .order-product {
            display: flex;
            align-items: center;
            gap: 15px;
            padding-bottom: 15px;
            margin-bottom: 15px;
            border-bottom: 1px solid #f0f0f0;
        }

        .order-product:last-child {
            border-bottom: none;
            padding-bottom: 0;
            margin-bottom: 0;
        }

        .order-product-image img {
            width: 70px;
            height: 70px;
            object-fit: cover;
            border-radius: 6px;
        }

        .order-product-info {
            flex-grow: 1;
        }

        .product-name {
            font-weight: 600;
            color: var(--text-dark);
        }

        .product-meta {
            font-size: 0.9em;
            color: var(--text-light);
            margin-top: 4px;
        }

        .order-product-price {
            font-weight: 500;
            font-size: 1.05rem;
            color: var(--text-dark);
        }

        .empty-orders-message {
            text-align: center;
            padding: 50px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        
        .empty-orders-message i {
            font-size: 3rem;
            color: var(--primary-color);
            opacity: 0.6;
            margin-bottom: 15px;
        }

        @media (max-width: 768px) {
            .order-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            .order-id {
                align-self: flex-end;
            }
            .order-product {
                align-items: flex-start;
            }
            .order-product-price {
                margin-top: 5px;
                align-self: flex-end;
            }
        }
    </style>
</head>
<body>

<div class="container orders-container">
    <h1 class="page-header">My Orders</h1>

    <?php if (empty($userOrders)): ?>
        <div class="empty-orders-message">
            <i class="fas fa-box-open"></i>
            <p class="lead">You have not placed any orders yet.</p>
            <p class="text-muted">When you do, your orders will appear here.</p>
            <a href="allproducts.php" class="btn btn-primary mt-3" style="background-color: var(--primary-color); border:none;">Start Shopping</a>
        </div>
    <?php else: ?>
        <?php foreach ($userOrders as $order): ?>
        <div class="order-card">
            <div class="order-header">
                <div class="order-header-details">
                    <div>
                        <span>Order Date</span><br>
                        <strong><?= date('d M, Y', strtotime($order['order_date'])) ?></strong>
                    </div>
                    <div>
                        <span>Total</span><br>
                        <strong>₹<?= number_format($order['total_amount'], 2) ?></strong>
                    </div>
                    <div>
                        <span>Status</span><br>
                        <strong><?= htmlspecialchars(ucfirst($order['status'])) ?></strong>
                    </div>
                </div>
                <div class="order-id">
                    Order #LK<?= htmlspecialchars($order['order_id']) ?>
                </div>
            </div>
            <div class="order-body">
                <?php foreach ($order['items'] as $item): ?>
                <div class="order-product">
                    <div class="order-product-image">
                        <img src="<?= htmlspecialchars($item['image_path'] ?? 'images1/default.jpg') ?>" alt="<?= htmlspecialchars($item['product_name']) ?>">
                    </div>
                    <div class="order-product-info">
                        <div class="product-name"><?= htmlspecialchars($item['product_name']) ?></div>
                        <div class="product-meta">
                            Color: <?= htmlspecialchars($item['color']) ?> | Size: <?= htmlspecialchars($item['size']) ?> | Qty: <?= htmlspecialchars($item['quantity']) ?>
                        </div>
                    </div>
                    <div class="order-product-price">
                        ₹<?= number_format($item['price_per_unit'] * $item['quantity'], 2) ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>