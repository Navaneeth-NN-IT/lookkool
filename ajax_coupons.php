<?php
require_once 'connection.php';
header('Content-Type: application/json');

// --- Function to fetch all coupons ---
function getCoupons($pdo) {
    return $pdo->query("SELECT * FROM coupons ORDER BY coupon_id DESC")->fetchAll(PDO::FETCH_ASSOC);
}

// --- MAIN LOGIC ---
try {
    // --- Handle Coupon Creation ---
    if (isset($_POST['coupon_code'])) {
        // Validation
        if (empty($_POST['coupon_code']) || !isset($_POST['discount_value']) || !isset($_POST['discount_type']) || empty($_POST['valid_till'])) {
            throw new Exception("Please fill all required fields.");
        }

        $stmt = $pdo->prepare("
            INSERT INTO coupons (coupon_code, discount_percentage, discount_type, product_id, valid_till, created_at)
            VALUES (:coupon_code, :discount_value, :discount_type, :product_id, :valid_till, NOW())
        ");
        
        $stmt->execute([
            ':coupon_code' => trim(strtoupper($_POST['coupon_code'])),
            ':discount_value' => (float)$_POST['discount_value'],
            ':discount_type' => (int)$_POST['discount_type'],
            ':product_id' => !empty($_POST['product_id']) ? (int)$_POST['product_id'] : 0,
            ':valid_till' => $_POST['valid_till']
        ]);

        echo json_encode(['success' => true, 'message' => 'Coupon created successfully!', 'data' => getCoupons($pdo)]);
        exit;
    }

    // --- Handle Coupon Deletion ---
    if (isset($_POST['delete_coupon_id'])) {
        $couponId = (int)$_POST['delete_coupon_id'];
        $stmt = $pdo->prepare("DELETE FROM coupons WHERE coupon_id = :coupon_id");
        $stmt->execute([':coupon_id' => $couponId]);

        echo json_encode(['success' => true, 'message' => 'Coupon deleted successfully!', 'data' => getCoupons($pdo)]);
        exit;
    }

} catch (PDOException $e) {
    // Handle potential duplicate coupon code error
    if ($e->errorInfo[1] == 1062) {
        echo json_encode(['success' => false, 'message' => 'Error: This coupon code already exists.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

exit;