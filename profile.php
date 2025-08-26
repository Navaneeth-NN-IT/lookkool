<?php
// We put the states array here to use it in the HTML below.
$states_of_india = [
    'AN' => 'Andaman and Nicobar Islands', 'AP' => 'Andhra Pradesh', 'AR' => 'Arunachal Pradesh', 'AS' => 'Assam', 'BR' => 'Bihar', 'CH' => 'Chandigarh', 'CG' => 'Chhattisgarh', 'DN' => 'Dadra and Nagar Haveli and Daman and Diu', 'DL' => 'Delhi', 'GA' => 'Goa', 'GJ' => 'Gujarat', 'HR' => 'Haryana', 'HP' => 'Himachal Pradesh', 'JK' => 'Jammu and Kashmir', 'JH' => 'Jharkhand', 'KA' => 'Karnataka', 'KL' => 'Kerala', 'LD' => 'Lakshadweep', 'MP' => 'Madhya Pradesh', 'MH' => 'Maharashtra', 'MN' => 'Manipur', 'ML' => 'Meghalaya', 'MZ' => 'Mizoram', 'NL' => 'Nagaland', 'OD' => 'Odisha', 'PY' => 'Puducherry', 'PB' => 'Punjab', 'RJ' => 'Rajasthan', 'SK' => 'Sikkim', 'TN' => 'Tamil Nadu', 'TS' => 'Telangana', 'TR' => 'Tripura', 'UP' => 'Uttar Pradesh', 'UK' => 'Uttarakhand', 'WB' => 'West Bengal'
];

require 'connection.php'; // Changed to require for better error handling
include 'header.php'; 

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
$user_id = $_SESSION['user_id'];

// Fetch user's personal details (no changes needed here)
$userQuery = $pdo->prepare("SELECT * FROM users WHERE ID = :user_id");
$userQuery->execute(['user_id' => $user_id]);
$user = $userQuery->fetch(PDO::FETCH_ASSOC);

