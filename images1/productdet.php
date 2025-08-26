<?php
require 'connection.php';
include 'header.php'; 
$user_id=$_SESSION['user_id'] ?? null;
$product_id = $_GET['product_id'] ?? null;

if (!$product_id) {
    die("Product ID not provided.");
}



try {
    $product_query = $pdo->prepare("SELECT * FROM products WHERE product_id = :product_id AND is_active = 1");
    $product_query->execute(['product_id' => $product_id]);
    $product = $product_query->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        die("Product not found.");
    }

    $variants_query = $pdo->prepare("
    SELECT variant_id, color, hexcode, size, stock_count 
    FROM productvariants 
    WHERE product_id = :product_id
    ");
    $variants_query->execute(['product_id' => $product_id]);
    $variants = $variants_query->fetchAll(PDO::FETCH_ASSOC);


    $images_query = $pdo->prepare("
    SELECT pi.image_path, pv.color 
    FROM productimages pi 
    JOIN productvariants pv ON pi.variant_id = pv.variant_id 
    WHERE pv.product_id = :product_id
");
$images_query->execute(['product_id' => $product_id]);
$images_result = $images_query->fetchAll(PDO::FETCH_ASSOC);

// Prepare images array with color as key
$images = [];
foreach ($images_result as $row) {
    $images[$row['color']][] = $row['image_path'];
}
echo "<script>const images = " . json_encode($images) . ";</script>";
} catch (Exception $e) {
    die("Error fetching product details: " . $e->getMessage());
}

// Calculate expected delivery date
$expectedDeliveryDate = date('F j, Y', strtotime('+7 days'));

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Look Kool, Coimbatore</title>
    <link rel="shortcut icon" href="images1/Logo.jpg" type="image/x-icon">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.css"/>
<link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick-theme.css"/>
    <link rel="stylesheet" href="productdet.css">
    <link rel="stylesheet" href="productsection.css">
    <link rel="stylesheet" href="productreview.css">
    <link rel="stylesheet" href="nav.css">
    
    <!-- Splide.js Slider CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@splidejs/splide@4.1.4/dist/css/splide.min.css">


</head>

<style>
  /* FIX: Add padding to the slide container */
  /* This creates space around the color circle, preventing the scaled-up 'active' state from overflowing. */
  #color-swatch-slider .splide__slide {
    padding: 8px !important;
  }

  .color-circle.active {
        /* This creates a prominent ring around the selected circle */
        outline: 1px solid #470B49; /* You can change this color */
        outline-offset: 2px;
        transform: scale(1.1); /* Slightly enlarge the selected circle */
    }
    .color-circle {
        /* Smooth transition for the scaling and outline effect */
        transition: transform 0.2s ease, outline-color 0.2s ease;
    }

/* ========================================================= */
/*  COLOR SWATCH SLIDER STYLES (for Splide.js)             */
/* ========================================================= */

/* --- Main Slider Container --- */
#color-swatch-slider {
    /* KEY FIX 1: Reduce space between color circles */
    --splide-gap: 6px; /* Adjust this value to increase/decrease the gap */

    /* Hide the slider until it's ready to prevent layout shifts */
    opacity: 0;
    transition: opacity 0.4s ease;
    visibility: hidden;
}

/* Make the slider visible once Splide.js has initialized it */
#color-swatch-slider.is-initialized {
    opacity: 1;
    visibility: visible;
}

/*
 * The track that holds the sliding list of colors.
 * KEY FIX 2: We add horizontal margin to create space on the left and right
 * for the navigation arrows, so they don't overlap the colors.
*/
#color-swatch-slider .splide__track {
    margin: 0 40px; /* Creates 35px of space on each side for the arrows */
}

/*
 * A single slide/item in the slider (the color circle's container).
 * The padding prevents the 'active' state's outline from being cut off.
*/
#color-swatch-slider .splide__slide {
    padding: 4px; /* Provides space for the active state's outline/scale effect */
}


/* --- Custom Arrow Styling (to match screenshot) --- */
#color-swatch-slider .splide__arrow {
    width: 30px;
    height: 30px;
    background: #e9f5fe; /* Light blue background */
    opacity: 1;
}

#color-swatch-slider .splide__arrow svg {
    fill: #3b82f6; /* Blue icon color */
    width: 1em; /* Adjust icon size */
    height: 1em;
}

#color-swatch-slider .splide__arrow:disabled {
    opacity: 0.2; /* Fade out disabled arrows */
}

/* --- Selected Color Name Display --- */
#selectedColorDisplay {
    font-size: 1rem;
    color: #4a4a4a;
    font-family: sans-serif; /* For a clean look */
}
#selectedColorDisplay strong {
    color: #111;
    font-weight: 600;
}

/* ========================================================= */
/*  MOBILE RESPONSIVE FIX FOR COLOR SWATCH SLIDER        */
/* ========================================================= */

