<?php
// Your existing header include - this will handle its own redirection logic for nav links
include 'header.php';
include "connection.php";

// --- WRAP ENTIRE LOGIC IN TRY-CATCH FOR SECURITY ---
try {

    // --- 1. SETUP & CONFIGURATION ---
    $products_per_page = 12;
    $current_page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
    if ($current_page < 1) $current_page = 1;
    $offset = ($current_page - 1) * $products_per_page;

    // --- 2. SORTING LOGIC ---
    $sort_options = [
        'newest' => ['text' => 'Newest', 'order' => 'ORDER BY p.product_id DESC'],
        'rating' => ['text' => 'Top Rated', 'order' => 'ORDER BY avg_rating DESC'],
        'price_asc' => ['text' => 'Price: Low to High', 'order' => 'ORDER BY p.base_price ASC'],
        'price_desc' => ['text' => 'Price: High to Low', 'order' => 'ORDER BY p.base_price DESC'],
    ];
    $sort_key = $_GET['sort'] ?? 'newest';
    if (!array_key_exists($sort_key, $sort_options)) $sort_key = 'newest';
    $orderBy = $sort_options[$sort_key]['order'];
    $current_sort_text = $sort_options[$sort_key]['text'];

    // --- 3. FILTERING LOGIC ---
    $conditions = []; $queryParams = [];
    // SECURITY FIX: Using LEFT JOINs and GROUP BY is generally safer and more scalable.
    $baseQueryFrom = " FROM products p 
                       LEFT JOIN categories c ON p.category_id = c.category_id 
                       LEFT JOIN (SELECT DISTINCT product_id, size FROM productvariants) pv ON p.product_id = pv.product_id
                       LEFT JOIN (SELECT product_id, AVG(rating) as avg_rating FROM reviews GROUP BY product_id) r_avg ON p.product_id = r_avg.product_id ";
    $baseQueryWhere = " WHERE p.is_active = 1 ";

    if (!empty($_GET['search_query'])) {
        $search_term = '%' . $_GET['search_query'] . '%';
        $conditions[] = "(p.product_name LIKE ? OR p.description LIKE ? OR c.category_name LIKE ?)";
        $queryParams = array_merge($queryParams, [$search_term, $search_term, $search_term]);
    }
    if (!empty($_GET["category"])) { $placeholders = implode(',', array_fill(0, count($_GET["category"]), '?')); $conditions[] = "p.category_id IN ($placeholders)"; $queryParams = array_merge($queryParams, $_GET["category"]); }
    if (!empty($_GET["size"])) { $placeholders = implode(',', array_fill(0, count($_GET["size"]), '?')); $conditions[] = "pv.size IN ($placeholders)"; $queryParams = array_merge($queryParams, $_GET["size"]); }
    if (isset($_GET["minPrice"]) && $_GET["minPrice"] !== '') { $conditions[] = "p.base_price >= ?"; $queryParams[] = (int)$_GET["minPrice"]; }
    if (isset($_GET["maxPrice"]) && $_GET["maxPrice"] !== '' && (int)$_GET["maxPrice"] > 0) { $conditions[] = "p.base_price <= ?"; $queryParams[] = (int)$_GET["maxPrice"]; }
    if (!empty($conditions)) { $baseQueryWhere .= " AND " . implode(" AND ", $conditions); }

    // --- 4. COUNT & MAIN QUERIES ---
    $countQuery = "SELECT COUNT(DISTINCT p.product_id) {$baseQueryFrom} {$baseQueryWhere}";
    $countStmt = $pdo->prepare($countQuery); $countStmt->execute($queryParams);
    $total_products = $countStmt->fetchColumn(); $total_pages = ceil($total_products / $products_per_page);

    $query = "SELECT p.product_id, p.product_name, p.base_price, c.category_name, 
                     (SELECT image_path FROM productimages pi JOIN productvariants pv_img ON pi.variant_id = pv_img.variant_id WHERE pv_img.product_id = p.product_id ORDER BY pi.image_id ASC LIMIT 1) AS image_path, 
                     COALESCE(r_avg.avg_rating, 0) AS avg_rating 
              {$baseQueryFrom} {$baseQueryWhere} 
              GROUP BY p.product_id, c.category_name {$orderBy} 
              LIMIT ? OFFSET ?";
    $mainQueryParams = array_merge($queryParams, [$products_per_page, $offset]);
    $stmt = $pdo->prepare($query);
    foreach ($mainQueryParams as $key => $value) { $stmt->bindValue($key + 1, $key >= count($queryParams) ? (int)$value : $value, $key >= count($queryParams) ? PDO::PARAM_INT : PDO::PARAM_STR); }
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC); $current_page_product_count = count($products);

    // --- 5. WISHLIST DATA FOR LOGGED-IN USERS ---
    $user_wishlist_ids = [];
    if (isset($_SESSION['user_id'])) {
        $wishlist_stmt = $pdo->prepare("SELECT product_id FROM wishlist WHERE user_id = ?");
        $wishlist_stmt->execute([$_SESSION['user_id']]);
        $user_wishlist_ids = $wishlist_stmt->fetchAll(PDO::FETCH_COLUMN);
    }
} catch (PDOException $e) {
    // SECURITY FIX: CATCH DATABASE ERRORS
    // Log the real error for developers, but don't show it to the user.
    error_log("AllProducts Page Error: " . $e->getMessage());
    // Set variables to a safe state to prevent further errors on the page.
    $products = [];
    $total_products = 0;
    $current_page_product_count = 0;
    // Display a user-friendly error message within the page structure later.
    $database_error = "We're having trouble loading our products right now. Please try again later.";
}

