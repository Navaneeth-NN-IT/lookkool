<?php
// Set error reporting for development. It's recommended to turn this off on a live server.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'header.php';

// Clear session flag for order completion to prevent it from persisting.
if (isset($_SESSION['order_completed'])) {
    unset($_SESSION['order_completed']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Look Kool, Coimbatore</title>
  <meta name="description" content="Look Kool offers the best fashion styles for modern women. Discover exclusive designs, enjoy online support, and benefit from our 3-day return policy.">
  <meta name="keywords" content="Look Kool, fashion, women's wear, Coimbatore, exclusive designs, Womens dress, Womens boutique, womens boutique in coimbatore">
  <meta name="author" content="Look Kool">
  <meta name="robots" content="index, follow">
  <meta name="theme-color" content="#470B49">
  <meta http-equiv="Content-Language" content="en">

  <!-- SEO and Social Meta Tags -->
  <link rel="canonical" href="https://lookkoolladiesworld.com/">
  <meta property="og:title" content="Look Kool, Coimbatore">
  <meta property="og:description" content="Look Kool offers the best fashion styles for modern women in Coimbatore. Discover exclusive designs, enjoy online support, and benefit from our 3-day return policy.">
  <meta property="og:image" content="https://lookkoolladiesworld.com/images1/Logo.jpg">
  <meta property="og:url" content="https://lookkoolladiesworld.com/">
  <meta property="og:type" content="website">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="Look Kool, Coimbatore">
  <meta name="twitter:description" content="Look Kool offers the best fashion styles for modern women in Coimbatore. Discover exclusive designs, enjoy online support, and benefit from our 3-day return policy.">
  <meta name="twitter:image" content="https://lookkoolladiesworld.com/images1/Logo.jpg">

  <!-- Favicon and Fonts -->
  <link rel="shortcut icon" href="https://lookkoolladiesworld.com/images1/Logo.jpg" type="image/x-icon">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css">
  <link href="https://fonts.googleapis.com/css?family=Kaushan+Script|Montserrat:400,600,500,700&subset=cyrillic-ext" rel="stylesheet">
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Arsenal+SC:ital,wght@0,400;0,700;1,400;1,700&family=Montserrat+Alternates:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900&family=Playwrite+FR+Moderne:wght@100..400&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Vollkorn+SC&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Satisfy&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@splidejs/splide@4.1.4/dist/css/splide.min.css">

  <!-- JSON-LD Structured Data -->
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "Organization",
    "name": "Look Kool Ladies World",
    "url": "https://lookkoolladiesworld.com",
    "logo": "https://lookkoolladiesworld.com/images1/Logo.jpg",
    "sameAs": [
      "https://www.youtube.com/@lookkool08124r",
      "https://www.instagram.com/look_kool_coimbatore"
    ]
  }
  </script>
  
  <style>
    /* === STYLES FROM ORIGINAL CODE === */
    .lc-card__image-wrapper { position: relative; }
    
    /* === FIX: Redesigned Product Tag for a professional look === */
    .lc-card__label {
        position: absolute;
        top: 10px;
        left: 10px;
        background-color: #e53935;
        color: white;
        padding: 3px 9px;
        border-radius: 4px;
        font-size: 11px;
        font-weight: 500;
        z-index: 3; /* Ensures it's above wishlist icon */
        text-transform: uppercase;
        letter-spacing: 0.5px;
        box-shadow: 0 1px 4px rgba(0,0,0,0.25);
    }
    
    .lc-card__price { display: flex; align-items: center; gap: 10px; }
    .lc-card__mrp { color: #888; font-size: 0.9em; text-decoration: line-through; }
    
    /* === NEW: IMAGE PRELOADER STYLES === */
    .image-preloader-wrapper {
        position: relative;
        overflow: hidden;
        background-color: #f0f0f0; /* Placeholder color */
        width: 100%;
        height: 100%;
        border-radius: 12px; /* Match your card style */
    }
    .shimmer-wrapper {
        position: absolute;
        top: 0; left: 0; width: 100%; height: 100%;
        animation: shimmer 2s infinite linear;
        background: linear-gradient(to right, #eff1f3 4%, #e2e2e2 25%, #eff1f3 36%);
        background-size: 1000px 100%;
        opacity: 1;
        transition: opacity 0.5s ease;
        z-index: 1;
    }
    .shimmer-wrapper.loaded {
        opacity: 0;
        pointer-events: none;
    }
    @keyframes shimmer {
        0% { background-position: -1000px 0; }
        100% { background-position: 1000px 0; }
    }
    .preloaded-image {
        opacity: 0;
        transition: opacity 0.4s ease;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .preloaded-image.loaded {
        opacity: 1;
    }
    /* Apply wrapper style to product cards specifically */
    .lc-card__image-wrapper {
        border-radius: 0; /* Reset if parent has it */
    }
  </style>
</head>

<body>
    <!-- Flash Message container for notifications -->
    <div id="flashMessageContainer"></div>
    
<section class="lk-hero-section">
    <div class="lk-hero-container">
        <!-- Left Side: Text Content -->
        <div class="lk-hero-content">
            <span class="lk-hero-tagline">Casual & Top Collections</span>
            <h1 class="lk-hero-headline">The Best Fashion Style For You</h1>
            <p class="lk-hero-description">
                Discover curated pieces that blend timeless elegance with modern trends. Perfect for every occasion, designed for the confident you.
            </p>
            <a href="allproducts.php" class="lk-hero-cta-btn">Shop The Collection</a>
        </div>

        <!-- Right Side: Visual Showcase Grid with Preloaders -->
        <div class="lk-hero-visuals">
            <div class="lk-hero-image-grid">
                <div class="lk-hero-image-card">
                    <div class="image-preloader-wrapper">
                        <div class="shimmer-wrapper"></div>
                        <img src="images/black.jpg" alt="Elegant blouse" class="lk-hero-product-img preloaded-image" loading="lazy">
                    </div>
                </div>
                <div class="lk-hero-image-card" style="margin-top: -30px;">
                    <div class="image-preloader-wrapper">
                        <div class="shimmer-wrapper"></div>
                        <img src="images/red.jpg" alt="Summer dress" class="lk-hero-product-img preloaded-image" loading="lazy">
                    </div>
                </div>
                <div class="lk-hero-image-card" style="margin-top: 20px;">
                    <div class="image-preloader-wrapper">
                        <div class="shimmer-wrapper"></div>
                        <img src="images/blue.jpg" alt="Statement accessory" class="lk-hero-product-img preloaded-image" loading="lazy">
                    </div>
                </div>
                 <div class="lk-hero-image-card" style="margin-top: -15px;">
                    <div class="image-preloader-wrapper">
                        <div class="shimmer-wrapper"></div>
                        <img src="images/green1.jpg" alt="Casual knitwear" class="lk-hero-product-img preloaded-image" loading="lazy">
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
        
<?php
$latest_offers = [];
try {
    include 'connection.php'; // Reuse connection
    $offers_query = $pdo->prepare("
        SELECT o.offer_text, o.coupon_code, p.product_id, p.product_name,
               (SELECT pi.image_path FROM productvariants pv JOIN productimages pi ON pv.variant_id = pi.variant_id WHERE pv.product_id = p.product_id ORDER BY pi.image_id ASC LIMIT 1) AS product_image
        FROM offers o JOIN products p ON o.product_id = p.product_id
        WHERE o.is_active = 1 ORDER BY o.offer_id DESC LIMIT 5
    ");
    $offers_query->execute();
    $latest_offers = $offers_query->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Failed to fetch offers: " . $e->getMessage());
    $latest_offers = []; // Ensure it's an empty array on error
}

if (!empty($latest_offers)):
?>
<section id="lk-offer-slider-section" class="splide" aria-label="Latest Offers">
    <div class="splide__track">
        <ul class="splide__list">
            <?php foreach ($latest_offers as $offer): ?>
                <?php
                    $image_path = !empty($offer['product_image']) ? htmlspecialchars($offer['product_image']) : 'images1/default.jpg';
                ?>
                <li class="splide__slide">
                    <div class="lk-offer-slide-content">
                        <div class="lk-offer-slide-image-wrapper" style="background-image: url('<?php echo $image_path; ?>');"></div>
                        <div class="lk-offer-slide-text-wrapper">
                            <span class="lk-offer-slide-badge"><?php echo htmlspecialchars($offer['offer_text']); ?></span>
                            <h2 class="lk-offer-slide-name"><?php echo htmlspecialchars($offer['product_name']); ?></h2>
                            <p class="lk-offer-slide-coupon-label">Use Coupon Code at Checkout:</p>
                            <div class="lk-offer-slide-coupon-code">
                                <span><?php echo htmlspecialchars($offer['coupon_code']); ?></span>
                            </div>
                            <a href="productdet.php?product_id=<?php echo $offer['product_id']; ?>" class="lk-offer-slide-btn">Shop Now</a>
                        </div>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; // No fallback needed if there are no offers, section just won't show ?>

<div class="lc-container" id="productsSection">
    <a name="shop"></a>
    <div class="lc-header">
        <h2 class="lc-title">Latest Collections</h2>
        <a href="allproducts.php" class="lc-explore-all-btn">Explore All Categories</a>
    </div>
    
    <?php
    $all_products_result = null;
    // SECURITY FIX: Wrap database query in a try-catch block
    try {
        $all_products_query = "
            SELECT product_id, product_name, base_price, mrp, label 
            FROM products WHERE is_active = 1 
            ORDER BY priority ASC, product_name ASC LIMIT 20
        ";
        $all_products_result = $pdo->query($all_products_query);
    } catch (PDOException $e) {
        error_log("Failed to fetch latest collections: " . $e->getMessage());
        // $all_products_result remains null, handled below
    }

    if ($all_products_result && $all_products_result->rowCount() > 0):
        $user_wishlist_ids = [];
        if (isset($_SESSION['user_id'])) {
            try {
                $wishlist_stmt = $pdo->prepare("SELECT product_id FROM wishlist WHERE user_id = ?");
                $wishlist_stmt->execute([$_SESSION['user_id']]);
                $user_wishlist_ids = $wishlist_stmt->fetchAll(PDO::FETCH_COLUMN);
            } catch (PDOException $e) {
                 error_log("Failed to fetch wishlist: " . $e->getMessage());
            }
        }
    ?>
    <section id="latest-collections-slider" class="splide" aria-labelledby="lc-title">
        <div class="splide__track">
            <ul class="splide__list">
                <?php while ($product_row = $all_products_result->fetch(PDO::FETCH_ASSOC)): ?>
                    <?php
                    $image_path = 'images1/default.jpg';
                    try {
                        $first_image_query = $pdo->prepare("
                            SELECT pi.image_path FROM productimages pi
                            JOIN productvariants pv ON pi.variant_id = pv.variant_id
                            WHERE pv.product_id = ? ORDER BY pi.image_id ASC LIMIT 1
                        ");
                        $first_image_query->execute([$product_row['product_id']]);
                        $image_row = $first_image_query->fetch(PDO::FETCH_ASSOC);
                        if ($image_row) {
                            $image_path = $image_row['image_path'];
                        }
                    } catch (PDOException $e) {
                        error_log("Failed to fetch image for product " . $product_row['product_id'] . ": " . $e->getMessage());
                    }
                    $is_in_wishlist = in_array($product_row['product_id'], $user_wishlist_ids);
                    $wishlist_btn_class = 'wishlist-btn lc-card__wishlist ' . ($is_in_wishlist ? 'active' : '');
                    ?>
                <li class="splide__slide">
                    <div class="lc-card">
                        <div class="lc-card__image-wrapper image-preloader-wrapper">
                            <!-- PRELOADER ADDED -->
                            <div class="shimmer-wrapper"></div>
                            <a href="productdet.php?product_id=<?php echo $product_row['product_id']; ?>">
                                <img src="<?php echo htmlspecialchars($image_path); ?>" 
                                     alt="<?php echo htmlspecialchars($product_row['product_name']); ?>" 
                                     class="lc-card__image preloaded-image"
                                     loading="lazy">
                            </a>
                            <?php if (!empty($product_row['label'])): ?>
                                <span class="lc-card__label"><?php echo htmlspecialchars($product_row['label']); ?></span>
                            <?php endif; ?>
                            <button class="<?php echo $wishlist_btn_class; ?>" data-product-id="<?php echo $product_row['product_id']; ?>" title="Add to Wishlist">
                                <i class="far fa-heart"></i>
                            </button>
                        </div>
                        <div class="lc-card__details">
                            <h3 class="lc-card__name">
                                <a href="productdet.php?product_id=<?php echo $product_row['product_id']; ?>">
                                    <?php echo htmlspecialchars($product_row['product_name']); ?>
                                </a>
                            </h3>
                            <p class="lc-card__price">
                                <span>₹<?php echo number_format($product_row['base_price'], 2); ?></span>
                                <?php if (isset($product_row['mrp']) && $product_row['mrp'] > $product_row['base_price']): ?>
                                    <span class="lc-card__mrp">₹<?php echo number_format($product_row['mrp'], 2); ?></span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </li>
                <?php endwhile; ?>
            </ul>
        </div>
    </section>
    <?php else: ?>
    <p class="lc-no-products-message">Our latest collections are being prepared. Please check back later!</p>
    <?php endif; ?>
</div>

<div class="parallax">
    <h1>Your Wardrobe’s Happiest Place</h1>
</div>

<a name="why"></a>
<div class="why">
    <div class="container enna"><br>
        <div class="row">
            <div class="col-md-3 col-sm-6 mb-6">
                <div class="text-center">
                    <i class="fa-solid fa-tags fa-2xl" style="color: #470B49;"></i>
                    <h5 class="mt-3">Exclusive Designs</h5>
                    <p>Discover handpicked, unique styles crafted for modern women.</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-6">
                <div class="text-center">
                    <i class="fa-solid fa-rotate-left fa-2xl" style="color: #470B49;"></i>
                    <h5 class="mt-3">3 Days Return</h5>
                    <p>Return product within 3 days for any product you buy.</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-6">
                <div class="text-center">
                    <i class="fa-solid fa-user-group fa-2xl" style="color: #470B49;"></i>
                    <h5 class="mt-3">Online Support</h5>
                    <p>We’re always here for you Monday- Saturday 9 AM to 9 PM.</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 mb-6">
                <div class="text-center">
                    <i class="fa-solid fa-indian-rupee-sign fa-2xl" style="color: #470B49;"></i>
                    <h5 class="mt-3">Lowest Price</h5>
                    <p>We ensure quality products with the best industry prices.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3389.377230280454!2d76.94621689530283!3d11.044163688470993!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ba8f746d437ddfb%3A0x9fbe9c947e0587fc!2sLook%20Kool%20Women's%20Wear!5e0!3m2!1sen!2sin!4v1722517052139!5m2!1sen!2sin" width="100%" height="300" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
<a name="contact"></a>
<footer class="ftr-section">
    <div class="ftr-container">
        <div class="ftr-grid">
            <div class="ftr-col ftr-col-about">
                <a href="index.php" class="ftr-logo"><img src="images1/NewLogo.png" alt="Look Kool Logo"></a>
                <p class="ftr-description">Curating timeless elegance and modern trends for the confident woman. Your style story starts here.</p>
                <div class="ftr-socials">
                    <a href="https://www.instagram.com/look_kool_coimbatore/" target="_blank" rel="noopener noreferrer" title="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" target="_blank" rel="noopener noreferrer" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                </div>
            </div>
            <div class="ftr-col">
                <h3 class="ftr-title">Our Policies</h3>
                <ul class="ftr-links">
                    <li><a href="privacy.html">Privacy Policy</a></li>
                    <li><a href="termsofsale.html">Terms of Sale</a></li>
                    <li><a href="shipping.html">Shipping Policy</a></li>
                    <li><a href="return.html">Return & Refund</a></li>
                    <li><a href="cancellation.html">Cancellation</a></li>
                </ul>
            </div>
            <div class="ftr-col">
                <h3 class="ftr-title">Get In Touch</h3>
                <ul class="ftr-contact">
                    <li><i class="fas fa-map-marker-alt"></i><span>39/8, Union Road, Kavundampalayam, Coimbatore-641030</span></li>
                    <li><i class="fas fa-phone-alt"></i><a href="tel:+919976559167">+91 99765 59167</a></li>
                    <li><i class="fas fa-envelope"></i><a href="mailto:support@lookkoolladiesworld.com">support@lookkoolladiesworld.com</a></li>
                </ul>
            </div>
        </div>
        <div class="ftr-copyright-bar">
            <p class="ftr-copyright-text">Copyright © <?php echo date("Y"); ?> Look Kool. All Rights Reserved.</p>
            <p class="ftr-dev-credit">Developed by <a href="https://skyendinnovations.in/" target="_blank" rel="noopener noreferrer">Skyend Innovations</a></p>
        </div>
    </div>
</footer>

      <!-- SCRIPTS SECTION -->
      <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
      <script src="https://cdn.jsdelivr.net/npm/@splidejs/splide@4.1.4/dist/js/splide.min.js"></script>
      <script src="https://cdn.jsdelivr.net/npm/popper.js@1.12.9/dist/umd/popper.min.js"></script>
      <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/js/bootstrap.min.js"></script>
      <script src="https://unpkg.com/aos@2.3.1/dist/aos.js" defer></script>
      <script src="https://kit.fontawesome.com/5dadae7ae0.js" crossorigin="anonymous"></script>
      <script src="scripts.min.js" defer></script>
        
      <script>
      $(document).ready(function() {

            // --- NEW: IMAGE PRELOADER LOGIC ---
            $('.preloaded-image').each(function() {
                const $image = $(this);
                const $shimmer = $image.closest('.image-preloader-wrapper').find('.shimmer-wrapper');
                const loaded = () => {
                    if ($shimmer.length) $shimmer.addClass('loaded');
                    $image.addClass('loaded');
                };
                if (this.complete && this.naturalHeight !== 0) {
                    loaded();
                } else {
                    $image.on('load', loaded).on('error', loaded);
                }
            });

            // --- Initialize AOS ---
            AOS.init();

            // --- Mobile Navigation ---
            const hamburgerIcon = $('.hamburger-icon');
            const closeIcon = $('.close-icon');
            const navMenu = $('.nav');
            if (hamburgerIcon.length && closeIcon.length && navMenu.length) {
                hamburgerIcon.on('click', function() {
                    navMenu.toggleClass('active');
                    hamburgerIcon.hide();
                    closeIcon.show();
                });
                closeIcon.on('click', function() {
                    navMenu.removeClass('active');
                    hamburgerIcon.show();
                    closeIcon.hide();
                });
            }

            // --- Flash Message Function ---
            function showFlashMessage(message, type = 'success') {
                const container = $('#flashMessageContainer');
                if (!container.length) return;
                let iconClass = 'fas fa-check-circle';
                if (type === 'danger') iconClass = 'fas fa-times-circle';
                if (type === 'warning') iconClass = 'fas fa-exclamation-triangle';
                const alertDiv = $(`<div class="flash-message alert-${type}"><i class="${iconClass}"></i><span>${message}</span></div>`);
                container.append(alertDiv);
                setTimeout(() => alertDiv.addClass('show'), 100);
                setTimeout(() => {
                    alertDiv.removeClass('show');
                    alertDiv.on('transitionend', () => alertDiv.remove());
                }, 4000);
            }
            
            // --- Wishlist AJAX (BUG FIXED) ---
            $(document).on('click', '.wishlist-btn', function(e) {
                e.preventDefault();
                const button = $(this);
                const productId = button.data('product-id');
                if (button.hasClass('processing')) return;
                button.addClass('processing');
                $.ajax({
                    url: 'add_to_wishlist.php',
                    method: 'POST',
                    data: { 
                        product_id: productId,
                        return_url: window.location.href // BUG FIX: Send return URL for proper redirection
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.redirect) { // User is not logged in
                            showFlashMessage('Please log in to use your wishlist.', 'warning');
                            setTimeout(() => { window.location.href = response.redirect; }, 1500);
                        } else if (response.success) { // User is logged in
                            button.toggleClass('active', response.action === 'added');
                            showFlashMessage(response.message, 'success');
                        } else { // Other errors
                            showFlashMessage(response.message || 'An unknown error occurred.', 'danger');
                        }
                    },
                    error: function() {
                        showFlashMessage('Could not connect to the server.', 'danger');
                    },
                    complete: function() {
                        button.removeClass('processing');
                    }
                });
            });

            // --- Splide Sliders ---
            const offerSlider = document.getElementById('lk-offer-slider-section');
            if (offerSlider) {
                new Splide(offerSlider, { type: 'loop', perPage: 1, autoplay: true, interval: 5000, pauseOnHover: true, arrows: true, pagination: true }).mount();
            }
            const latestCollectionsSlider = document.getElementById('latest-collections-slider');
            if (latestCollectionsSlider) {
                new Splide(latestCollectionsSlider, { type: 'loop', perPage: 4, perMove: 1, gap: '1.5rem', pagination: false, arrows: true, breakpoints: { 1200: { perPage: 3 }, 768: { perPage: 2, gap: '1rem' }, 576: { perPage: 2, gap: '0.75rem', arrows: false } } }).mount();
            }
        });
      </script>

      <?php
      // Include the standalone chatbot component
      include 'chatbot.php';
      ?>
</body>
</html>