@media (max-width: 767px) {
    /*
     * KEY FIX 3: To center the slider component on mobile, we give it a
     * max-width and use auto margins. This is a robust way to center it.
    */
    #color-swatch-slider {
        max-width: 320px; /* Adjust this width as needed */
        margin-left: auto;
        margin-right: auto;
    }

    /* Adjust track margin for smaller screens */
    #color-swatch-slider .splide__track {
        margin: 0 30px;
    }
}
.thumbnail-slider-container {
    margin-top: 20px;
    position: relative;
}

/* 
  The slider track
  - Uses flexbox for the default non-slider layout.
  - Slick will override this when it initializes.
*/
.thumbnail-slider {
    display: flex;          /* KEY FIX: Aligns thumbnails horizontally by default */
    gap: 6px;               /* KEY FIX: Creates space between thumbnails */
    justify-content: flex-start; /* Aligns thumbnails to the left */
    flex-wrap: wrap;        /* Allows wrapping on very small screens if needed */
    
    margin: 0 30px;         /* Retained for the slider version */
    position: relative;
}

/* 
  Reset our flexbox styles when Slick slider is active.
  Slick adds the .slick-initialized class automatically.
*/
.thumbnail-slider.slick-initialized {
    display: block; /* Revert to block for Slick to control the layout */
    gap: 0;         /* Disable gap, as Slick uses padding on slides */
}


/* Each individual slide (the image's direct wrapper) */
.thumbnail-slider .slick-slide {
    padding: 0 3px; /* Creates the 6px gap for the SLIDER version */
    outline: none; /* Removes focus outline on click */
}

/* The thumbnail image style */
.thumbnail-slider .thumbnail-img {
    width: 80px;
    height: 80px;
    object-fit: cover;
    cursor: pointer;
    border-radius: 8px;
    border: 2px solid transparent;
    opacity: 0.7;
    transition: all 0.3s ease-in-out;
}

/* --- Hover and Active State Effects --- */

/* Hover effect for non-current thumbnails */
.thumbnail-slider .slick-slide:not(.slick-current) .thumbnail-img:hover,
.thumbnail-slider > div:not(.slick-current) .thumbnail-img:hover { /* Added rule for non-slider */
    opacity: 1;
    transform: scale(1.05);
}

/* Style for the currently selected thumbnail (in slider) */
.thumbnail-slider .slick-current .thumbnail-img,
/* Style for the active thumbnail (non-slider) */
.thumbnail-slider .thumbnail-img.active-thumbnail { 
    opacity: 1;
    transform: scale(1.05);
    border-color: #470B49;
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.15);
}

/* --- Main Image Fade-In Animation --- */
#mainImage {
    transition: opacity 0.3s ease-in-out;
}

/* --- Custom Professional Arrows --- */
.thumbnail-slider .slick-prev, 
.thumbnail-slider .slick-next {
    width: 35px;
    height: 35px;
    background-color: #ffffff;
    border-radius: 50%;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.15);
    z-index: 10;
}
.thumbnail-slider .slick-prev { left: -5px; }
.thumbnail-slider .slick-next { right: -5px; }

.thumbnail-slider .slick-prev:before, 
.thumbnail-slider .slick-next:before {
    font-family: 'FontAwesome';
    font-size: 16px;
    color: #470B49;
    font-weight: 900;
}

.slick-prev:before { content: '\f053'; }
.slick-next:before { content: '\f054'; }

.slick-disabled { 
    opacity: 0;
    pointer-events: none;
}
/* ========================================================= */
/*  MOBILE RESPONSIVE FIX FOR THUMBNAIL SLIDER             */
/* ========================================================= */




@media (max-width: 767px) {

    /* This is the container that holds the slider */
    .thumbnail-slider-container {
        /* On mobile, remove the horizontal padding meant for desktop arrows */
        padding: 0;
        width:350px !important; /* Ensure it takes full width */
        margin-left:-10px;
    }

    /* 
     * This is the slider itself. 
     * The key fix is removing the horizontal margin that squishes it on mobile.
    */
    .thumbnail-slider {
        margin: 0; /* REMOVE the horizontal margin */
    }

    /* Style for the arrows on mobile to be more prominent */
    .thumbnail-slider .slick-prev,
    .thumbnail-slider .slick-next {
        width: 20px;
        height: 20px;
        background-color: rgba(255, 255, 255, 0.9); /* Slightly more opaque background */
    }

    /* Position arrows slightly inside the image area */
    .thumbnail-slider .slick-prev {
        left: 5px; /* Pull inside from the left edge */
    }
    .thumbnail-slider .slick-next {
        right: 5px; /* Pull inside from the right edge */
    }

    /* Style the arrow icons */
    .thumbnail-slider .slick-prev:before, 
    .thumbnail-slider .slick-next:before {
        color: #333; /* Darker icon for better visibility on the image */
        font-size: 14px;
    }
}
</style>
<body>

       
<div id="cartMessageContainer" class="mt-3 overlay-message" style="display: none;">
    <div id="cartMessage" class="alert" role="alert">
       
    </div>
</div>

