<?php
include('connection.php');

// Retrieve search query from the AJAX request
$search_query = isset($_GET['query']) ? $_GET['query'] : '';
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
$sort_order = isset($_GET['sort']) ? $_GET['sort'] : 'asc';

// Build the SQL query based on the filters
$query = "SELECT * FROM products WHERE is_active = 0";

if ($search_query != '') {
    $query .= " AND PRODUCT_NAME LIKE '%$search_query%'";
}

if ($category_filter != '') {
    $query .= " AND category_id = $category_filter";
}

if ($sort_order == 'asc') {
    $query .= " ORDER BY PRICE ASC";
} elseif ($sort_order == 'desc') {
    $query .= " ORDER BY PRICE DESC";
}

$product_result = $pdo->query($query);

// Return the results as HTML
if ($product_result->rowCount() > 0) {
    while ($product_row = $product_result->fetch(PDO::FETCH_ASSOC)) {
        $images = !empty($product_row['IMAGE']) ? explode(',', $product_row['IMAGE']) : ['images/logo.png'];
        echo "<div class='col-lg-2 col-sm-6 d-flex flex-column align-items-center justify-content-center product-item my-3'>";
        echo "<div class='product' onclick='window.location.href=\"productdet.php?product_id={$product_row['ID']}\"'>";
        echo "<img src='{$images[0]}' alt='Product Image' class='img-fluid'>";
        echo "</div>";
        echo "<div class='title pt-4 pb-1'>{$product_row['PRODUCT_NAME']}</div>";
        echo "<div class='price'>₹&nbsp;<span>{$product_row['PRICE']}</span></div>";
        echo "</div>";
    }
} else {
    echo "<p>No products found matching your criteria.</p>";
}
?>
