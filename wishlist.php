<?php
// 1. START OUTPUT BUFFERING
// This is the key. It "catches" all HTML output and holds it in memory.
ob_start();

// 2. INCLUDE YOUR FILES AS USUAL
// header.php will now run, its HTML will be caught by the buffer,
// and critically, session_start() will be executed.
include 'header.php';
include 'connection.php';

// 3. SECURITY CHECK - THIS CAN NOW RUN SAFELY
// We are checking the session AFTER header.php has started it, but BEFORE
// any HTML has been sent to the browser.
if (!isset($_SESSION['user_id'])) {
    // Before we redirect, it's good practice to clear the buffer.
    ob_end_clean();

    // Now the redirect will work perfectly.
    header('Location: login.php?redirect_url=wishlist.php');
    exit(); // Crucial: Stop the script immediately.
}

// 4. IF THE USER IS LOGGED IN, PROCEED WITH PAGE LOGIC (No changes here)
$user_id = $_SESSION['user_id'];
$wishlist_items = [];

try {
    // A professional query that joins the necessary tables to get product details
    $stmt = $pdo->prepare("
        SELECT
            w.wishlist_id,
            p.product_id,
            p.product_name,
            p.base_price,
            (SELECT
                pi.image_path
            FROM productimages pi
            JOIN productvariants pv ON pi.variant_id = pv.variant_id
            WHERE pv.product_id = p.product_id
            ORDER BY pi.image_id ASC LIMIT 1
            ) AS image_path
        FROM wishlist w
        JOIN products p ON w.product_id = p.product_id
        WHERE w.user_id = ?
        ORDER BY w.added_on DESC
    ");
    $stmt->execute([$user_id]);
    $wishlist_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error fetching your wishlist. Please try refreshing the page.");
}

// 5. NOW THAT ALL LOGIC IS DONE, THE REST OF THE HTML CAN BE GENERATED
// It will be added to the buffer along with the HTML from header.php.
// At the end of the script, PHP will send the entire buffer to the browser.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist | Look Kool</title>
    <!-- Standard Meta/Favicon -->
    <link rel="shortcut icon" href="images1/Logo.jpg" type="image/x-icon">
    <!-- Font Awesome for Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css">
    <!-- Your Custom Stylesheets -->
    <link rel="stylesheet" href="nav.css">
    <link rel="stylesheet" href="styles.css"> <!-- Assuming a general stylesheet -->

    <!-- ADD SWEETALERT2 SCRIPT - Contains both JS and CSS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>


    <style>
        /* ========================================= */
        /*  PROFESSIONAL & RESPONSIVE WISHLIST CSS   */
        /* ========================================= */
        body { background-color: #f8f9fa; }
        .wishlist-page { min-height: 70vh; padding-bottom: 50px; }
        .wishlist-header { text-align: center; margin-bottom: 40px; }
        .wishlist-header h1 { font-weight: 700; color: #212529; font-family: 'Poppins', sans-serif, 'Montserrat'; }
        .wishlist-header .item-count { color: #6c757d; font-size: 1.1rem; }
        .wishlist-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 25px; }
        .wishlist-card { border: none; border-radius: 12px; overflow: hidden; background-color: #fff; box-shadow: 0 4px 15px rgba(0,0,0,0.05); display: flex; flex-direction: column; transition: transform 0.3s ease, box-shadow 0.3s ease; }
        .wishlist-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.1); }
        .wishlist-img-container a { display: block; }
        .wishlist-img { width: 100%; height: 280px; object-fit: cover; }
        .wishlist-card-body { padding: 20px; flex-grow: 1; display: flex; flex-direction: column; }
        .wishlist-card-title { font-size: 1rem; font-weight: 600; margin-bottom: 8px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .wishlist-card-title a { text-decoration: none; color: #212529; }
        .wishlist-card-title a:hover { color: #470B49; }
        .wishlist-card-price { font-size: 1.1rem; font-weight: 700; color: #470B49; margin-top: auto; padding-bottom: 15px; }
        .wishlist-actions { display: grid; grid-template-columns: 1fr 40px; gap: 10px; }
        .wishlist-actions .btn { border: none; border-radius: 8px; font-weight: 600; font-size: 0.85rem; text-transform: uppercase; padding: 10px; transition: all 0.2s ease; display: flex; align-items: center; justify-content: center; }
        .btn-view-product { background-color: #470B49; color: #fff; }
        .btn-view-product:hover { background-color: #3a093b; color: #fff; transform: scale(1.03); }
        .btn-remove-wishlist { background-color: #f1f3f5; color: #868e96; font-size: 1rem; }
        .btn-remove-wishlist:hover { background-color: #dc3545; color: #fff; }
        .empty-wishlist { text-align: center; padding: 80px 20px; border: 2px dashed #e9ecef; border-radius: 10px; background-color: #fff; }
        .empty-wishlist .empty-icon { font-size: 4rem; color: #ced4da; }
        .empty-wishlist h4 { margin-top: 20px; font-weight: 600; }
        .swal2-popup { font-family: 'Poppins', sans-serif !important; border-radius: 12px !important; }
        .swal2-title { color: #333 !important; font-weight: 600 !important; }
        .swal2-html-container { color: #6c757d !important; }
        .swal2-confirm, .swal2-cancel { border-radius: 8px !important; box-shadow: none !important; font-weight: 600 !important; }

     /* ========================================= */
    /*  NEW & IMPROVED RESPONSIVE GRID BEHAVIOR  */
    /* ========================================= */
    @media (max-width: 1199.98px) { .wishlist-grid { grid-template-columns: repeat(3, 1fr); } }
    @media (max-width: 991.98px) { .wishlist-grid { grid-template-columns: repeat(3, 1fr); } }
    @media (max-width: 767.98px) {
        .wishlist-grid { grid-template-columns: repeat(2, 1fr); gap: 15px; }
        .wishlist-header h1 { font-size: 1.8rem; }
        .wishlist-card-body { padding: 15px; }
        .wishlist-img { height: 220px; }
    }
    @media (max-width: 480px) {
        .wishlist-grid { grid-template-columns: 1fr; }
        .wishlist-img { height: 280px; }
    }
    </style>
</head>
<body>

<div class="container wishlist-page my-5">
    <div class="wishlist-header">
        <h1>My Wishlist</h1>
        <p class="item-count text-muted">
            You have <?php echo count($wishlist_items); ?> item(s) in your collection.
        </p>
    </div>

    <?php if (empty($wishlist_items)): ?>
        <div class="empty-wishlist">
            <div class="empty-icon"><i class="far fa-heart"></i></div>
            <h4>Your Wishlist is Empty</h4>
            <p>Looks like you haven't added anything yet. <br>Start exploring and save your favorites!</p>
            <a href="allproducts.php" class="btn btn-view-product mt-3">Explore Products</a>
        </div>
    <?php else: ?>
        <div class="wishlist-grid">
            <?php foreach ($wishlist_items as $item): ?>
                <div class="wishlist-card" id="wishlist-card-<?php echo $item['product_id']; ?>">
                    <div class="wishlist-img-container">
                        <a href="productdet.php?product_id=<?php echo $item['product_id']; ?>">
                            <img src="<?php echo htmlspecialchars($item['image_path'] ?? 'images1/default.jpg'); ?>" class="wishlist-img" alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                        </a>
                    </div>
                    <div class="wishlist-card-body">
                        <h5 class="wishlist-card-title">
                            <a href="productdet.php?product_id=<?php echo $item['product_id']; ?>">
                                <?php echo htmlspecialchars($item['product_name']); ?>
                            </a>
                        </h5>
                        <p class="wishlist-card-price">₹<?php echo number_format($item['base_price'], 2); ?></p>
                        <div class="wishlist-actions">
                            <a href="productdet.php?product_id=<?php echo $item['product_id']; ?>" class="btn btn-view-product">View</a>
                            <button class="btn btn-remove-wishlist" data-product-id="<?php echo $item['product_id']; ?>" title="Remove from Wishlist">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>



<!-- External Scripts: jQuery is required for the AJAX call -->
<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Custom JavaScript for Wishlist Page with SweetAlert2 -->
<script>
$(document).ready(function() {
    $('.btn-remove-wishlist').on('click', function() {
        const button = $(this);
        const productId = button.data('product-id');
        const card = $('#wishlist-card-' + productId);
        Swal.fire({
            title: 'Are you sure?',
            text: "This item will be removed from your wishlist.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, remove it!',
            cancelButtonText: 'No, keep it'
        }).then((result) => {
            if (result.isConfirmed) {
                button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
                $.ajax({
                    url: 'remove_from_wishlist.php',
                    method: 'POST',
                    data: { product_id: productId },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            card.fadeOut(400, function() {
                                $(this).remove();
                                if ($('.wishlist-grid .wishlist-card').length === 0) {
                                    location.reload();
                                }
                            });
                        } else {
                            Swal.fire('Oops!', response.message || 'Could not remove item.', 'error');
                            button.prop('disabled', false).html('<i class="fas fa-trash-alt"></i>');
                        }
                    },
                    error: function() {
                        Swal.fire('Error!', 'Could not connect to the server. Please try again.', 'error');
                        button.prop('disabled', false).html('<i class="fas fa-trash-alt"></i>');
                    }
                });
            }
        });
    });
});
</script>

</body>
</html>
<?php

ob_end_flush();
?>