<div class="container mt-4"> 
    <div class="row">
        <div class="col-md-6">
            <?php
            // --- Robust Main Image Display ---
            $default_image = 'images1/default.jpg'; // CHANGE this to your actual placeholder image
            $main_image_src = $default_image;
            if (!empty($images)) {
                $first_color_with_images = array_key_first($images);
                if (!empty($images[$first_color_with_images][0])) {
                    $main_image_src = $images[$first_color_with_images][0];
                }
            }
            ?>
            <img id="mainImage" src="<?php echo htmlspecialchars($main_image_src); ?>" alt="Main Image" class="img-fluid main-image mb-3">
            
            <!-- Thumbnail Slider HTML -->
            <div class="thumbnail-slider-container">
                <div class="thumbnail-slider">
                    <?php 
                    $total_images = 0;
                    if (!empty($images)) {
                        foreach ($images as $color => $paths) {
                            $total_images += count($paths);
                            foreach ($paths as $path) {
                                echo '<div><img src="' . htmlspecialchars($path) . '" alt="Thumbnail" class="thumbnail-img" data-color="' . htmlspecialchars($color) . '"></div>';
                            }
                        }
                    }
                    ?>
                </div>
            </div>
            <script> const totalImages = <?php echo $total_images; ?>; </script>
        </div>

        <div class="col-md-6 products">
            <h1><?php echo htmlspecialchars($product['product_name']); ?></h1>

            <!-- Star Rating Display -->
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
                <span>(<?php echo $rating_count; ?>)</span> <!-- Display the count of reviews -->
            </div>

           
            <h4>Price: ₹<?php echo number_format($product['base_price'], 2); ?></h4>
            
            <div id="stockStatus" class="mb-3"></div>
            
           

          <?php
// We check for variants first to avoid errors if the array is empty
$available_colors = !empty($variants) ? array_unique(array_column($variants, 'color')) : [];

// Only show this entire block if there are colors to choose from
if (!empty($available_colors)):
?>
    <!-- Color Options -->
    <div class="form-group mb-3">
        <label class="form-label">Available Colors:</label>

        <!-- Splide.js Slider HTML Structure -->
        <section id="color-swatch-slider" class="splide mt-2" aria-label="Product color options">
            <div class="splide__track">
                <ul class="splide__list">

                    <?php
                    foreach ($available_colors as $color):
                        $hexcode = array_column($variants, 'hexcode', 'color')[$color] ?? '#FFFFFF';
                    ?>
                        <!-- Each color is a 'slide' -->
                        <li class="splide__slide">
                            <!-- The clickable color circle -->
                            <div class="color-circle"
                                 data-color="<?php echo htmlspecialchars($color); ?>"
                                 style="width: 35px; height: 35px; border-radius: 50%; background-color: <?php echo htmlspecialchars($hexcode); ?>; border: 1px solid #dee2e6; cursor: pointer; margin: 0 auto;"
                                 title="<?php echo htmlspecialchars($color); ?>">
                                 
                                 <?php /* The original span is no longer needed for display but can be kept for data purposes if you wish */ ?>
                                 <span class="color-name" style="display: none;"><?php echo htmlspecialchars($color); ?></span>
                            </div>
                        </li>
                    <?php endforeach; ?>

                </ul>
            </div>
        </section>

        <!-- This is where the selected color name will be displayed -->
        <div id="selectedColorDisplay" class="mt-3">
            <!-- Initially empty, will be filled by JavaScript -->
        </div>

    </div>
<?php endif; ?>

            <!-- Size Options -->
          <div class="form-group">
    <label>Available Sizes:</label>
    <div id="sizeContainer">
        <?php
        // 1. Get the unique sizes that are actually present in your product variants.
        $present_sizes = array_unique(array_column($variants, 'size'));

        // 2. Define the complete, desired order of all possible sizes.
        $master_size_order = ['S', 'M', 'L', 'XL', '2XL', '3XL'];

        // 3. Filter the master list to only include sizes that are actually present.
        //    array_intersect preserves the order of the first array ($master_size_order),
        //    thus sorting the result automatically.
        $available_sizes = array_intersect($master_size_order, $present_sizes);

        // 4. Loop through the sorted and filtered sizes to display them.
        foreach ($available_sizes as $size):
        ?>
            <div class="size-box" data-size="<?php echo htmlspecialchars($size); ?>"><?php echo htmlspecialchars($size); ?></div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Quantity Selector -->
<div class="form-group mb-4">
    <p class="mb-2">Quantity</p>
    
    <!-- 
      This new wrapper div creates a self-contained flex component.
      'd-inline-flex' makes it only as wide as its content, preventing unwanted spreading.
    -->
    <div class="d-inline-flex align-items-center">
        
        <!-- The buttons have been slightly restyled for a better look -->
        <button type="button" class="btn  py-1 px-2" id="decreaseQuantity">
            <i class="fas fa-minus"></i>
        </button>
        
        <!-- 
          The responsive spacing is now on a container that WILL be respected.
          - mx-2: Small space on mobile.
          - mx-md-3: Larger space on desktop.
        -->
        <span id="quantityDisplay" class="mx-2 mx-md-3 fw-bold fs-5">1</span> 
        
        <button type="button" class="btn  py-1 px-2" id="increaseQuantity">
            <i class="fas fa-plus"></i>
        </button>
    </div>
