<?php
session_start();
require "connection.php";

header('Content-Type: application/json');

$response = ['success' => false, 'message' => 'An unknown error occurred.'];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception("Invalid request method.");
    if (!isset($_SESSION['user_id'])) throw new Exception("You must be logged in to apply a coupon.");

    $userId = $_SESSION['user_id'];
    $couponCode = strtoupper(trim($_POST['couponCode'] ?? ''));
    $clientCartItems = json_decode($_POST['cartItems'] ?? '[]', true);

    if (empty($couponCode) || empty($clientCartItems) || json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Coupon code or cart data is missing or invalid.");
    }

    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE code = :code AND is_active = 1 AND (valid_from IS NULL OR valid_from <= NOW()) AND (valid_till IS NULL OR valid_till >= NOW())");
    $stmt->execute(['code' => $couponCode]);
    $coupon = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$coupon) throw new Exception("This coupon code is invalid, has expired, or is not active.");

    if ($coupon['usage_limit_total'] !== null) {
        $usageStmt = $pdo->prepare("SELECT COUNT(*) FROM coupon_usage WHERE coupon_id = ?");
        $usageStmt->execute([$coupon['id']]);
        if ($usageStmt->fetchColumn() >= $coupon['usage_limit_total']) throw new Exception("This coupon has reached its maximum usage limit.");
    }

    if ($coupon['usage_limit_per_customer'] !== null) {
        $custUsageStmt = $pdo->prepare("SELECT COUNT(*) FROM coupon_usage WHERE coupon_id = ? AND customer_id = ?");
        $custUsageStmt->execute([$coupon['id'], $userId]);
        if ($custUsageStmt->fetchColumn() >= $coupon['usage_limit_per_customer']) throw new Exception("You have already used this coupon the maximum number of times.");
    }
    
    $customerRestrictionStmt = $pdo->prepare("SELECT 1 FROM coupon_customers WHERE coupon_id = ? LIMIT 1");
    $customerRestrictionStmt->execute([$coupon['id']]);
    if ($customerRestrictionStmt->fetch()) {
        $isUserAllowedStmt = $pdo->prepare("SELECT 1 FROM coupon_customers WHERE coupon_id = ? AND customer_id = ? LIMIT 1");
        $isUserAllowedStmt->execute([$coupon['id'], $userId]);
        if (!$isUserAllowedStmt->fetch()) throw new Exception("This coupon code is not valid for your account.");
    }

    if (strpos($coupon['code'], 'WELCOME') !== false) {
        $orderCheckStmt = $pdo->prepare("SELECT 1 FROM orders WHERE user_id = ? LIMIT 1");
        $orderCheckStmt->execute([$userId]);
        if ($orderCheckStmt->fetch()) throw new Exception("The welcome offer is for first-time customers only.");
    }

    $productIds = array_column($clientCartItems, 'product_id');
    if (empty($productIds)) throw new Exception("Cart is empty.");
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    
    $productStmt = $pdo->prepare("SELECT product_id, base_price, category_id FROM products WHERE product_id IN ($placeholders)");
    $productStmt->execute($productIds);
    $dbProducts = $productStmt->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

    $serverCart = [];
    $serverSubtotal = 0;
    foreach ($clientCartItems as $item) {
        $productId = (int)$item['product_id'];
        if (isset($dbProducts[$productId])) {
            $price = (float)$dbProducts[$productId]['base_price'];
            if (isset($item['size']) && $item['size'] === '3XL') $price += 100;
            $lineTotal = $price * (int)$item['quantity'];
            $serverSubtotal += $lineTotal;
            $serverCart[] = ['product_id' => $productId, 'category_id' => (int)($dbProducts[$productId]['category_id'] ?? 0), 'line_total' => $lineTotal];
        }
    }
    
    $baseForDiscount = 0;
    if ((int)$coupon['applies_to_all_products'] === 1) {
        $baseForDiscount = $serverSubtotal;
    } else {
        $allowedProductsStmt = $pdo->prepare("SELECT product_id FROM coupon_products WHERE coupon_id = ?");
        $allowedProductsStmt->execute([$coupon['id']]);
        $allowedProductIds = $allowedProductsStmt->fetchAll(PDO::FETCH_COLUMN);
        $allowedCategoriesStmt = $pdo->prepare("SELECT category_id FROM coupon_categories WHERE coupon_id = ?");
        $allowedCategoriesStmt->execute([$coupon['id']]);
        $allowedCategoryIds = $allowedCategoriesStmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($serverCart as $item) {
            if (in_array($item['product_id'], $allowedProductIds) || in_array($item['category_id'], $allowedCategoryIds)) $baseForDiscount += $item['line_total'];
        }
    }
    
    if ($baseForDiscount <= 0) throw new Exception("This coupon is not valid for any of the items in your cart.");
    if ($coupon['min_purchase_amount'] > 0 && $baseForDiscount < $coupon['min_purchase_amount']) {
        $remaining = number_format($coupon['min_purchase_amount'] - $baseForDiscount, 2);
        throw new Exception("You need to spend ₹{$remaining} more on applicable items to use this coupon.");
    }
    
    $discountAmount = 0;
    if ($coupon['discount_type'] === 'fixed_amount') {
        $discountAmount = (float)$coupon['discount_value'];
    } elseif ($coupon['discount_type'] === 'percentage') {
        $discountAmount = ($baseForDiscount * (float)$coupon['discount_value']) / 100;
        if ($coupon['max_discount_amount'] > 0) $discountAmount = min($discountAmount, (float)$coupon['max_discount_amount']);
    }

    $discountAmount = min($discountAmount, $baseForDiscount); // Cannot be more than the value of applicable items
    
    $response = [
        'success'         => true,
        'message'         => 'Coupon applied successfully!',
        'discountAmount'  => number_format($discountAmount, 2),
        'couponCode'      => $coupon['code']
    ];

} catch (PDOException $e) {
    error_log("Coupon Apply PDO Error: " . $e->getMessage());
    $response['message'] = 'A database error occurred. Please try again later.';
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
exit();