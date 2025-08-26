<?php
// It's crucial that 'connection.php' establishes a PDO connection in a try/catch block
// and that session_start() is called here or in header.php before any output.
require 'connection.php';
include 'header.php';

// --- SECURITY FIX: Use filter_input for robust validation ---
$product_id = filter_input(INPUT_GET, 'product_id', FILTER_VALIDATE_INT);
$user_id = $_SESSION['user_id'] ?? null;

if (!$product_id) {
    die("Product ID is missing or invalid.");
}

try {
    // Also fetch category_id for the "More From This Category" section
    $product_query = $pdo->prepare("SELECT * FROM products WHERE product_id = :product_id AND is_active = 1");
    $product_query->execute(['product_id' => $product_id]);
    $product = $product_query->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        die("Product not found or is no longer available.");
    }

    $variants_query = $pdo->prepare("SELECT variant_id, color, hexcode, size, stock_count FROM productvariants WHERE product_id = :product_id");
    $variants_query->execute(['product_id' => $product_id]);
    $variants = $variants_query->fetchAll(PDO::FETCH_ASSOC);

    // --- FIX START: Calculate total product stock for accurate initial display ---
    $total_product_stock = 0;
    if (!empty($variants)) {
        $total_product_stock = array_sum(array_column($variants, 'stock_count'));
    }
    // --- FIX END ---

    $images_query = $pdo->prepare("
        SELECT pi.image_path, pv.color
        FROM productimages pi
        JOIN productvariants pv ON pi.variant_id = pv.variant_id
        WHERE pv.product_id = :product_id
    ");
    $images_query->execute(['product_id' => $product_id]);
    $images_result = $images_query->fetchAll(PDO::FETCH_ASSOC);

    $images = [];
    foreach ($images_result as $row) {
        $images[$row['color']][] = $row['image_path'];
    }
} catch (Exception $e) {
    error_log("Database Error on Product Page (Main Query): " . $e->getMessage());
    die("An error occurred while loading the product. Please try again later.");
}

// --- NEW FEATURE: Recently Viewed Items Logic ---
if (!isset($_SESSION['recently_viewed'])) {
    $_SESSION['recently_viewed'] = [];
}
// Add current product to the beginning of the array
array_unshift($_SESSION['recently_viewed'], $product_id);
// Remove duplicates
$_SESSION['recently_viewed'] = array_unique($_SESSION['recently_viewed']);
// Keep only the 6 most recent items (so we can show 5 others)
$_SESSION['recently_viewed'] = array_slice($_SESSION['recently_viewed'], 0, 6);