</div>
            <?php
            // --- PRE-CHECK FOR WISHLIST STATUS ---
            // This logic determines if the heart icon should be filled or not on page load.
            $is_in_wishlist = false; // Default state
            if ($user_id) { // Only check if a user is logged in
                $wishlist_check_stmt = $pdo->prepare("SELECT 1 FROM wishlist WHERE user_id = ? AND product_id = ? LIMIT 1");
                $wishlist_check_stmt->execute([$user_id, $product_id]);
                if ($wishlist_check_stmt->fetch()) {
                    $is_in_wishlist = true;
                }
            }
            $wishlist_btn_class = $is_in_wishlist ? 'wishlist-icon-btn active' : 'wishlist-icon-btn';
            ?>
             <div class="mb-3 del">
                <h6>Usually Delivered within 3 days </h6>
                <h6>Guaranteed Delivery within: <?php echo $expectedDeliveryDate; ?></h6>
            </div>
            <!-- Action Buttons Container with Integrated Wishlist Button -->
            <div class="product-actions-container">
                <button class="btn btn-primary butn" id="addToCart">Add to Cart</button>
                <button class="btn btn-success butn" id="buyNow">Buy Now</button>
                
                <!-- THE NEW WISHLIST BUTTON -->
                <button class="<?php echo $wishlist_btn_class; ?>" id="product-page-wishlist-btn" data-product-id="<?php echo $product_id; ?>" title="Add to Wishlist">
                    <i class="far fa-heart"></i>
                </button>
            </div>
           <!-- Product Description Section -->
    <div class="product-description mt-4 pt-3 border-top">
        <h5 class="fw-bold">Description</h5>
        <p><?php echo htmlspecialchars($product['description']); ?></p>
    </div>
            
        </div>
    </div>
</div>

<div class="productssection" id="productsSection">
    <main>
       <h1 class="section-title1">YOU MAY ALSO LIKE</h1>
        <?php
        include('connection.php');

        // --- STEP 1: Define the query to get a general selection of products ---
        // We will show the most recent products, which is a great default.
        // We also check if we are on a product page to exclude the current product.
        
        $products_to_show_query = "
            SELECT product_id, product_name, base_price 
            FROM products 
            WHERE is_active = 1";

        $params = [];

        // If on a product page (e.g., productdet.php?product_id=123), exclude that product
        if (isset($_GET['product_id']) && is_numeric($_GET['product_id'])) {
            $products_to_show_query .= " AND product_id != :current_product_id";
            $params[':current_product_id'] = $_GET['product_id'];
        }

        $products_to_show_query .= " ORDER BY product_id DESC LIMIT 10"; // Order by newest, limit to 10 for the slider

        $stmt = $pdo->prepare($products_to_show_query);
        $stmt->execute($params);

        // --- STEP 2: Display the slider ONLY if we found products ---
        if ($stmt && $stmt->rowCount() > 0) {
            
            // The slider structure is created only ONCE
            echo "<div class='category-section'>";
            echo "<button class='arrow left'><i class='fas fa-chevron-left fa-xl'></i></button>"; 
            echo "<ul class='product-list'>";

            // Loop through the fetched products
            while ($product_row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                
                // --- EFFICIENTLY get the first image for the product ---
                $first_image_query = $pdo->prepare("
                    SELECT pi.image_path
                    FROM productimages pi
                    JOIN productvariants pv ON pi.variant_id = pv.variant_id
                    WHERE pv.product_id = ?
                    ORDER BY pi.image_id ASC
                    LIMIT 1
                ");
                $first_image_query->execute([$product_row['product_id']]);
                $image_row = $first_image_query->fetch(PDO::FETCH_ASSOC);

                // Use a placeholder if no image is found
                $image_path = $image_row['image_path'] ?? 'images1/default.jpg'; // CHANGE to your placeholder

                // Build the product list item
                echo "<li>";
                    // Link to the product detail page
                    echo "<a href='productdet.php?product_id={$product_row['product_id']}' class='icon-link'>";
                        echo "<img src='" . htmlspecialchars($image_path) . "' alt='" . htmlspecialchars($product_row['product_name']) . "' class='product-image'>";
                    echo "</a>";
                    // Product Name (also a link)
                    echo "<h1 class='product-name'><a href='productdet.php?product_id={$product_row['product_id']}'>" . htmlspecialchars($product_row['product_name']) . "</a></h1>";
                    // Product Price
                    echo "<div class='flex-row'>";
                        echo "<p class='price'>₹ <span>" . number_format($product_row['base_price'], 2) . "</span></p>";
                    echo "</div>";
                echo "</li>";
            }

            echo "</ul>";
            echo "<button class='arrow right'><i class='fas fa-chevron-right fa-xl'></i></button>"; 
            echo "</div>"; // End category-section
        }
        // If no products are found (e.g., you only have 1 product in your whole store), nothing will be displayed.
        ?>
    </main>
</div>
<div class="product-reviews-section">
    <h2 class="reviews-title">Customer Reviews</h2>
    <div class="reviews-container">
        <!-- Reviews List on the left -->
        <div class="reviews-list">
            <?php
            // Fetch product reviews from the database
            $product_id = $_GET['product_id']; // Get the product ID from the URL or any other method

            $review_query = "SELECT * FROM reviews WHERE product_id = :product_id ORDER BY created_at DESC";
            $stmt = $pdo->prepare($review_query);
            $stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                while ($review = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $rating = $review['rating'];
                    $reviewer_name = $review['reviewer_name'];
                    $review_text = $review['review_text'];
                    $created_at = $review['created_at'];

                    echo "<div class='review-item'>";
             
                    echo "<div class='review-rating'>";
                    for ($i = 1; $i <= 5; $i++) {
                        echo "<span class='star " . ($i <= $rating ? 'filled' : '') . "'>★</span>";
                    }
                    echo "</div>";
               
                    echo "<p class='reviewer-name'>$reviewer_name <span class='review-date'>" . date('M d, Y', strtotime($created_at)) . "</span></p>";
           
                    echo "<p class='review-text'>$review_text</p>";
                    echo "</div>";
                }
            } else {
                echo "<p>No reviews yet. Be the first to review this product!</p>";
            }
            ?>
        </div>

  
        <div class="review-form">
    <h3>Write a Review</h3>
    <form id="reviewForm">
        <label for="reviewer-name">Your Name:</label>
        <input type="text" id="reviewer-name" name="reviewer_name" required >
        <input type="hidden" id="product-id" name="product_id" value="<?php echo $product_id; ?>">

        <label for="rating">Rating:</label>
        <div class="review-rating">
            <span class="star empty" data-rating="1">★</span>
            <span class="star empty" data-rating="2">★</span>
            <span class="star empty" data-rating="3">★</span>
            <span class="star empty" data-rating="4">★</span>
            <span class="star empty" data-rating="5">★</span>
        </div>

        <label for="review-text">Review:</label>
        <textarea id="review-text" name="review_text" rows="4" required></textarea>

        <button type="button" id="submitReview">Submit Review</button> <!-- Change the type to button -->
    </form>

    <div id="reviewMessage" style="display: none;"></div> <!-- To display success/error messages -->
