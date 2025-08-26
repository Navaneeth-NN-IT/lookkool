<?php
// ajax_handler.php

// Ensure this script is called via AJAX and is within the admin context
if (empty($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) != 'xmlhttprequest') {
    die('Direct access is not permitted.');
}
define('IS_ADMIN_PATH', true);
require_once 'connection.php';

// Set the response header to JSON
header('Content-Type: application/json');

// Centralized response array
$response = [
    'success' => false,
    'message' => 'An unknown error occurred.',
    'data'    => []
];

// --- Helper function to fetch all coupons for refreshing the list ---
function getAllCoupons($pdo) {
    // This is the same query as on the main page, ensuring consistency
    $stmt = $pdo->query("
        SELECT 
            c.*,
            (SELECT COUNT(*) FROM coupon_usage cu WHERE cu.coupon_id = c.id) as times_used,
            (SELECT COUNT(*) FROM coupon_products cp WHERE cp.coupon_id = c.id) as product_count,
            (SELECT COUNT(*) FROM coupon_categories cc WHERE cc.coupon_id = c.id) as category_count,
            (SELECT COUNT(*) FROM coupon_customers cus WHERE cus.coupon_id = c.id) as customer_count
        FROM coupons c
        ORDER BY c.created_at DESC
    ");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// --- Main Action Router ---
$action = $_REQUEST['action'] ?? '';

try {
    switch ($action) {
        // --- ACTION: GET A SINGLE COUPON'S DETAILS FOR EDITING ---
        case 'get_coupon':
            $couponId = (int)($_GET['id'] ?? 0);
            if (!$couponId) {
                throw new Exception("Invalid Coupon ID provided.");
            }

            $stmt = $pdo->prepare("SELECT * FROM coupons WHERE id = ?");
            $stmt->execute([$couponId]);
            $coupon = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$coupon) {
                throw new Exception("Coupon not found.");
            }

            // Fetch related items
            $products = $pdo->prepare("SELECT product_id FROM coupon_products WHERE coupon_id = ?");
            $products->execute([$couponId]);
            
            $categories = $pdo->prepare("SELECT category_id FROM coupon_categories WHERE coupon_id = ?");
            $categories->execute([$couponId]);
            
            $customers = $pdo->prepare("SELECT customer_id FROM coupon_customers WHERE coupon_id = ?");
            $customers->execute([$couponId]);

            $response['success'] = true;
            $response['data'] = [
                'coupon' => $coupon,
                'relations' => [
                    'products'   => $products->fetchAll(PDO::FETCH_COLUMN),
                    'categories' => $categories->fetchAll(PDO::FETCH_COLUMN),
                    'customers'  => $customers->fetchAll(PDO::FETCH_COLUMN)
                ]
            ];
            break;

        // --- ACTION: CREATE A NEW COUPON ---
        case 'create_coupon':
        // --- ACTION: UPDATE AN EXISTING COUPON ---
        case 'update_coupon':
            // Begin a transaction
            $pdo->beginTransaction();

            $couponId = ($action === 'update_coupon') ? (int)($_POST['coupon_id'] ?? 0) : null;

            if ($action === 'update_coupon' && !$couponId) {
                throw new Exception("Coupon ID is missing for update.");
            }
            
            // 1. Prepare data for the main `coupons` table
            $data = [
                'code' => strtoupper(trim($_POST['code'])),
                'description' => trim($_POST['description']) ?: null,
                'discount_type' => $_POST['discount_type'],
                'discount_value' => (float)$_POST['discount_value'],
                'min_purchase_amount' => !empty($_POST['min_purchase_amount']) ? (float)$_POST['min_purchase_amount'] : 0.00,
                'max_discount_amount' => !empty($_POST['max_discount_amount']) ? (float)$_POST['max_discount_amount'] : null,
                'valid_from' => !empty($_POST['valid_from']) ? $_POST['valid_from'] : null,
                'valid_till' => !empty($_POST['valid_till']) ? $_POST['valid_till'] : null,
                'usage_limit_total' => !empty($_POST['usage_limit_total']) ? (int)$_POST['usage_limit_total'] : null,
                'usage_limit_per_customer' => !empty($_POST['usage_limit_per_customer']) ? (int)$_POST['usage_limit_per_customer'] : null,
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
                // If any restriction is chosen, applies_to_all_products becomes false
                'applies_to_all_products' => ($_POST['restriction_type'] === 'all') ? 1 : 0
            ];

            // 2. Insert or Update the main coupon record
            if ($action === 'create_coupon') {
                $sql = "INSERT INTO coupons (code, description, discount_type, discount_value, min_purchase_amount, max_discount_amount, valid_from, valid_till, usage_limit_total, usage_limit_per_customer, is_active, applies_to_all_products) 
                        VALUES (:code, :description, :discount_type, :discount_value, :min_purchase_amount, :max_discount_amount, :valid_from, :valid_till, :usage_limit_total, :usage_limit_per_customer, :is_active, :applies_to_all_products)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($data);
                $couponId = $pdo->lastInsertId(); // Get the ID for the new coupon
            } else {
                $data['id'] = $couponId;
                $sql = "UPDATE coupons SET 
                        code = :code, description = :description, discount_type = :discount_type, discount_value = :discount_value, 
                        min_purchase_amount = :min_purchase_amount, max_discount_amount = :max_discount_amount, 
                        valid_from = :valid_from, valid_till = :valid_till, 
                        usage_limit_total = :usage_limit_total, usage_limit_per_customer = :usage_limit_per_customer, 
                        is_active = :is_active, applies_to_all_products = :applies_to_all_products
                        WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($data);
            }

            // 3. Clear existing restrictions (simplest way to handle updates)
            $pdo->prepare("DELETE FROM coupon_products WHERE coupon_id = ?")->execute([$couponId]);
            $pdo->prepare("DELETE FROM coupon_categories WHERE coupon_id = ?")->execute([$couponId]);
            $pdo->prepare("DELETE FROM coupon_customers WHERE coupon_id = ?")->execute([$couponId]);
            
            // 4. Insert new restrictions if they exist
            // Product restrictions
            if ($_POST['restriction_type'] === 'products' && !empty($_POST['product_ids'])) {
                $stmt = $pdo->prepare("INSERT INTO coupon_products (coupon_id, product_id) VALUES (?, ?)");
                foreach ($_POST['product_ids'] as $productId) {
                    $stmt->execute([$couponId, (int)$productId]);
                }
            }
            
            // Category restrictions
            if ($_POST['restriction_type'] === 'categories' && !empty($_POST['category_ids'])) {
                $stmt = $pdo->prepare("INSERT INTO coupon_categories (coupon_id, category_id) VALUES (?, ?)");
                foreach ($_POST['category_ids'] as $categoryId) {
                    $stmt->execute([$couponId, (int)$categoryId]);
                }
            }
            
            // Customer restrictions
            if ($_POST['customer_restriction_type'] === 'specific' && !empty($_POST['customer_ids'])) {
                $stmt = $pdo->prepare("INSERT INTO coupon_customers (coupon_id, customer_id) VALUES (?, ?)");
                foreach ($_POST['customer_ids'] as $customerId) {
                    $stmt->execute([$couponId, (int)$customerId]);
                }
            }

            // If we got here without errors, commit the transaction
            $pdo->commit();
            
            $response['success'] = true;
            $response['message'] = ($action === 'update_coupon') ? 'Coupon updated successfully!' : 'Coupon created successfully!';
            $response['data'] = getAllCoupons($pdo); // Send back the fresh list

            break;

        // --- ACTION: DELETE A COUPON ---
        case 'delete_coupon':
            $couponId = (int)($_POST['coupon_id'] ?? 0);
            if (!$couponId) {
                throw new Exception("Invalid Coupon ID for deletion.");
            }

            // The 'ON DELETE CASCADE' in the database schema handles deleting related records
            // in coupon_products, coupon_categories, coupon_customers, and coupon_usage.
            $stmt = $pdo->prepare("DELETE FROM coupons WHERE id = ?");
            $stmt->execute([$couponId]);

            if ($stmt->rowCount() > 0) {
                $response['success'] = true;
                $response['message'] = 'Coupon deleted successfully.';
                $response['data'] = getAllCoupons($pdo); // Send back the updated list
            } else {
                throw new Exception("Coupon not found or could not be deleted.");
            }
            break;

        default:
            throw new Exception("Invalid action specified.");
    }
} catch (Exception $e) {
    // If we are in a transaction, roll it back
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

// Echo the final response as JSON
echo json_encode($response);