$expectedDeliveryDate = date('F j, Y', strtotime('+7 days'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['product_name']) ?> - Look Kool</title>
    <link rel="shortcut icon" href="images1/Logo.jpg" type="image/x-icon">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.css"/>
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick-theme.css"/>
    <link rel="stylesheet" href="productdet.css">
    <link rel="stylesheet" href="nav.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@splidejs/splide@4.1.4/dist/css/splide.min.css">

<style>
/* --- NEW STYLES for Trust Badges & Accordion --- */
.trust-badge-container{display:flex;justify-content:space-around;align-items:center;padding:15px;background-color:#f8f9fa;border-radius:8px;margin-top:25px;border:1px solid #e9ecef}.trust-badge{display:flex;flex-direction:column;align-items:center;font-size:.8rem;color:#495057;text-align:center}.trust-badge i{font-size:1.8rem;margin-bottom:8px;color:#470B49}.payment-methods{text-align:center;margin-top:20px}.payment-methods img{height:25px;margin:0 5px;opacity:.7}.product-details-accordion{margin-top:25px;border-top:1px solid #dee2e6}.accordion-item{border-bottom:1px solid #dee2e6}.accordion-header{padding:15px 10px;cursor:pointer;display:flex;justify-content:space-between;align-items:center;font-weight:600;font-size:1.1rem;color:#343a40}.accordion-header::after{content:'+';font-size:1.5rem;transition:transform .2s ease-in-out}.accordion-header.active::after{transform:rotate(45deg)}.accordion-content{padding:0 15px 15px;display:none;font-size:.95rem;line-height:1.6}
/* --- REVIEWS SECTION STYLES (from productreview.css) --- */
.product-reviews-section{padding:40px 0;background-color:#fff;}.reviews-title{text-align:center;font-size:2rem;font-weight:bold;margin-bottom:30px;color:#333;}.reviews-container{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;max-width:960px;margin:0 auto;padding:0 15px;}.reviews-list{flex:1;min-width:300px;margin-right:20px;}.review-item{border-bottom:1px solid #e9ecef;padding:20px 0;}.review-item:last-child{border-bottom:none;}.review-rating .star{font-size:1.2rem;color:#d3d3d3;}.review-rating .star.filled{color:#ffc107;}.reviewer-name{font-weight:600;color:#333;margin-top:5px;}.review-date{font-weight:400;color:#6c757d;font-size:.9rem;}.review-text{color:#555;margin-top:10px;line-height:1.6;}.review-form{flex:1;min-width:300px;background-color:#f8f9fa;padding:25px;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,.05);}.review-form h3{font-size:1.5rem;font-weight:bold;margin-bottom:20px;color:#333;}.review-form label{display:block;margin-top:15px;font-weight:600;color:#444;}.review-form input[type="text"],.review-form textarea{width:100%;padding:10px;border:1px solid #ced4da;border-radius:5px;margin-top:5px;}.review-form textarea{resize:vertical;}.review-form .review-rating{margin-top:5px;}.review-form .review-rating .star{font-size:1.5rem;cursor:pointer;color:#d3d3d3;transition:color .2s ease;}.review-form .review-rating .star:hover,.review-form .review-rating .star.selected{color:#ffc107;}.review-form #submitReview{display:block;width:100%;padding:12px;margin-top:20px;background-color:#470B49;color:#fff;border:none;border-radius:5px;font-size:1rem;font-weight:600;cursor:pointer;transition:background-color .2s ease;}.review-form #submitReview:hover{background-color:#330835;}@media (max-width:767px){.reviews-container{flex-direction:column;}.reviews-list{margin-right:0;}.review-form{margin-top:30px;}}
/* --- Existing Styles Compressed --- */
#color-swatch-slider .splide__slide{padding:8px!important}.color-circle.active{outline:1px solid #470B49;outline-offset:2px;transform:scale(1.1)}.color-circle{transition:transform .2s ease,outline-color .2s ease}#color-swatch-slider{--splide-gap:6px;opacity:0;transition:opacity .4s ease;visibility:hidden}#color-swatch-slider.is-initialized{opacity:1;visibility:visible}#color-swatch-slider .splide__track{margin:0 40px}#color-swatch-slider .splide__slide{padding:4px}#color-swatch-slider .splide__arrow{width:30px;height:30px;background:#e9f5fe;opacity:1}#color-swatch-slider .splide__arrow svg{fill:#3b82f6;width:1em;height:1em}#color-swatch-slider .splide__arrow:disabled{opacity:.2}#selectedColorDisplay{font-size:1rem;color:#4a4a4a;font-family:sans-serif}#selectedColorDisplay strong{color:#111;font-weight:600}@media (max-width:767px){#color-swatch-slider{max-width:320px;margin-left:auto;margin-right:auto}#color-swatch-slider .splide__track{margin:0 30px}}.thumbnail-slider-container{margin-top:20px;position:relative}.thumbnail-slider{display:flex;gap:6px;justify-content:flex-start;flex-wrap:wrap;margin:0 30px;position:relative}.thumbnail-slider.slick-initialized{display:block;gap:0}.thumbnail-slider .slick-slide{padding:0 3px;outline:0}.thumbnail-slider .thumbnail-img{width:80px;height:80px;object-fit:cover;cursor:pointer;border-radius:8px;border:2px solid transparent;opacity:.7;transition:all .3s ease-in-out}.thumbnail-slider .slick-slide:not(.slick-current) .thumbnail-img:hover,.thumbnail-slider>div:not(.slick-current) .thumbnail-img:hover{opacity:1;transform:scale(1.05)}.thumbnail-slider .slick-current .thumbnail-img,.thumbnail-slider .thumbnail-img.active-thumbnail{opacity:1;transform:scale(1.05);border-color:#470B49;box-shadow:0 3px 8px rgba(0,0,0,.15)}#mainImage{transition:opacity .3s ease-in-out}.thumbnail-slider .slick-prev,.thumbnail-slider .slick-next{width:35px;height:35px;background-color:#fff;border-radius:50%;box-shadow:0 2px 5px rgba(0,0,0,.15);z-index:10}.thumbnail-slider .slick-prev{left:-5px}.thumbnail-slider .slick-next{right:-5px}.thumbnail-slider .slick-prev:before,.thumbnail-slider .slick-next:before{font-family:'FontAwesome';font-size:16px;color:#470B49;font-weight:900}.slick-prev:before{content:'\f053'}.slick-next:before{content:'\f054'}.slick-disabled{opacity:0;pointer-events:none}@media (max-width:767px){.thumbnail-slider-container{padding:0;width:350px!important;margin-left:-10px}.thumbnail-slider{margin:0}.thumbnail-slider .slick-prev,.thumbnail-slider .slick-next{width:20px;height:20px;background-color:rgba(255,255,255,.9)}.thumbnail-slider .slick-prev{left:5px}.thumbnail-slider .slick-next{right:5px}.thumbnail-slider .slick-prev:before,.thumbnail-slider .slick-next:before{color:#333;font-size:14px}}.image-container{position:relative;border-radius:8px;overflow:hidden;background-color:#f0f2f5}.main-image-container{min-height:300px;width:100%}.thumbnail-container{height:80px;width:80px}.related-product-image-container{height:280px;overflow:hidden}.preloader-shimmer{position:absolute;top:0;left:0;width:100%;height:100%;background-image:linear-gradient(to right,#f0f2f5 0%,#e4e6e9 50%,#f0f2f5 100%);background-size:200% 100%;animation:shimmer 1.5s linear infinite;z-index:5;transition:opacity .5s ease}.preloader-shimmer.hidden{opacity:0;pointer-events:none}@keyframes shimmer{0%{background-position:200% 0}100%{background-position:-200% 0}}.image-container img{opacity:0;transition:opacity .5s ease;}.image-container img.loaded{opacity:1;}.related-product-card .related-product-image{width:100%;height:100%;object-fit:cover}.product-actions-container button:disabled,#decreaseQuantity:disabled,#increaseQuantity:disabled{background-color:#ccc!important;border-color:#ccc!important;cursor:not-allowed;opacity:.6}.size-box.out-of-stock{opacity:0.4;cursor:not-allowed;position:relative;overflow:hidden}.size-box.out-of-stock::after{content:'';position:absolute;top:50%;left:0;width:100%;height:1.5px;background-color:#a0a0a0;transform:translateY(-50%) rotate(-10deg)}.related-products-section{padding:40px 0;background-color:#fafafa}.related-products-section .section-title{font-size:1.75rem;font-weight:600;color:#333;text-align:center;margin-bottom:30px}#related-products-slider, #category-products-slider, #recent-products-slider{padding:0 50px}.splide .splide__slide{padding:10px}.splide .related-product-card{display:block;background-color:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 15px rgba(0,0,0,.05);text-decoration:none;color:inherit;transition:transform .3s ease,box-shadow .3s ease}.splide .related-product-card:hover{transform:translateY(-5px);box-shadow:0 8px 25px rgba(0,0,0,.1)}.splide .product-info{padding:15px}.splide .product-name{font-size:1rem;font-weight:500;color:#333;margin-bottom:8px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.splide .product-price{font-size:1.1rem;font-weight:600;color:#470B49}.splide .splide__arrow{background:#fff;width:45px;height:45px;border-radius:50%;box-shadow:0 2px 10px rgba(0,0,0,.1);opacity:.8;transition:opacity .3s ease}.splide .splide__arrow:hover{opacity:1}.splide .splide__arrow svg{fill:#470B49;width:1.2em;height:1.2em}.splide .splide__arrow--prev{left:15px}.splide .splide__arrow--next{right:15px}
/* --- MOBILE VIEW FIXES --- */
@media (max-width: 767px){
    .related-products-section .section-title{font-size:1.4rem;font-weight:bold;margin-bottom:20px}
    .splide .related-product-image{height:240px}
    #related-products-slider, #category-products-slider, #recent-products-slider{padding:0 15px}
    .splide .splide__arrow{width:35px;height:35px}
    .splide .splide__arrow--prev{left:-5px}
    .splide .splide__arrow--next{right:-5px}
    /* --- FIX: Adjust spacing on related product cards for mobile --- */
    .splide .product-info{padding:8px 12px}
    .splide .product-name{font-size:.9rem;margin-bottom:4px}
    .splide .product-price{font-size:1rem}
}
</style>
</head>
<body>
<div id="cartMessageContainer" class="mt-3 overlay-message" style="display: none;">
    <div id="cartMessage" class="alert" role="alert"></div>
</div>
<div class="container mt-4">
    <div class="row">
        <div class="col-md-6">
            <?php
            $default_image = 'images1/default.jpg';
            $main_image_src = $default_image;
            if (!empty($images)) {
                $first_color_with_images = array_key_first($images);
                if (!empty($images[$first_color_with_images][0])) {
                    $main_image_src = $images[$first_color_with_images][0];
                }
            }
            ?>
            <div class="image-container main-image-container">
                <div class="preloader preloader-shimmer"></div>
                <img id="mainImage" src="<?php echo htmlspecialchars($main_image_src); ?>" alt="Main Image" class="img-fluid main-image mb-3">
            </div>
            <div class="thumbnail-slider-container">
                <div class="thumbnail-slider">
                    <?php
                    if (!empty($images)) {
                        foreach ($images as $color => $paths) {
                            foreach ($paths as $path) {
                                echo '<div><div class="image-container thumbnail-container"><div class="preloader preloader-shimmer"></div><img src="' . htmlspecialchars($path) . '" alt="Thumbnail" class="thumbnail-img" data-color="' . htmlspecialchars($color) . '"></div></div>';
                            }
                        }
                    }
                    ?>
                </div>
            </div>
        </div>
        <div class="col-md-6 products">
            <h1><?php echo htmlspecialchars($product['product_name']); ?></h1>
            <?php
            $rating_query = $pdo->prepare("SELECT AVG(rating) AS average_rating, COUNT(rating) as rating_count FROM reviews WHERE product_id = :product_id");
            $rating_query->execute([':product_id' => $product['product_id']]);
            $rating_result = $rating_query->fetch(PDO::FETCH_ASSOC);
            $average_rating = round($rating_result['average_rating'] ?? 0, 1);
            $rating_count = $rating_result['rating_count'] ?? 0;
            ?>
            <div class="product-rating">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <span class="star <?php echo $i <= $average_rating ? 'filled' : ''; ?>">★</span>
                <?php endfor; ?>
                <span>(<?php echo $rating_count; ?>)</span>
            </div>
            <h4 class="price-display">Price: <span id="currentPrice">₹<?php echo htmlspecialchars(number_format($product['base_price'], 2)); ?></span></h4>
            
            <!-- FIX: Display accurate initial stock status based on total product stock. JS will update this on selection. -->
            <div id="stockStatus" class="mb-3">
                <?php if ($total_product_stock > 0): ?>
                    <strong style="color: green;">In Stock</strong>
                    <small class="text-muted">(Total: <?php echo $total_product_stock; ?> available across all options)</small>
                <?php else: ?>
                    <strong style="color: red;">Out of Stock</strong>
                <?php endif; ?>
            </div>

            <?php
            $available_colors = !empty($variants) ? array_unique(array_column($variants, 'color')) : [];
            if (!empty($available_colors)):
            ?>
                <div class="form-group mb-3">
                    <label class="form-label">Available Colors:</label>
                    <section id="color-swatch-slider" class="splide mt-2" aria-label="Product color options">
                        <div class="splide__track">
                            <ul class="splide__list">
                                <?php
                                foreach ($available_colors as $color):
                                    $hexcode = array_column($variants, 'hexcode', 'color')[$color] ?? '#FFFFFF';
                                ?>
                                    <li class="splide__slide">
                                        <div class="color-circle" data-color="<?php echo htmlspecialchars($color); ?>" style="width: 35px; height: 35px; border-radius: 50%; background-color: <?php echo htmlspecialchars($hexcode); ?>; border: 1px solid #dee2e6; cursor: pointer; margin: 0 auto;" title="<?php echo htmlspecialchars($color); ?>"></div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </section>
                    <div id="selectedColorDisplay" class="mt-3"></div>
                </div>
            <?php endif; ?>
            <div class="form-group">
                <label>Available Sizes:</label>
                <div id="sizeContainer">
                    <p class="text-muted">Please select a color to see available sizes.</p>
                </div>
            </div>
            <div class="form-group mb-4">
                <p class="mb-2">Quantity</p>
                <div class="d-inline-flex align-items-center">
                    <button type="button" class="btn  py-1 px-2" id="decreaseQuantity"><i class="fas fa-minus"></i></button>
                    <span id="quantityDisplay" class="mx-2 mx-md-3 fw-bold fs-5">1</span>
                    <button type="button" class="btn  py-1 px-2" id="increaseQuantity"><i class="fas fa-plus"></i></button>
                </div>
            </div>
            <?php
            $is_in_wishlist = false;
            if ($user_id) { $wishlist_check_stmt = $pdo->prepare("SELECT 1 FROM wishlist WHERE user_id = ? AND product_id = ? LIMIT 1"); $wishlist_check_stmt->execute([$user_id, $product_id]); if ($wishlist_check_stmt->fetch()) { $is_in_wishlist = true; } }
            $wishlist_btn_class = $is_in_wishlist ? 'wishlist-icon-btn active' : 'wishlist-icon-btn';
            ?>
            <div class="mb-3 del"><h6>Usually Delivered within 3 days </h6><h6>Guaranteed Delivery within: <?php echo $expectedDeliveryDate; ?></h6></div>
            <div class="product-actions-container">
                <button class="btn btn-primary butn" id="addToCart">Add to Cart</button>
                <button class="btn btn-success butn" id="buyNow">Buy Now</button>
                <button class="<?php echo $wishlist_btn_class; ?>" id="product-page-wishlist-btn" data-product-id="<?php echo $product_id; ?>" title="Add to Wishlist"><i class="far fa-heart"></i></button>
            </div>

            <div class="trust-badge-container">
                <div class="trust-badge"><i class="fas fa-shield-alt"></i><span>Secure<br>Payments</span></div>
                <div class="trust-badge"><i class="fas fa-truck"></i><span>Fast Nationwide<br>Shipping</span></div>
                <div class="trust-badge"><i class="fas fa-undo"></i><span>Easy 3-Day<br>Returns</span></div>
            </div>
            <div class="payment-methods">
                <img src="https://img.icons8.com/color/48/000000/visa.png" alt="Visa"><img src="https://img.icons8.com/color/48/000000/mastercard.png" alt="Mastercard"><img src="https://img.icons8.com/color/48/000000/paypal.png" alt="Paypal">
            </div>

            <div class="product-details-accordion">
                <div class="accordion-item">
                    <div class="accordion-header active">Description</div>
                    <div class="accordion-content" style="display: block;"><p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p></div>
                </div>
                <div class="accordion-item">
                    <div class="accordion-header">Product Details</div>
                    <div class="accordion-content"><ul><li><strong>Material:</strong> 100% Premium Combed Cotton</li><li><strong>Fabric Weight:</strong> 180 GSM</li><li><strong>Care:</strong> Machine wash cold, inside-out. Avoid bleaching and ironing directly on the print.</li><li><strong>Origin:</strong> Made with pride in India</li></ul></div>
                </div>
                <div class="accordion-item">
                    <div class="accordion-header">Shipping & Returns</div>
                    <div class="accordion-content"><p>We offer fast and reliable shipping across the country. Most orders are dispatched within 24 hours.</p><p>Not satisfied with your purchase? We offer a hassle-free 14-day return policy. Please visit our returns page for more information.</p></div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php try {
    $related_products_query = "SELECT product_id, product_name, base_price FROM products WHERE is_active = 1 AND product_id != :current_product_id ORDER BY RAND() LIMIT 10";
    $related_stmt = $pdo->prepare($related_products_query);
    $related_stmt->execute([':current_product_id' => $product_id]);
    if ($related_stmt && $related_stmt->rowCount() > 0): ?>
    <section class="related-products-section">
        <div class="container">
            <h2 class="section-title">YOU MAY ALSO LIKE</h2>
            <section id="related-products-slider" class="splide" aria-label="Related Products">
                <div class="splide__track">
                    <ul class="splide__list">
                        <?php while ($related_row = $related_stmt->fetch(PDO::FETCH_ASSOC)) {
                            $related_image_query = $pdo->prepare("SELECT pi.image_path FROM productimages pi JOIN productvariants pv ON pi.variant_id = pv.variant_id WHERE pv.product_id = ? ORDER BY pi.image_id ASC LIMIT 1");
                            $related_image_query->execute([$related_row['product_id']]);
                            $related_image_path = $related_image_query->fetchColumn() ?? 'images1/default.jpg';
                            echo '<li class="splide__slide"><a href="productdet.php?product_id=' . $related_row['product_id'] . '" class="related-product-card"><div class="image-container related-product-image-container"><div class="preloader preloader-shimmer"></div><img src="' . htmlspecialchars($related_image_path) . '" alt="' . htmlspecialchars($related_row['product_name']) . '" class="related-product-image"></div><div class="product-info"><h3 class="product-name">' . htmlspecialchars($related_row['product_name']) . '</h3><p class="product-price">₹ ' . htmlspecialchars(number_format($related_row['base_price'], 2)) . '</p></div></a></li>';
                        } ?>
                    </ul>
                </div>
            </section>
        </div>
    </section>
<?php endif;
} catch (Exception $e) { error_log("Error loading YOU MAY ALSO LIKE section: " . $e->getMessage()); } ?>


<?php try {
    if (isset($product['category_id']) && !empty($product['category_id'])):
        $category_products_query = "SELECT product_id, product_name, base_price FROM products WHERE is_active = 1 AND category_id = :category_id AND product_id != :current_product_id ORDER BY RAND() LIMIT 10";
        $category_stmt = $pdo->prepare($category_products_query);
        $category_stmt->execute([':category_id' => $product['category_id'], ':current_product_id' => $product_id]);
        if ($category_stmt && $category_stmt->rowCount() > 0): ?>
        <section class="related-products-section" style="background-color: #fff;">
            <div class="container">
                <h2 class="section-title">MORE FROM THIS CATEGORY</h2>
                <section id="category-products-slider" class="splide" aria-label="More Products From This Category">
                    <div class="splide__track">
                        <ul class="splide__list">
                            <?php while ($category_row = $category_stmt->fetch(PDO::FETCH_ASSOC)) {
                                $related_image_query->execute([$category_row['product_id']]);
                                $related_image_path = $related_image_query->fetchColumn() ?? 'images1/default.jpg';
                                echo '<li class="splide__slide"><a href="productdet.php?product_id=' . $category_row['product_id'] . '" class="related-product-card"><div class="image-container related-product-image-container"><div class="preloader preloader-shimmer"></div><img src="' . htmlspecialchars($related_image_path) . '" alt="' . htmlspecialchars($category_row['product_name']) . '" class="related-product-image"></div><div class="product-info"><h3 class="product-name">' . htmlspecialchars($category_row['product_name']) . '</h3><p class="product-price">₹ ' . htmlspecialchars(number_format($category_row['base_price'], 2)) . '</p></div></a></li>';
                            } ?>
                        </ul>
                    </div>
                </section>
            </div>
        </section>
        <?php endif;
    endif;
} catch (Exception $e) { error_log("Error loading MORE FROM CATEGORY section: " . $e->getMessage()); } ?>

<?php try {
    $recent_ids = array_filter($_SESSION['recently_viewed'] ?? [], function($id) use ($product_id) {
        return $id != $product_id;
    });

    if (!empty($recent_ids)):
        $placeholders = implode(',', array_fill(0, count($recent_ids), '?'));
        $recent_products_query = "SELECT product_id, product_name, base_price FROM products WHERE product_id IN ($placeholders) ORDER BY FIELD(product_id, ". implode(',', array_map('intval', array_values($recent_ids))) .")";
        $recent_stmt = $pdo->prepare($recent_products_query);
        $recent_stmt->execute(array_values($recent_ids));
        if ($recent_stmt && $recent_stmt->rowCount() > 0):
?>
<section class="related-products-section">
    <div class="container">
        <h2 class="section-title">YOUR RECENTLY VIEWED ITEMS</h2>
        <section id="recent-products-slider" class="splide" aria-label="Recently Viewed Products">
            <div class="splide__track">
                <ul class="splide__list">
                    <?php while ($recent_row = $recent_stmt->fetch(PDO::FETCH_ASSOC)) {
                        $related_image_query->execute([$recent_row['product_id']]);
                        $related_image_path = $related_image_query->fetchColumn() ?? 'images1/default.jpg';
                        echo '<li class="splide__slide"><a href="productdet.php?product_id=' . $recent_row['product_id'] . '" class="related-product-card"><div class="image-container related-product-image-container"><div class="preloader preloader-shimmer"></div><img src="' . htmlspecialchars($related_image_path) . '" alt="' . htmlspecialchars($recent_row['product_name']) . '" class="related-product-image"></div><div class="product-info"><h3 class="product-name">' . htmlspecialchars($recent_row['product_name']) . '</h3><p class="product-price">₹ ' . htmlspecialchars(number_format($recent_row['base_price'], 2)) . '</p></div></a></li>';
                    } ?>
                </ul>
            </div>
        </section>
    </div>
</section>
<?php endif; endif;
} catch (Exception $e) { error_log("Error loading RECENTLY VIEWED section: " . $e->getMessage()); } ?>

<div class="product-reviews-section">
    <h2 class="reviews-title">Customer Reviews</h2>
    <div class="reviews-container">
        <div class="reviews-list">
            <?php
            $review_query = "SELECT reviewer_name, review_text, rating, created_at FROM reviews WHERE product_id = :product_id ORDER BY created_at DESC";
            $stmt = $pdo->prepare($review_query);
            $stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
            $stmt->execute();
            if ($stmt->rowCount() > 0) {
                while ($review = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    echo "<div class='review-item'><div class='review-rating'>";
                    for ($i = 1; $i <= 5; $i++) { echo "<span class='star " . ($i <= $review['rating'] ? 'filled' : '') . "'>★</span>"; }
                    echo "</div><p class='reviewer-name'>" . htmlspecialchars($review['reviewer_name']) . " <span class='review-date'>" . date('M d, Y', strtotime($review['created_at'])) . "</span></p>";
                    echo "<p class='review-text'>" . nl2br(htmlspecialchars($review['review_text'])) . "</p></div>";
                }
            } else {
                echo "<p>No reviews yet. Be the first to review this product!</p>";
            }
            ?>
        </div>
        <div class="review-form">
            <h3>Write a Review</h3>
            <form id="reviewForm" onsubmit="return false;"><label for="reviewer-name">Your Name:</label><input type="text" id="reviewer-name" name="reviewer_name" required ><input type="hidden" id="product-id" name="product_id" value="<?php echo $product_id; ?>"><label for="rating">Rating:</label><div class="review-rating"><span class="star" data-rating="1">★</span><span class="star" data-rating="2">★</span><span class="star" data-rating="3">★</span><span class="star" data-rating="4">★</span><span class="star" data-rating="5">★</span></div><label for="review-text">Review:</label><textarea id="review-text" name="review_text" rows="4" required></textarea><button type="button" id="submitReview">Submit Review</button></form>
            <div id="reviewMessage" style="display: none; margin-top: 15px; padding: 10px; border-radius: 5px;"></div>
        </div>
    </div>
</div>
<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://kit.fontawesome.com/5dadae7ae0.js" crossorigin="anonymous"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@splidejs/splide@4.1.4/dist/js/splide.min.js"></script>
<script>
$(document).ready(function () {
    const images = <?= json_encode($images) ?>;
    const variants = <?= json_encode($variants) ?>;
    const basePrice = <?= (float)$product['base_price'] ?>;
    const productId = <?= (int)$product_id ?>;
    let selectedColor = null, selectedSize = null, quantity = 1;
    let currentStockCount = 0;

    const mainImage = $('#mainImage');
    const stockStatusEl = $('#stockStatus');
    const sizeContainerEl = $('#sizeContainer');
    const colorSliderElement = $('#color-swatch-slider');
    const thumbnailSlider = $('.thumbnail-slider');
    const addToCartBtn = $('#addToCart');
    const buyNowBtn = $('#buyNow');

    function handleImageLoading(containerSelector) {
        $(containerSelector).each(function() {
            const container = $(this); const image = container.find('img'); const preloader = container.find('.preloader-shimmer');
            preloader.removeClass('hidden');
            image.on('load', function() { $(this).addClass('loaded'); preloader.addClass('hidden'); }).on('error', function() { preloader.addClass('hidden'); });
            if (image.get(0) && image.get(0).complete) { image.trigger('load'); }
        });
    }

    async function handleProtectedAction(loggedInCallback) {
        try {
            const response = await fetch('check_session.php'); const session = await response.json();
            if (session.loggedIn) { loggedInCallback(); }
            else { window.location.href = 'login.php?redirect_url=' + encodeURIComponent(window.location.href); }
        } catch (error) { alert('Could not verify your login status. Please check your connection.'); }
    }

    function setActionButtonsState(enabled) {
        addToCartBtn.add(buyNowBtn).prop('disabled', !enabled);
        if (!enabled) { addToCartBtn.text('Out of Stock'); buyNowBtn.text('Out of Stock'); }
        else { addToCartBtn.text('Add to Cart'); buyNowBtn.text('Buy Now'); }
    }

    function updatePrice() {
        let finalPrice = basePrice; if (selectedSize === '3XL') { finalPrice += 100; }
        const formattedPrice = `₹${finalPrice.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        $('#currentPrice').css('opacity', 0).text(formattedPrice).animate({ opacity: 1 }, 200);
    }

    // --- FIX: Rewritten function for robust stock handling ---
    function updateAvailableSizes(color) {
        const availableVariants = variants.filter(v => v.color === color);
        const masterSizeOrder = ['S', 'M', 'L', 'XL', '2XL', '3XL'];
        availableVariants.sort((a, b) => masterSizeOrder.indexOf(a.size) - masterSizeOrder.indexOf(b.size));
        sizeContainerEl.empty();
        selectedSize = null;

        if (availableVariants.length > 0) {
            availableVariants.forEach(variant => {
                const isOutOfStock = parseInt(variant.stock_count, 10) <= 0;
                const sizeBox = $(`<div class="size-box" data-size="${variant.size}">${variant.size}</div>`);
                if (isOutOfStock) { sizeBox.addClass('out-of-stock').attr('title', 'Out of Stock'); }
                sizeContainerEl.append(sizeBox);
            });
            const firstInStockSize = sizeContainerEl.find('.size-box:not(.out-of-stock)').first();
            if (firstInStockSize.length) {
                // Auto-select the first available size for this color
                firstInStockSize.trigger('click');
            } else {
                // All sizes for this color are out of stock. Update UI accordingly.
                selectedSize = null;
                stockStatusEl.html('<strong style="color: red;">Out of Stock</strong> <small class="text-muted">(for this color)</small>');
                setActionButtonsState(false);
                currentStockCount = 0;
                updateQuantityControls();
            }
        } else {
            // No variants found for this color
            sizeContainerEl.html('<p class="text-muted">Currently unavailable in this color.</p>');
            stockStatusEl.html('<strong style="color: red;">Out of Stock</strong>');
            currentStockCount = 0;
            setActionButtonsState(false);
            updateQuantityControls();
        }
    }

    function updateQuantityControls() {
        $('#quantityDisplay').text(quantity);
        $('#decreaseQuantity').prop('disabled', quantity <= 1);
        $('#increaseQuantity').prop('disabled', quantity >= currentStockCount || currentStockCount <= 0);
    }

    // --- FIX: Rewritten function for clearer stock messages ---
    function updateStockStatus() {
        if (!selectedColor || !selectedSize) {
            // This case is now handled by updateAvailableSizes, but this is a safe fallback.
            currentStockCount = 0;
            setActionButtonsState(false);
            updateQuantityControls();
            return;
        }
        const variant = variants.find(v => v.color === selectedColor && v.size === selectedSize);
        currentStockCount = variant ? parseInt(variant.stock_count, 10) : 0;
        if (currentStockCount > 0) {
            stockStatusEl.html(`<strong style="color: green;">In Stock</strong> <small class="text-muted">(${currentStockCount} available for this selection)</small>`);
            setActionButtonsState(true);
            if (quantity > currentStockCount) { quantity = currentStockCount; }
        } else {
            stockStatusEl.html('<strong style="color: red;">Out of Stock</strong> <small class="text-muted">(for this selection)</small>');
            setActionButtonsState(false);
            quantity = 1;
        }
        updateQuantityControls();
    }

    function displayCartMessage(message, type) {
        const cartMessageContainer = $('#cartMessageContainer'); const cartMessage = $('#cartMessage');
        cartMessage.text(message).removeClass('alert-success alert-danger').addClass(type === 'success' ? 'alert-success' : 'alert-danger');
        cartMessageContainer.fadeIn(); setTimeout(() => cartMessageContainer.fadeOut(), 3000);
    }

    if (colorSliderElement.length && colorSliderElement.find('.splide__slide').length > 0) {
        new Splide(colorSliderElement[0], { perPage: 8, gap: '1rem', pagination: false, arrows: true, breakpoints: { 1200: { perPage: 7 }, 992: { perPage: 6 }, 768: { perPage: 5 }, 576: { perPage: 4 } } }).mount();
        colorSliderElement.on('click', '.color-circle', function () {
            selectedColor = $(this).data('color'); $('#color-swatch-slider .color-circle').removeClass('active'); $(this).addClass('active');
            $('#selectedColorDisplay').html(`<strong>Color:</strong> ${selectedColor}`);
            if (images[selectedColor]?.length) {
                mainImage.attr('src', images[selectedColor][0]); handleImageLoading('.main-image-container');
                if (thumbnailSlider.hasClass('slick-initialized')) {
                    const slideIndex = thumbnailSlider.find(`.thumbnail-img[data-color="${selectedColor}"]`).first().closest('.slick-slide').data('slick-index');
                    if (slideIndex !== undefined) thumbnailSlider.slick('slickGoTo', slideIndex);
                }
            }
            updateAvailableSizes(selectedColor);
        });
    }

    sizeContainerEl.on('click', '.size-box:not(.out-of-stock)', function () {
        sizeContainerEl.find('.size-box').removeClass('active'); $(this).addClass('active');
        selectedSize = $(this).data('size'); quantity = 1; updatePrice(); updateStockStatus();
    });

    $('#increaseQuantity').on('click', () => { if (quantity < currentStockCount) { quantity++; updateQuantityControls(); } });
    $('#decreaseQuantity').on('click', () => { if (quantity > 1) { quantity--; updateQuantityControls(); } });

    addToCartBtn.on('click', function () {
        if (!selectedColor || !selectedSize) { displayCartMessage("Please select a color and size.", "error"); return; }
        if (currentStockCount <= 0 || quantity > currentStockCount) { displayCartMessage("This item is out of stock or the selected quantity is unavailable.", "error"); return; }
        handleProtectedAction(() => $.ajax({ url: 'addToCart.php', method: 'POST', data: { product_id: productId, color: selectedColor, size: selectedSize, quantity: quantity }, dataType: 'json', success: (r) => displayCartMessage(r.message || "Action completed.", r.success ? "success" : "error"), error: () => displayCartMessage("Failed to add to cart. Please try again.", "error") }));
    });

    buyNowBtn.on('click', function() {
        if (!selectedColor || !selectedSize) { displayCartMessage("Please select a color and size.", "error"); return; }
        if (currentStockCount <= 0 || quantity > currentStockCount) { displayCartMessage("This item is out of stock or the selected quantity is unavailable.", "error"); return; }
        handleProtectedAction(() => {
            const form = $('<form action="checkout.php" method="POST" style="display:none;"></form>');
            form.append(`<input type="hidden" name="product_id" value="${productId}"><input type="hidden" name="color" value="${selectedColor}"><input type="hidden" name="size" value="${selectedSize}"><input type="hidden" name="quantity" value="${quantity}">`);
            $('body').append(form); form.submit();
        });
    });

    $('#product-page-wishlist-btn').on('click', function(e) { e.preventDefault(); const button = $(this); if (button.hasClass('processing')) return; handleProtectedAction(() => { button.addClass('processing').html('<span class="spinner-border spinner-border-sm"></span>'); $.ajax({ url: 'add_to_wishlist.php', method: 'POST', data: { product_id: productId }, dataType: 'json', success: (r) => { if (r.success) { button.toggleClass('active', r.action === 'added'); } else { alert(r.message || 'An error occurred.'); } }, error: () => alert('Could not connect to the server.'), complete: () => button.removeClass('processing').html('<i class="far fa-heart"></i>') }); }); });

    $('.accordion-header').on('click', function() {
        $(this).toggleClass('active');
        $(this).next('.accordion-content').slideToggle(200);
    });

    handleImageLoading('.image-container');
    if (thumbnailSlider.find('img').length > 4) {
        $('.thumbnail-slider-container').css('padding', '0 35px');
        thumbnailSlider.slick({ slidesToShow: 4.5, slidesToScroll: 2, arrows: true, dots: false, infinite: false, responsive: [{ breakpoint: 768, settings: { slidesToShow: 3.5 } }, { breakpoint: 576, settings: { slidesToShow: 3.2 } }] });
    } else { thumbnailSlider.find('.thumbnail-img').first().addClass('active-thumbnail'); }

    thumbnailSlider.on('click', '.thumbnail-img, .slick-slide', function() {
        const clickedImg = $(this).is('img') ? $(this) : $(this).find('img');
        mainImage.fadeOut(150, function() { $(this).attr('src', clickedImg.attr('src')).fadeIn(200); handleImageLoading('.main-image-container'); });
        if (!thumbnailSlider.hasClass('slick-initialized')) { $('.thumbnail-slider .thumbnail-img').removeClass('active-thumbnail'); clickedImg.addClass('active-thumbnail'); }
    });

    const splideOptions = {
        type: 'loop', perPage: 4, perMove: 1, gap: '1rem', autoplay: true, interval: 3500,
        pauseOnHover: true, pagination: false,
        breakpoints: { 1200: { perPage: 3 }, 992: { perPage: 3, gap: '0.8rem' }, 767: { perPage: 2.2, gap: '0.8rem' }, 480: { perPage: 1.5, gap: '0.5rem' } }
    };

    const relatedSlider = document.getElementById('related-products-slider'); if (relatedSlider) new Splide(relatedSlider, splideOptions).mount();
    const categorySlider = document.getElementById('category-products-slider'); if (categorySlider) new Splide(categorySlider, splideOptions).mount();
    const recentSlider = document.getElementById('recent-products-slider'); if (recentSlider) new Splide(recentSlider, splideOptions).mount();

    // Initial page setup
    if ($('#color-swatch-slider .color-circle').length > 0) {
        $('#color-swatch-slider .color-circle').first().trigger('click');
    } else {
        // No variants/colors available at all.
        sizeContainerEl.html('<p class="text-muted">This product is currently unavailable.</p>');
        setActionButtonsState(false);
    }
    // Set initial state of buttons based on total stock
    if (<?= $total_product_stock ?> <= 0) {
        setActionButtonsState(false);
    }
    updateQuantityControls();

    // --- REVIEWS SCRIPTING ---
    let userRating = 0;
    $('#reviewForm .star').on('click', function() {
        userRating = $(this).data('rating');
        $('#reviewForm .star').removeClass('selected').filter(function() { return $(this).data('rating') <= userRating; }).addClass('selected');
    });

    $('#submitReview').on('click', function() {
        const reviewText = $('#review-text').val().trim();
        const reviewerName = $('#reviewer-name').val().trim();

        if (userRating === 0) { displayReviewMessage("Please select a rating.", "error"); return; }
        if (reviewText.length < 10) { displayReviewMessage("Review must be at least 10 characters long.", "error"); return; }
        if (reviewerName.length < 3) { displayReviewMessage("Name must be at least 3 characters long.", "error"); return; }

        handleProtectedAction(() => {
            $.ajax({
                url: 'submit_review.php',
                method: 'POST',
                data: { product_id: productId, reviewer_name: reviewerName, review_text: reviewText, rating: userRating },
                dataType: 'json',
                success: function(r) {
                    if (r.success) {
                        displayReviewMessage("Your review has been submitted successfully!", "success");
                        setTimeout(() => window.location.reload(), 1500);
                    } else {
                        displayReviewMessage(r.message || "Failed to submit review. Please try again.", "error");
                    }
                },
                error: function() { displayReviewMessage("Failed to submit review. Please check your connection.", "error"); }
            });
        });
    });

    function displayReviewMessage(message, type) {
        const reviewMessageEl = $('#reviewMessage');
        reviewMessageEl.text(message).removeClass('alert-success alert-danger').addClass(type === 'success' ? 'alert-success' : 'alert-danger').fadeIn();
    }
});
</script>
</body>
</html>