</div>


    </div>
</div>
<!-- Splide.js Slider JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/@splidejs/splide@4.1.4/dist/js/splide.min.js"></script>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://kit.fontawesome.com/5dadae7ae0.js" crossorigin="anonymous"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.min.js"></script>

<script>
   

   $(document).ready(function () {
    // --- 1. INITIALIZE VARIABLES & CONSTANTS ---
    const images = <?= json_encode($images) ?>;
    const variants = <?= json_encode($variants) ?>;
    const mainImage = $('#mainImage');
    const stockStatus = $('#stockStatus');
    const productId = <?= json_encode($product_id) ?>;
    let selectedColor = null;
    let selectedSize = null;
    let quantity = 1;

    // --- 2. DEFINE HELPER FUNCTIONS ---
    function updateStockStatus() {
        if (!selectedColor || !selectedSize) return;

        $.ajax({
            url: 'getStockStatus.php',
            method: 'GET',
            data: { product_id: productId, color: selectedColor, size: selectedSize },
            success: function (response) {
                const data = JSON.parse(response);
                const stockCount = data.stock_count || 0;
                stockStatus.text(
                    stockCount > 0 ? `In Stock (${stockCount} available)` : "Out of Stock"
                ).css("color", stockCount > 0 ? "green" : "red");
            },
            error: function () {
                stockStatus.text("Error checking stock").css("color", "red");
            }
        });
    }

    function updateQuantityDisplay() {
        $('#quantityDisplay').text(quantity);
    }
    
    function displayCartMessage(message, type) {
        const cartMessageContainer = $('#cartMessageContainer');
        const cartMessage = $('#cartMessage');

        cartMessage.text(message).removeClass('success error').addClass(type);
        cartMessageContainer.fadeIn();

        setTimeout(() => cartMessageContainer.fadeOut(), 2000);
    }


    const colorSlider = $('#color-swatch-slider'); 
    const selectedColorDisplay = $('#selectedColorDisplay');

    colorSlider.on('click', '.color-circle', function () {
        const clickedCircle = $(this);
        
        // Update the global variable so the rest of the script works
        selectedColor = clickedCircle.data('color'); 

        // Highlight the active circle
        colorSlider.find('.color-circle').removeClass('active');
        clickedCircle.addClass('active');
        
        // Display the selected color name text
        selectedColorDisplay.html(`<strong>Color:</strong> ${selectedColor}`);

        // Update main image from your original logic
        if (images[selectedColor]?.length) {
            mainImage.attr('src', images[selectedColor][0]);
        }
        
        // Update stock status if a size is already selected
        if (selectedSize) {
            updateStockStatus();
        }
    });

    // --- SIZE SELECTION (Unchanged) ---
    $('#sizeContainer .size-box').on('click', function () {
        $('#sizeContainer .size-box').removeClass('active');
        $(this).addClass('active');
        selectedSize = $(this).data('size');
        if (selectedColor) updateStockStatus();
    });

    // --- THUMBNAIL IMAGE CLICK (Unchanged) ---
    $('.thumbnail-img').on('click', function () {
        mainImage.attr('src', $(this).attr('src'));
    });

    // --- QUANTITY BUTTONS (Unchanged) ---
    $('#increaseQuantity').on('click', function () {
        quantity++;
        updateQuantityDisplay();
    });

    $('#decreaseQuantity').on('click', function () {
        if (quantity > 1) {
            quantity--;
            updateQuantityDisplay();
        }
    });

    // --- ADD TO CART BUTTON (Unchanged) ---
    $('#addToCart').on('click', function () {
        if (!selectedColor || !selectedSize || quantity <= 0) {
            displayCartMessage("Please select a color, size, and quantity.", "error");
            return;
        }

        $.ajax({
            url: 'addToCart.php',
            method: 'POST',
            data: { product_id: productId, color: selectedColor, size: selectedSize, quantity },
            success: function (response) {
                const data = response;
                displayCartMessage(
                    data.success ? data.message || "Product added to cart successfully ✔" : data.message || "Failed to add to cart 😔",
                    data.success ? "success" : "error"
                );
            },
            error: function () {
                displayCartMessage("Failed to add to cart 😔 Please try again.", "error");
            }
        });
    });
    
    // --- BUY NOW BUTTON (Unchanged) ---
    $("#buyNow").click(function () {
        let isLoggedIn = false;
        $.ajax({
            url: 'checkLoginStatus.php',
            method: 'GET',
            async: false,
            success: function (response) {
                isLoggedIn = response.isLoggedIn;
            }
        });

        if (!isLoggedIn) {
            displayCartMessage("Please log in to proceed to checkout.", "error");
            setTimeout(() => { window.location.href = "login.php"; }, 2000);
            return;
        }
        
        if (!selectedColor || !selectedSize) {
            displayCartMessage("Please select a color and size.", "error");
            return;
        }

        $.ajax({
            url: 'getStockStatus.php',
            method: 'GET',
            data: { product_id: productId, color: selectedColor, size: selectedSize },
            success: function (response) {
                const data = JSON.parse(response);
                const stockCount = data.stock_count || 0;

                if (stockCount <= 0) {
                    displayCartMessage("Product is out of stock.", "error");
                    return;
                }

                if (quantity > stockCount) {
                    displayCartMessage("Quantity exceeds available stock.", "error");
                    return;
                }

                const productDetails = {
                    product_id: productId,
                    color: selectedColor,
                    size: selectedSize,
                    quantity: quantity
                };

                const form = $("<form>", { method: "POST", action: "checkout.php" });
                for (const [key, value] of Object.entries(productDetails)) {
                    form.append($("<input>", { type: "hidden", name: key, value: value }));
                }
                $("body").append(form);
                form.submit();
            },
            error: function () {
                displayCartMessage("Failed to check stock availability. Please try again.", "error");
            }
        });
    });


    // --- 4. INITIALIZE PAGE STATE ---
    
    // CORRECTED: Trigger click on the FIRST color circle inside the new slider
    $('#color-swatch-slider .color-circle').first().trigger('click');
    
    // Trigger click on the first size box (Unchanged)
    $('#sizeContainer .size-box').first().trigger('click');

    // Initialize quantity display (Unchanged)
    updateQuantityDisplay();


    setInterval(updateStockStatus, 1000);
});

    document.addEventListener('DOMContentLoaded', function () {
        function slide(container, direction) {
            const scrollAmount = 500;
            const duration = 400;
            const startTime = performance.now();
            const startScroll = container.scrollLeft;
            const targetScroll = startScroll + (direction === 'right' ? scrollAmount : -scrollAmount);

            function scroll(timestamp) {
                const progress = Math.min((timestamp - startTime) / duration, 1);
                container.scrollLeft = startScroll + (targetScroll - startScroll) * progress;
                if (progress < 1) requestAnimationFrame(scroll);
            }

            requestAnimationFrame(scroll);
        }

        document.querySelectorAll('.arrow.left').forEach(arrow => {
            arrow.addEventListener('click', function () {
                const container = this.closest('.category-section').querySelector('ul');
                slide(container, 'left');
            });
        });

        document.querySelectorAll('.arrow.right').forEach(arrow => {
            arrow.addEventListener('click', function () {
                const container = this.closest('.category-section').querySelector('ul');
                slide(container, 'right');
            });
        });
    });

    const stars = document.querySelectorAll('.review-rating .star');
    let selectedRating = 0;

    stars.forEach(star => {
    star.addEventListener('mouseover', () => updateStars(parseInt(star.getAttribute('data-rating'))));
    star.addEventListener('mouseout', () => updateStars(selectedRating));
    star.addEventListener('click', () => {
        selectedRating = parseInt(star.getAttribute('data-rating'));
        console.log('Selected rating: ' + selectedRating);  // Debugging log
        updateStars(selectedRating);
    });
});

    function updateStars(rating) {
        stars.forEach(star => {
            const starRating = parseInt(star.getAttribute('data-rating'));
            star.classList.toggle('filled', starRating <= rating);
            star.classList.toggle('empty', starRating > rating);
        });
    }


    document.getElementById('submitReview').addEventListener('click', function (event) {
    event.preventDefault(); // Prevent the default form submission behavior

    const productId = document.getElementById('product-id') ? document.getElementById('product-id').value : null;
    const reviewerName = document.getElementById('reviewer-name').value;
    const reviewText = document.getElementById('review-text').value;

    if (selectedRating === 0) {
        displayReviewMessage("Please select a rating.", "danger");
        return;
    }

    // Debugging: Log data to make sure everything is correct
    console.log('Product ID:', productId);
    console.log('Reviewer Name:', reviewerName);
    console.log('Review Text:', reviewText);
    console.log('Selected Rating:', selectedRating);

    $.ajax({
        url: 'submit_review.php',
        method: 'POST',
        data: {
            product_id: productId,
            reviewer_name: reviewerName,
            rating: selectedRating,
            review_text: reviewText
        },
        success: function (response) {
            console.log("Response from server:", response); // This will now be an object

            if (response.success) {
                displayReviewMessage(response.message || "Review submitted successfully!", "success");
                document.getElementById('reviewForm').reset();
                updateStars(0); // Reset stars
            } else {
                displayReviewMessage(response.message || "Failed to submit the review. Please try again.1", "danger");
            }
        }


    });
});