// =========================================================================
//  NEW LOGIC TO FETCH ORDER HISTORY FROM THE CORRECT TABLES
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
// This creates a nested structure that is easy to display.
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
    
    // Add the list of items as a new element inside the order array.
    $userOrders[$key]['items'] = $itemsQuery->fetchAll(PDO::FETCH_ASSOC);
}
// The $userOrders variable now contains everything needed for display.
// =========================================================================
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Look Kool</title>
    <link rel="shortcut icon" href="images1/Logo.jpg" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://kit.fontawesome.com/5dadae7ae0.js" crossorigin="anonymous"></script>

    <style>
        /* --- Your existing CSS is perfect, no changes needed here --- */
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&family=Inter:wght@400;500&display=swap');
        :root { --primary-color: #470B49; --success-color: #198754; --font-heading: 'Poppins', sans-serif; --font-body: 'Inter', sans-serif; --text-dark: #212529; --text-light: #6c757d; --border-color: #e9ecef; --background-light: #f8f9fa; }
        body { font-family: var(--font-body); background-color: var(--background-light); font-size: 16px; }
        .profile-container { display: flex; gap: 30px; max-width: 1200px; margin: 40px auto; padding: 0 15px; }
        .profile-sidebar { flex: 0 0 280px; background-color: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); height: fit-content; }
        .profile-sidebar .user-info { text-align: center; padding-bottom: 20px; border-bottom: 1px solid var(--border-color); margin-bottom: 20px; }
        .profile-sidebar .user-avatar { width: 80px; height: 80px; background-color: var(--primary-color); color: #fff; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 2.5rem; font-family: var(--font-heading); margin-bottom: 15px; }
        .profile-sidebar .user-name { font-weight: 600; font-family: var(--font-heading); }
        .profile-sidebar .nav-pills .nav-link { color: var(--text-dark); font-weight: 500; padding: 12px 15px; display: flex; align-items: center; gap: 12px; transition: all 0.2s ease; }
        .profile-sidebar .nav-pills .nav-link i { width: 20px; text-align: center; color: var(--text-light); transition: all 0.2s ease; }
        .profile-sidebar .nav-pills .nav-link.active, .profile-sidebar .nav-pills .nav-link:hover { background-color: #fcefff; color: var(--primary-color); }
        .profile-sidebar .nav-pills .nav-link.active i, .profile-sidebar .nav-pills .nav-link:hover i { color: var(--primary-color); }
        .profile-content { flex-grow: 1; }
        .content-section { background-color: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .content-section h3 { font-family: var(--font-heading); font-weight: 600; margin-bottom: 25px; }
        #profileForm .form-control, #profileForm .form-select { background-color: var(--background-light); border-color: var(--border-color); font-size: 0.95rem; }
        .btn-save-changes { background-color: var(--success-color); border-color: var(--success-color); font-weight: 500; display: none; }
        .order-card { border: 1px solid var(--border-color); border-radius: 8px; margin-bottom: 20px; overflow: hidden; }
        .order-header { padding: 15px 20px; background-color: #f7f7f7; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); }
        .order-header-details { display: flex; gap: 20px; font-size: 0.9rem; flex-wrap: wrap; }
        .order-header-details span { color: var(--text-light); }
        .order-header-details strong { color: var(--text-dark); }
        .order-body { padding: 20px; }
        .order-product { display: flex; align-items: center; gap: 15px; padding-bottom: 15px; margin-bottom: 15px; border-bottom: 1px solid #f0f0f0; }
        .order-product:last-child { border-bottom: none; padding-bottom: 0; margin-bottom: 0; }
        .order-product-image img { width: 60px; height: 60px; object-fit: cover; border-radius: 4px; }
        .order-product-info { flex-grow: 1; }
        .order-product-info .product-name { font-weight: 500; }
        .order-product-info .product-meta { font-size: 0.9em; margin-top: 4px; } /* Added for Color/Size display */
        .order-product-info .product-qty { color: var(--text-light); margin-top: 4px; }
        .order-product-price { font-weight: 500; }
        @media (max-width: 992px) { .profile-container { flex-direction: column; } .profile-sidebar { flex: 0 0 auto; } #profileForm .form-control, #profileForm .form-select { font-size: 0.9rem; } }
        @media (max-width: 768px) { body { font-size: 14px; } .content-section h3 { font-size: 1.25rem; } .profile-sidebar .user-name { font-size: 1.1rem; } .profile-sidebar .nav-pills .nav-link { font-size: 0.95rem; padding: 10px 12px; } .profile-sidebar .nav-pills { flex-direction: row; justify-content: center; flex-wrap: wrap; } .content-section { padding: 20px; } .order-header { flex-direction: column; align-items: flex-start; gap: 10px; } .order-header-details { flex-direction: column; gap: 5px; } #profileForm .form-control, #profileForm .form-select { font-size: 0.9rem; } }
        @media (max-width: 576px) { body { font-size: 13px !important; } .content-section h3 { font-size: 1.1rem; } .profile-container { margin-top: 20px; margin-bottom: 20px; padding: 0 10px; } .profile-sidebar, .content-section { padding: 15px; } #profileForm .row > [class*="col-"] { flex: 0 0 100%; max-width: 100%; } .order-product { align-items: flex-start; } .order-product-price { margin-t: 5px; align-self: flex-end; } #profileForm .form-control, #profileForm .form-select { font-size: 0.9rem; } }
    </style>
</head>
<body>

<div class="container-fluid profile-container">
    <!-- Sidebar Navigation -->
    <div class="profile-sidebar">
        <!-- Sidebar content remains unchanged -->
        <div class="user-info">
            <div class="user-avatar"><?= strtoupper(substr($user['NAME'], 0, 1)) ?></div>
            <h5 class="user-name"><?= htmlspecialchars($user['NAME']) ?></h5>
            <small class="text-muted"><?= htmlspecialchars($user['EMAIL']) ?></small>
        </div>
        <ul class="nav nav-pills flex-column" id="profile-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="details-tab" data-bs-toggle="pill" data-bs-target="#details" type="button" role="tab">
                    <i class="fas fa-user-edit"></i> Profile Details
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="orders-tab" data-bs-toggle="pill" data-bs-target="#orders" type="button" role="tab">
                    <i class="fas fa-box-open"></i> Order History
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="profile-content">
        <div class="tab-content" id="profile-tabs-content">
            <!-- Profile Details Section (No changes needed) -->
            <div class="tab-pane fade show active" id="details" role="tabpanel">
                <div class="content-section">
                    <h3>Personal Information</h3>
                    <div class="alert alert-success" role="alert" style="display: none;"></div>
                    <form id="profileForm" novalidate>
                        <div class="row g-3">
                            <div class="col-md-6"><label for="name" class="form-label">Name</label><input type="text" class="form-control" id="name" name="name" value="<?= htmlspecialchars($user['NAME']) ?>"></div>
                            <div class="col-md-6"><label for="email" class="form-label">Email</label><input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($user['EMAIL']) ?>" readonly></div>
                            <div class="col-12"><label for="address" class="form-label">Address</label><input type="text" class="form-control" id="address" name="address" value="<?= htmlspecialchars($user['ADDRESS']) ?>"></div>
                            <div class="col-md-6"><label for="city" class="form-label">City</label><input type="text" class="form-control" id="city" name="city" value="<?= htmlspecialchars($user['CITY']) ?>"></div>
                            <div class="col-md-6"><label for="pincode" class="form-label">Pincode</label><input type="text" class="form-control" id="pincode" name="pincode" value="<?= htmlspecialchars($user['PINCODE']) ?>"></div>
                            <div class="col-md-6">
                                <label for="state" class="form-label">State</label>
                                <select class="form-select" id="state" name="state" required>
                                    <option value="">-- Select State --</option>
                                    <?php
                                    $currentUserState = $user['STATE'];
                                    foreach ($states_of_india as $code => $name) {
                                        $selected = ($code === $currentUserState) ? 'selected' : '';
                                        echo "<option value=\"" . htmlspecialchars($code) . "\" $selected>" . htmlspecialchars($name) . "</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-6"><label for="phone_number" class="form-label">Phone Number</label><input type="text" class="form-control" id="phone_number" name="phone_number" value="<?= htmlspecialchars($user['PHONE_NUMBER']) ?>"></div>
                        </div>
                        <div class="text-end mt-4">
                            <button type="submit" class="btn btn-primary btn-save-changes">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Order History Section (Completely new display logic) -->
            <div class="tab-pane fade" id="orders" role="tabpanel">
                 <div class="content-section">
                    <h3>My Orders</h3>
                    <?php if (empty($userOrders)): ?>
                        <p>You have not placed any orders yet.</p>
                    <?php else: ?>
                        <?php foreach ($userOrders as $order): ?>
                        <div class="order-card">
                            <div class="order-header">
                                <div class="order-header-details">
                                    <div><span>Order Date</span><br><strong><?= date('d M, Y', strtotime($order['order_date'])) ?></strong></div>
                                    <div><span>Total</span><br><strong>₹<?= number_format($order['total_amount'], 2) ?></strong></div>
                                    <div><span>Status</span><br><strong><?= htmlspecialchars($order['status']) ?></strong></div>
                                </div>
                                <div><small class="text-muted">Order #LK<?= htmlspecialchars($order['order_id']) ?></small></div>
                            </div>
                            <div class="order-body">
                                <?php foreach ($order['items'] as $item): ?>
                                <div class="order-product">
                                    <div class="order-product-image">
                                        <img src="<?= htmlspecialchars($item['image_path'] ?? 'images1/default.jpg') ?>" alt="<?= htmlspecialchars($item['product_name']) ?>">
                                    </div>
                                    <div class="order-product-info">
                                        <div class="product-name"><?= htmlspecialchars($item['product_name']) ?></div>
                                        <div class="product-meta text-muted">
                                            Color: <?= htmlspecialchars($item['color']) ?> | Size: <?= htmlspecialchars($item['size']) ?>
                                        </div>
                                        <div class="product-qty">Quantity: <?= htmlspecialchars($item['quantity']) ?></div>
                                    </div>
                                    <div class="order-product-price">₹<?= number_format($item['price_per_unit'], 2) ?></div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                 </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Your JavaScript for the profile form is perfect and requires no changes.
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('profileForm');
        const alertBox = document.querySelector('.alert');
        const saveButton = document.querySelector('.btn-save-changes');
        form.querySelectorAll('input:not([readonly]), select').forEach(input => {
            input.addEventListener('input', () => { saveButton.style.display = 'inline-block'; });
        });
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(form);
            fetch('update_user.php', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                alertBox.textContent = data.message;
                alertBox.classList.toggle('alert-success', data.success);
                alertBox.classList.toggle('alert-danger', !data.success);
                alertBox.style.display = 'block';
                window.scrollTo(0, 0);
                setTimeout(() => { alertBox.style.display = 'none'; saveButton.style.display = 'none'; }, 3000);
            }).catch(error => { console.error('Error:', error); });
        });
    });
</script>
</body>
</html>