// --- 6. HELPER FUNCTIONS ---
function render_filters_form($pdo, $accordionId) {
    $current_url = strtok($_SERVER["REQUEST_URI"], '?');
    ?>
    <form method="GET" action="<?= htmlspecialchars($current_url) ?>" id="filterForm-<?= $accordionId ?>">
        <?php if (isset($_GET['search_query'])): ?><input type="hidden" name="search_query" value="<?= htmlspecialchars($_GET['search_query']) ?>"><?php endif; ?>
        <?php if (isset($_GET['sort'])): ?><input type="hidden" name="sort" value="<?= htmlspecialchars($_GET['sort']) ?>"><?php endif; ?>
        <div class="accordion" id="<?= $accordionId ?>">
            <div class="accordion-item">
                <h2 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCat-<?= $accordionId ?>" aria-expanded="true">Categories</button></h2>
                <div id="collapseCat-<?= $accordionId ?>" class="accordion-collapse collapse show" data-bs-parent="#<?= $accordionId ?>">
                    <div class="accordion-body"><?php $cat_res = $pdo->query("SELECT * FROM categories ORDER BY category_name"); while ($r = $cat_res->fetch(PDO::FETCH_ASSOC)) { $c = isset($_GET["category"]) && in_array($r["category_id"], $_GET["category"]) ? "checked" : ""; echo "<div class='form-check'><input class='form-check-input' type='checkbox' name='category[]' value='{$r["category_id"]}' id='cat-{$r["category_id"]}-{$accordionId}' $c><label class='form-check-label' for='cat-{$r["category_id"]}-{$accordionId}'>" . htmlspecialchars($r["category_name"]) . "</label></div>"; } ?></div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSize-<?= $accordionId ?>">Sizes</button></h2>
                <div id="collapseSize-<?= $accordionId ?>" class="accordion-collapse collapse" data-bs-parent="#<?= $accordionId ?>">
                    <div class="accordion-body"><?php $s = ["XS","S","M","L","XL","XXL","3XL"]; foreach ($s as $sz) { $c = isset($_GET["size"]) && in_array($sz, $_GET["size"]) ? "checked" : ""; echo "<div class='form-check'><input class='form-check-input' type='checkbox' name='size[]' value='$sz' id='size-{$sz}-{$accordionId}' $c><label class='form-check-label' for='size-{$sz}-{$accordionId}'>" . htmlspecialchars($sz) . "</label></div>"; } ?></div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePrice-<?= $accordionId ?>">Price</button></h2>
                <div id="collapsePrice-<?= $accordionId ?>" class="accordion-collapse collapse" data-bs-parent="#<?= $accordionId ?>">
                    <div class="accordion-body"><label for="minPrice-<?= $accordionId ?>" class="price-slider-label">Min Price: <span id="minPriceLabel-<?= $accordionId ?>">₹<?= htmlspecialchars($_GET["minPrice"] ?? 0) ?></span></label><input type="range" class="form-range" id="minPrice-<?= $accordionId ?>" name="minPrice" min="0" max="5000" value="<?= htmlspecialchars($_GET["minPrice"] ?? 0) ?>" oninput="document.getElementById('minPriceLabel-<?= $accordionId ?>').innerText = `₹${this.value}`"><label for="maxPrice-<?= $accordionId ?>" class="price-slider-label mt-2">Max Price: <span id="maxPriceLabel-<?= $accordionId ?>">₹<?= htmlspecialchars($_GET["maxPrice"] ?? 5000) ?></span></label><input type="range" class="form-range" id="maxPrice-<?= $accordionId ?>" name="maxPrice" min="0" max="5000" value="<?= htmlspecialchars($_GET["maxPrice"] ?? 5000) ?>" oninput="document.getElementById('maxPriceLabel-<?= $accordionId ?>').innerText = `₹${this.value}`"></div>
                </div>
            </div>
        </div>
        <button type="submit" class="btn btn-apply-filters w-100 mt-4">Apply Filters</button>
    </form>
    <?php
}
function render_pagination($current_page, $total_pages) {
    if ($total_pages <= 1) return; $base_query = $_GET; unset($base_query['page']); $base_url = '?' . http_build_query($base_query); $base_url .= empty($base_query) ? '' : '&'; echo '<nav aria-label="Page navigation" class="d-flex justify-content-center mt-5"><ul class="pagination">'; $prev_class = ($current_page <= 1) ? 'disabled' : ''; echo "<li class='page-item {$prev_class}'><a class='page-link' href='{$base_url}page=" . ($current_page - 1) . "'>Previous</a></li>"; $window = 1; for ($i = 1; $i <= $total_pages; $i++) { if ($i == 1 || $i == $total_pages || ($i >= $current_page - $window && $i <= $current_page + $window)) { $active_class = ($i == $current_page) ? 'active' : ''; echo "<li class='page-item {$active_class}'><a class='page-link' href='{$base_url}page={$i}'>{$i}</a></li>"; } elseif (($i == 2 && $current_page - $window > 2) || ($i == $total_pages - 1 && $current_page + $window < $total_pages - 1)) { echo '<li class="page-item disabled"><span class="page-link">...</span></li>'; } } $next_class = ($current_page >= $total_pages) ? 'disabled' : ''; echo "<li class='page-item {$next_class}'><a class='page-link' href='{$base_url}page=" . ($current_page + 1) . "'>Next</a></li>"; echo '</ul></nav>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Collection | Look Kool</title>
    <link rel="shortcut icon" href="images1/Logo.jpg" type="image/x-icon">
    <!-- Libraries -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Redesigned Stylesheet -->
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        :root { --primary-color: #470B49; --text-color: #212529; --text-light: #6c757d; --border-color: #e9ecef; --background-light: #f8f9fa; --body-font: 'Inter', sans-serif; }
        body { font-family: var(--body-font); background-color: var(--background-light); color: var(--text-color); font-size: 15px; }
        a { text-decoration: none; color: var(--primary-color); transition: color 0.2s ease; }
        a:hover { color: #2a072b; }

        .filters-sidebar { background-color: #fff; padding: 25px 20px; border-radius: 12px; border: 1px solid var(--border-color); position: sticky; top: 20px; }
        .filter-header { display: flex; justify-content: space-between; align-items: center; padding-bottom: 15px; margin-bottom: 15px; border-bottom: 1px solid var(--border-color); }
        .filter-header h4 { margin: 0; font-size: 1.25rem; font-weight: 600; }
        .filter-header .reset-link { font-size: 0.8rem; font-weight: 500; color: var(--text-light); text-decoration: none; }
        .filter-header .reset-link:hover { text-decoration: underline; }
        .accordion-item { border: none; border-bottom: 1px solid var(--border-color); }
        .accordion-item:last-child { border-bottom: none; }
        .accordion-button { font-size: 1rem; font-weight: 600; padding: 1rem 0; color: var(--text-color); }
        .accordion-button:not(.collapsed) { background-color: transparent; box-shadow: none; color: var(--primary-color); }
        .accordion-button:focus { box-shadow: none; border: none; }
        .accordion-button::after { font-family: 'Font Awesome 6 Free'; font-weight: 900; content: '\f078'; background-image: none; transform: scale(0.8); transition: transform 0.2s ease-in-out; }
        .accordion-button:not(.collapsed)::after { background-image: none; transform: scale(0.8) rotate(-180deg); }
        .accordion-body { padding: 5px 0 15px 0; } .form-check { margin-bottom: 10px; } .form-check-label { font-size: 0.9rem; color: var(--text-light); cursor: pointer; }
        .form-check-input { cursor: pointer; border-radius: 4px; border-color: #ccc; margin-top: 0.2em; }
        .form-check-input:checked { background-color: var(--primary-color); border-color: var(--primary-color); }
        .form-check-input:focus { box-shadow: 0 0 0 0.2rem rgba(71, 11, 73, 0.25); border-color: var(--primary-color); }
        .price-slider-label { display: block; font-size: 0.85rem; color: var(--text-light); margin-top: 5px; }
        .form-range::-webkit-slider-thumb { background: var(--primary-color); } .form-range::-moz-range-thumb { background: var(--primary-color); }
        .btn-apply-filters { background-color: var(--primary-color); border: 1px solid var(--primary-color); color: white; border-radius: 8px; padding: 12px; font-size: 1rem; font-weight: 600; transition: all 0.3s ease; }
        .btn-apply-filters:hover { background-color: #360838; color: white; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(71, 11, 73, 0.2); }

        .page-header .breadcrumb { font-size: 0.85rem; margin-bottom: 8px; }
        .page-header .breadcrumb-item a { color: var(--text-light); }
        .page-header .breadcrumb-item.active { color: var(--text-color); font-weight: 500; }
        .page-header .page-title { font-size: 2rem; font-weight: 700; margin: 0; }
        .page-header .product-count { font-size: 0.95rem; color: var(--text-light); margin-top: 4px; }
        .sort-dropdown-toggle { background-color: #fff; border: 1px solid #ced4da; color: var(--text-color); font-size: 0.95rem; min-width: 180px; text-align: left; display: flex; justify-content: space-between; align-items: center; border-radius: 8px; padding: 0.6rem 1rem; }
        .dropdown-menu { border-radius: 8px; box-shadow: 0 0.5rem 1rem rgba(0,0,0,.15); border: 1px solid var(--border-color); min-width: 180px; }
        .dropdown-item { font-size: 0.95rem; padding: .5rem 1rem; font-weight: 500; }
        .dropdown-item.active, .dropdown-item:active { background-color: var(--primary-color); color: #fff; }

        .product-card { background-color: #ffffff; border: 1px solid var(--border-color); border-radius: 12px; overflow: hidden; transition: all 0.3s ease-in-out; display: flex; flex-direction: column; height: 100%; }
        .product-card:hover { box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08); transform: translateY(-6px); border-color: #ddd; }
        .product-link { color: inherit; display: block; text-decoration: none; }
        .product-img-container { overflow: hidden; position: relative; background-color: #f0f0f0; aspect-ratio: 1 / 1.1; }
        .product-img { width: 100%; height: 100%; object-fit: cover; transition: opacity 0.4s ease; opacity: 0; }
        .product-img.loaded { opacity: 1; }
        .product-card-overlay { position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.1); backdrop-filter: blur(2px); display: flex; justify-content: center; align-items: center; opacity: 0; transition: all 0.3s ease; }
        .product-card:hover .product-card-overlay { opacity: 1; }
        .product-card:hover .product-img.loaded { transform: scale(1.05); }
        .product-details { padding: 1rem; border-top: 1px solid var(--border-color); flex-grow: 1; }
        .product-title { font-size: 0.95rem; font-weight: 600; margin-bottom: 0.75rem; line-height: 1.4; color: var(--text-color); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .product-price { color: var(--primary-color); font-weight: 700; font-size: 1.1rem; margin-bottom: 0; }
        .product-rating .star-rating { color: #ffc107; font-size: 0.8rem; }
        
        /* --- IMAGE PRELOADER STYLES (CORRECTED) --- */
        .shimmer-wrapper {
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            animation: shimmer 2s infinite linear;
            background: linear-gradient(to right, #eff1f3 4%, #e2e2e2 25%, #eff1f3 36%);
            background-size: 1000px 100%;
            opacity: 1;
            transition: opacity 0.5s ease;
            z-index: 1; /* Ensure it's above the initially hidden image */
        }
        .shimmer-wrapper.loaded {
            opacity: 0;
            pointer-events: none; /* Prevent interaction after it's hidden */
        }
        @keyframes shimmer {
            0% { background-position: -1000px 0; }
            100% { background-position: 1000px 0; }
        }

        .wishlist-btn { position: absolute; top: 12px; right: 12px; z-index: 2; background-color: rgba(255, 255, 255, 0.8); backdrop-filter: blur(5px); border: 1px solid #eee; color: #555; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1rem; transition: all 0.2s ease; cursor: pointer;}
        .wishlist-btn:hover { background-color: #fff; color: #000; transform: scale(1.1); }
        .wishlist-btn.active { background-color: var(--primary-color); color: #fff; border-color: var(--primary-color); }
        .wishlist-btn .fa-heart { transition: transform 0.2s ease; pointer-events: none; }
        .wishlist-btn.active .fa-heart { transform: scale(1.2); }
        
        .pagination .page-item .page-link { color: var(--text-color); border-radius: 8px !important; margin: 0 4px; border-color: var(--border-color); transition: all 0.2s ease; }
        .pagination .page-item .page-link:hover { background-color: #e9ecef; border-color: #dee2e6; }
        .pagination .page-item.active .page-link { background-color: var(--primary-color); border-color: var(--primary-color); color: #fff; box-shadow: 0 2px 5px rgba(71, 11, 73, 0.3); }

        .empty-state { background-color: #fff; padding: 4rem 2rem; border-radius: 12px; border: 1px solid var(--border-color); text-align: center;}
        .empty-icon { font-size: 4rem; color: #ced4da; }
        .btn-outline-dark { border-radius: 8px; }
        
        #flashMessageContainer { position: fixed; top: 20px; right: 20px; z-index: 9999; width: auto; max-width: 350px; }
        .flash-message { padding: 1rem 1.5rem; margin-bottom: 1rem; border-radius: 8px; font-weight: 500; display: flex; align-items: center; gap: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); transform: translateX(120%); opacity: 0; transition: transform 0.5s ease, opacity 0.5s ease; }
        .flash-message.show { transform: translateX(0); opacity: 1; }
        .flash-message.alert-success { background-color: #d1e7dd; color: #0f5132; border: 1px solid #badbcc; }
        .flash-message.alert-warning { background-color: #fff3cd; color: #664d03; border: 1px solid #ffecb5; }
    </style>
</head>
<body>

<!-- Mobile Filter Offcanvas -->
<div class="offcanvas offcanvas-start" tabindex="-1" id="filterOffcanvas" aria-labelledby="filterOffcanvasLabel">
    <div class="offcanvas-header border-bottom"><h5 class="offcanvas-title" id="filterOffcanvasLabel">Filter Products</h5><button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button></div>
    <div class="offcanvas-body"><?php render_filters_form($pdo, 'filterAccordionMobile'); ?></div>
</div>

<!-- Main Page Container -->
<div class="container-fluid px-lg-4 my-4">
    <div class="row gx-lg-4">
        <!-- Desktop Filter Sidebar -->
        <aside class="col-lg-3 d-none d-lg-block">
            <div class="filters-sidebar"><?php render_filters_form($pdo, 'filterAccordionDesktop'); ?></div>
        </aside>

        <!-- Product Grid Main Content -->
        <main class="col-lg-9">
            <header class="page-header bg-white p-3 p-md-4 rounded-3 border mb-4">
                <nav aria-label="breadcrumb"><ol class="breadcrumb bg-transparent p-0 m-0"><li class="breadcrumb-item"><a href="index.php">Home</a></li><li class="breadcrumb-item active" aria-current="page">Collection</li></ol></nav>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-2">
                    <div>
                        <h1 class="page-title"><?= !empty($_GET['search_query']) ? 'Search Results' : 'Our Collection' ?></h1>
                        <p class="product-count mb-0">
                            <?php if (!empty($_GET['search_query'])): ?>For: "<?= htmlspecialchars($_GET['search_query']) ?>"<br><?php endif; ?>
                            Showing <?= min($offset + 1, $total_products) ?>-<?= min($offset + $current_page_product_count, $total_products) ?> of <?= $total_products ?> Products
                        </p>
                    </div>
                    <div class="d-flex align-items-center flex-shrink-0">
                        <button class="btn btn-outline-secondary d-lg-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#filterOffcanvas"><i class="fa-solid fa-filter me-1"></i> Filters</button>
                        <div class="dropdown">
                            <button class="btn sort-dropdown-toggle" type="button" id="sortDropdown" data-bs-toggle="dropdown" aria-expanded="false"><i class="fa-solid fa-arrow-up-wide-short me-2 opacity-50"></i> <?= htmlspecialchars($current_sort_text) ?></button>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="sortDropdown">
                                <?php $base_params = $_GET; unset($base_params['sort']); foreach($sort_options as $key => $options): $url_params = array_merge($base_params, ['sort' => $key]); ?>
                                    <li><a class="dropdown-item <?= ($sort_key == $key ? 'active' : '') ?>" href="?<?= http_build_query($url_params) ?>"><?= htmlspecialchars($options['text']) ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </header>
            
            <?php if (isset($database_error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($database_error) ?></div>
            <?php else: ?>
                <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-3 g-lg-4">
                     <?php if ($current_page_product_count > 0): foreach ($products as $product): ?>
                        <div class='col'>
                            <div class='product-card'>
                                <div class='product-img-container'>
                                    <div class="shimmer-wrapper"></div>
                                    <a href='productdet.php?product_id=<?= $product["product_id"] ?>' class='product-link'>
                                        <img src='<?= htmlspecialchars($product["image_path"] ?? 'images1/default.jpg') ?>' alt='<?= htmlspecialchars($product["product_name"]) ?>' class='product-img' loading="lazy">
                                        <div class="product-card-overlay"><span class="btn btn-light btn-sm">View Details</span></div>
                                    </a>
                                    <!-- Wishlist Button with Redirection Logic -->
                                    <?php $is_in_wishlist = in_array($product["product_id"], $user_wishlist_ids); ?>
                                    <button class="wishlist-btn <?= $is_in_wishlist ? 'active' : '' ?>" data-product-id="<?= $product["product_id"] ?>" title="Add to Wishlist">
                                        <i class="fa-solid fa-heart"></i>
                                    </button>
                                </div>
                                <div class='product-details'>
                                    <a href='productdet.php?product_id=<?= $product["product_id"] ?>' class='product-link'>
                                        <h5 class='product-title'><?= htmlspecialchars($product["product_name"]) ?></h5>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <p class='product-price'>₹<?= htmlspecialchars(number_format($product["base_price"], 2)) ?></p>
                                            <div class='product-rating' title="<?= number_format($product['avg_rating'], 1) ?> stars">
                                                <span class='star-rating'>
                                                    <?php for ($i = 1; $i <= 5; $i++) { echo ($i <= round($product['avg_rating'])) ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star" style="opacity: 0.5;"></i>'; } ?>
                                                </span>
                                            </div>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; else: ?>
                        <div class="col-12">
                            <div class="empty-state">
                                <i class="fa-solid fa-box-open empty-icon"></i>
                                <h4 class="mt-3">No Products Found</h4>
                                <p class="text-muted">Your search or filter combination did not match any products.</p>
                                <a href="<?= htmlspecialchars(strtok($_SERVER["REQUEST_URI"], '?')) ?>" class="btn btn-outline-dark mt-2">Clear All Filters</a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            
                <?php render_pagination($current_page, $total_pages); ?>
            <?php endif; ?>
        </main>
    </div>
</div>

<!-- Flash Message Container for Wishlist -->
<div id="flashMessageContainer"></div>

<!-- JS Libraries -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- Redirection & UX JavaScript -->
<script>
$(document).ready(function() {
    
    // --- Image Preloader Logic (CORRECTED & ROBUST) ---
    $('.product-img').each(function() {
        const $image = $(this);
        // Correctly find the shimmer by traversing up to the container first
        const $shimmer = $image.closest('.product-img-container').find('.shimmer-wrapper');

        const loaded = () => {
            $shimmer.addClass('loaded');
            $image.addClass('loaded');
        };
        
        // Check if the image is already loaded by the browser (e.g., from cache)
        // The naturalHeight check ensures it's a valid, loaded image, not a broken one
        if (this.complete && this.naturalHeight !== 0) {
            loaded();
        } else {
            // If not loaded, add event listeners
            $image.on('load', loaded);
            // Add an error handler to hide the shimmer even if the image breaks
            $image.on('error', loaded); 
        }
    });

    // --- Wishlist Flash Message ---
    function showFlashMessage(message, type = 'success') {
        const container = $('#flashMessageContainer');
        let iconClass = 'fa-solid fa-check-circle';
        if (type === 'warning') iconClass = 'fa-solid fa-triangle-exclamation';
        if (type === 'danger') iconClass = 'fa-solid fa-times-circle';

        const alertDiv = $(`<div class="flash-message alert-${type}"><i class="${iconClass}"></i><span>${message}</span></div>`);
        container.append(alertDiv);
        setTimeout(() => alertDiv.addClass('show'), 10);
        setTimeout(() => {
            alertDiv.removeClass('show');
            alertDiv.on('transitionend', () => alertDiv.remove());
        }, 4000);
    }
    
    // --- REDIRECTION LOGIC FOR WISHLIST BUTTONS ---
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
                return_url: window.location.href 
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    button.toggleClass('active', response.action === 'added');
                } else {
                    if (response.redirect) {
                        showFlashMessage('Please log in to use your wishlist.', 'warning');
                        setTimeout(() => { window.location.href = response.redirect; }, 1500);
                    } else {
                        showFlashMessage(response.message || 'An unknown error occurred.', 'danger');
                    }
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
});
</script>

</body>
</html>