// Function to display review message
function displayReviewMessage(message, type) {
    const reviewMessageContainer = document.getElementById('reviewMessage');
    reviewMessageContainer.innerHTML = `<div class="alert alert-${type}" role="alert">${message}</div>`;
    reviewMessageContainer.style.display = 'block';

    // Automatically hide the message after 3 seconds
    setTimeout(() => {
        reviewMessageContainer.style.display = 'none';
    }, 3000);
}

</script>


<script>
$(document).ready(function() {
    
    // Check if the `totalImages` variable exists from the inline PHP script.
    if (typeof totalImages !== 'undefined') {
        
        const slider = $('.thumbnail-slider');
        const mainImage = $('#mainImage');

        if (totalImages > 4) {
            // --- CASE 1: SLIDER IS NEEDED ---
            
            // Add padding to the container to make space for the arrows.
            $('.thumbnail-slider-container').css('padding', '0 35px');
            
            // Initialize the Slick Carousel.
            slider.slick({
                slidesToShow: 4.5,
                slidesToScroll: 2,
                arrows: true,
                dots: false,
                infinite: false,
                responsive: [
                    { breakpoint: 768, settings: { slidesToShow: 3.5, slidesToScroll: 2 } },
                    { breakpoint: 576, settings: { slidesToShow: 3.2, slidesToScroll: 1 } }
                ]
            });

            // Add a click event handler for thumbnails WITHIN the slider.
            slider.on('click', '.slick-slide', function() {
                const newImageSrc = $(this).find('img').attr('src');
                
                // Use a fade effect for a smooth main image transition.
                mainImage.fadeOut(150, function() {
                    // THE FIX: Use the correct variable name 'newImageSrc'.
                    $(this).attr('src', newImageSrc).fadeIn(200);
                });
            });

        } else {
            // --- CASE 2: NO SLIDER IS NEEDED (4 or fewer images) ---
            
            // For the non-slider view, ensure there are no unnecessary styles.
            $('.thumbnail-slider').css('margin', '0');
            $('.thumbnail-container-wrapper .slick-arrow').hide();

            // Add a simpler click handler for the static thumbnails.
            slider.on('click', '.thumbnail-img', function() {
                const newImageSrc = $(this).attr('src');
                mainImage.fadeOut(150, function() {
                    $(this).attr('src', newImageSrc).fadeIn(200);
                });
                
                // Manually handle the "active" state since slick-current doesn't exist.
                $('.thumbnail-slider .thumbnail-img').removeClass('active-thumbnail');
                $(this).addClass('active-thumbnail');
            });

            // Set the very first thumbnail as active on page load.
            slider.find('.thumbnail-img').first().addClass('active-thumbnail');
        }
    }
});
</script>

<script>
$(document).ready(function() {
    
    // Attach a click event handler to the new wishlist button
    $('#product-page-wishlist-btn').on('click', function(e) {
        e.preventDefault(); 

        const button = $(this);
        const productId = button.data('product-id');
        
        // Prevent multiple clicks while the request is processing
        if (button.hasClass('processing')) {
            return;
        }
        button.addClass('processing');

        // Show a temporary loading state inside the button
        const originalIcon = button.html();
        button.html('<span class="spinner-border spinner-border-sm"></span>');

        $.ajax({
            url: 'add_to_wishlist.php', // Using your existing backend script
            method: 'POST',
            data: {
                product_id: productId
            },
            dataType: 'json',
            success: function(response) {
                if (response.isLoggedIn === false) {
                    alert('Please log in to add items to your wishlist.');
                    window.location.href = 'login.php';
                } else if (response.success) {
                    // Toggle the 'active' class on the button based on the action
                    button.toggleClass('active', response.action === 'added');
                } else {
                    alert(response.message || 'An unknown error occurred.');
                }
            },
            error: function() {
                alert('Could not connect to the server. Please try again.');
            },
            complete: function() {
                // Restore the original icon and remove the processing state
                button.html(originalIcon);
                button.removeClass('processing');
            }
        });
    });
});
</script>

<!-- Place this at the bottom of your page, after jQuery and Splide.js -->
<script>
$(document).ready(function () {
    const sliderElement = $('#color-swatch-slider');

    // Only run this code if the slider actually exists on the page
    if (sliderElement.length) {
        
        // 1. INITIALIZE THE SLIDER
        // Note: Splide needs the raw DOM element, so we use sliderElement[0]
        new Splide(sliderElement[0], {
            perPage: 8,
            gap: '1rem',
            pagination: false,
            arrows: true,
            breakpoints: {
                1200: { perPage: 7 },
                992:  { perPage: 6 },
                768:  { perPage: 5, gap: '0.75rem' },
                576:  { perPage: 4, gap: '0.5rem' },
            }
        }).mount();

        // 2. CACHE JQUERY ELEMENTS FOR PERFORMANCE
        const mainImage = $('#mainImage');
        const selectedColorDisplay = $('#selectedColorDisplay');
        const allColorCircles = sliderElement.find('.color-circle');

        // 3. HANDLE COLOR SELECTION (COMBINED LOGIC)
        // We use event delegation on the slider for best practice
        sliderElement.on('click', '.color-circle', function () {
            const clickedCircle = $(this);
            const selectedColor = clickedCircle.data('color');

            // ----- Feature 1: Highlight selected circle -----
            allColorCircles.removeClass('active');
            clickedCircle.addClass('active');

            // ----- Feature 2: Display selected color name -----
            selectedColorDisplay.html(`<strong>Color:</strong> ${selectedColor}`);

            // ----- Feature 3: Update main product image (Your original logic) -----
            // Ensure the global 'images' variable exists before trying to use it
            if (typeof images !== 'undefined' && images[selectedColor] && images[selectedColor].length > 0) {
                // Update the main image to the first image of the selected color
                mainImage.attr('src', images[selectedColor][0]);
            } else {
                // Optional: Fallback if no images are found for the selected color
                // mainImage.attr('src', 'path/to/default-image.jpg');
                console.warn(`No images found for color: ${selectedColor}`);
            }
        });
    }
});
</script>

<!-- Place this at the bottom of your page, after jQuery, Splide.js, and Slick.js -->
<script>
$(document).ready(function () {
    const sliderElement = $('#color-swatch-slider');

    // Only run this code if the color slider actually exists on the page
    if (sliderElement.length) {
        
        // 1. INITIALIZE THE COLOR SLIDER
        new Splide(sliderElement[0], {
            perPage: 8,
            gap: '1rem',
            pagination: false,
            arrows: true,
            breakpoints: {
                1200: { perPage: 7 },
                992:  { perPage: 6 },
                768:  { perPage: 5, gap: '0.75rem' },
                576:  { perPage: 4, gap: '0.5rem' },
            }
        }).mount();

        // 2. CACHE JQUERY ELEMENTS FOR PERFORMANCE
        const mainImage = $('#mainImage');
        const selectedColorDisplay = $('#selectedColorDisplay');
        const allColorCircles = sliderElement.find('.color-circle');
        const thumbnailSlider = $('.thumbnail-slider'); // Cache the thumbnail slider

        // 3. HANDLE COLOR SELECTION (COMBINED LOGIC)
        sliderElement.on('click', '.color-circle', function () {
            const clickedCircle = $(this);
            const selectedColor = clickedCircle.data('color');

            // ----- Feature 1: Highlight selected circle -----
            allColorCircles.removeClass('active');
            clickedCircle.addClass('active');

            // ----- Feature 2: Display selected color name -----
            selectedColorDisplay.html(`<strong>Color:</strong> ${selectedColor}`);

            // ----- Feature 3: Update main product image -----
            if (typeof images !== 'undefined' && images[selectedColor] && images[selectedColor].length > 0) {
                mainImage.attr('src', images[selectedColor][0]);
            } else {
                console.warn(`No images found for color: ${selectedColor}`);
            }

            // =================================================================
            // --- NEW LOGIC: FOCUS THE THUMBNAIL IN THE SLICK SLIDER ---
            // =================================================================
            // First, check if the thumbnail slider is actually a Slick instance
            if (thumbnailSlider.hasClass('slick-initialized')) {
                
                // Find the first thumbnail image that has the matching data-color attribute.
                const targetThumbnail = thumbnailSlider.find(`.thumbnail-img[data-color="${selectedColor}"]`).first();
                
                // If we found a matching thumbnail...
                if (targetThumbnail.length > 0) {
                    // Get the index of the slide that contains our target thumbnail.
                    // The .closest() method finds the parent .slick-slide element.
                    const slideIndex = targetThumbnail.closest('.slick-slide').data('slick-index');
                    
                    // If the index is valid, tell the Slick slider to go to that slide.
                    if (slideIndex !== undefined) {
                        thumbnailSlider.slick('slickGoTo', slideIndex);
                    }
                }
            }
            // =================================================================
            // --- END OF NEW LOGIC ---
            // =================================================================
        });
    }
});
</script>
</body>
</html>
