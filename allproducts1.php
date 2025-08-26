<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Commerce Product Page</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;700&family=Lora:wght@400;700&display=swap" rel="stylesheet">
    <style>
       /* General Styles */
body {
    font-family: 'Roboto', sans-serif;
    background-color: #f4f4f4;
    margin: 0;
    padding: 0;
}

/* Navbar */
.navbar-brand {
    font-family: 'Lora', serif;
    font-size: 1.5rem;
    font-weight: bold;
    color: #008080; /* Teal */
}
.nav-link {
    font-weight: 500;
    color: #333333; /* Dark Gray */
    transition: color 0.3s;
}

.nav-link:hover {
    color: #008080; /* Teal */
}
/* Filters Section */
.filter-title {
    font-weight: bold;
    font-size: 1.25rem;
    margin-bottom: 1rem;
    color: #004d4d; /* Darker Teal */
}

.form-check-label {
    font-size: 0.95rem;
    font-weight: 400;
    color: #333333; /* Dark Gray */
}

.input-group input {
    font-size: 0.95rem;
}

/* Product Cards */
.product-card {
    border: none;
    border-radius: 10px;
    overflow: hidden;
    background: #fff;
    transition: transform 0.3s, box-shadow 0.3s;
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
}

.card-img-top product-img {
    width: 100% !important;
    height: 200px !important; /* Adjust height as per your design */
    object-fit: cover; /* Ensures the image fills the space without distortion */
    border-radius: 10px 10px 0 0; /* Matches the card's border radius */
    background-color: #f8f8f8; /* Fallback background for transparency */
}

.card-title {
    font-size: 1rem;
    font-weight: bold;
    margin: 0.5rem 0;
    color: #004d4d; /* Darker Teal */
}

.card-text {
    font-size: 0.95rem;
    color: #666666; /* Light Gray */
}

.btn-sm {
    font-size: 0.875rem;
    padding: 0.5rem 1rem;
    background-color: purple; /* Teal */
    border: none;
    color: #fff;
    transition: background-color 0.3s;
}

.btn-sm:hover {
    background-color: #004d4d; /* Darker Teal */
}

/* Pagination */
.pagination {
    justify-content: center;
    margin-top: 1.5rem;
   
}

.page-item.active .page-link {
    background-color:purple;
    border-color: purple; /* Teal */
    color: #fff;
}

.page-link {
    color: #008080; /* Teal */
    transition: background-color 0.3s, color 0.3s;
}

.page-link:hover {
    background-color: purple; /* Darker Teal */
    color: #fff;
}

.btn-primary{
    background-color:purple;
}
#sideNav{
    width: 250px;
    height:100vh;
    position:fixed;
    right:0;
    top:0;
    background: #470B49;
    z-index:2;
}
nav ul li{
    list-style: none;
    margin: 50px 20px;
}
nav ul li a{
    text-decoration:none;
    color:white;
}
#menuBtn{
    width:50px; 
    height:50px;
    background:#4b0453;
    text-align:center;
    position:fixed;
    right:30px;
    top:20px;
    border-radius:3px;
    z-index:3;
    cursor:pointer;
}
#menuBtn img{
    width:20px;
    margin-top:15px;
}
.form-check-input {
            width: 20px;
            height: 20px;
            border: 2px solid #ccc;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s, border-color 0.3s;
        }

        /* Checkbox label styling */
        .form-check-label {
            margin-left: 10px;
            font-size: 1rem;
            cursor: pointer;
        }

        /* Change color when the checkbox is checked */
        .form-check-input:checked {
            background-color: purple; /* Blue color */
            border-color: purple; /* Darker blue border */
        }

        /* Add custom hover effect for interactivity */
        .form-check-input:hover {
            border-color: #007bff;
        }

/* Responsive Design */
@media (max-width: 992px) {
    .product-img {
        height: 180px;
        width:250px;
    }
}
    </style>
</head>
<body>
<div id="sideNav">
            <nav>
                <ul>
                    <li><a href ="#">HOME </a></li>
                    <li><a href ="#">FEATURES </a></li>
                    <li><a href ="#">SERVICES </a></li>
                    <li><a href ="#">TESTIMONIALS</a></li>
                    <li><a href ="#">MEET US</a></li>
                </ul>
            </nav>
        </div>
        <div id="menuBtn">
            <img src="Barber_Shop_img/menu.png" id="menu">
        </div>
    <div class="container">
        <div class="row">
            <!-- Filters Section -->
            <aside class="col-lg-3 mb-4">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="filter-title">Filters</h5>
                        <form method="GET" action="">
                            <!-- Categories -->
                            <div class="mb-3">
                                <label class="form-label">Categories</label>
                                <?php
                                include('connection.php');
                                $category_query = "SELECT * FROM categories";
                                $category_result = $pdo->query($category_query);
                                while ($category_row = $category_result->fetch(PDO::FETCH_ASSOC)) {
                                    $checked = isset($_GET['category']) && in_array($category_row['category_id'], $_GET['category']) ? 'checked' : '';
                                    echo "<div class='form-check'>
                                        <input class='form-check-input' type='checkbox' name='category[]' value='{$category_row['category_id']}' $checked>
                                        <label class='form-check-label'>{$category_row['category_name']}</label>
                                    </div>";
                                }
                                ?>
                            </div>

                            <!-- Sizes -->
                            <div class="mb-3">
                                <label class="form-label">Sizes</label>
                                <?php
                                $sizes = ['XS', 'S', 'M', 'L', 'XL'];
                                foreach ($sizes as $size) {
                                    $checked = isset($_GET['size']) && in_array($size, $_GET['size']) ? 'checked' : '';
                                    echo "<div class='form-check'>
                                        <input class='form-check-input' type='checkbox' name='size[]' value='$size' $checked>
                                        <label class='form-check-label'>$size</label>
                                    </div>";
                                }
                                ?>
                            </div>

                            <!-- Price Range -->
                            <div class="mb-3">
                                <label class="form-label">Price Range</label>
                                <div class="input-group">
                                    <input type="number" name="minPrice" class="form-control" placeholder="Min" value="<?= htmlspecialchars($_GET['minPrice'] ?? 0) ?>">
                                    <input type="number" name="maxPrice" class="form-control" placeholder="Max" value="<?= htmlspecialchars($_GET['maxPrice'] ?? 50000) ?>">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                        </form>
                    </div>
                </div>
            </aside>

            <!-- Products Section -->
            <main class="col-lg-9">
            <div class="row">
    <?php
    include('connection.php');

    // Query to fetch product details and image with a fallback mechanism
    $query = "
        SELECT 
            p.product_id, 
            p.product_name, 
            p.base_price, 
            COALESCE(pi.image_path, (
                SELECT pi2.image_path 
                FROM productimages pi2 
                INNER JOIN productvariants pv2 ON pi2.variant_id = pv2.variant_id 
                WHERE pv2.product_id = p.product_id 
                LIMIT 1
            )) AS image_path
        FROM 
            products p
        LEFT JOIN 
            productvariants pv ON p.product_id = pv.product_id
        LEFT JOIN 
            productimages pi ON pv.variant_id = pi.variant_id
        WHERE 
            p.is_active = 1";

    // Applying filters
    if (!empty($_GET['category'])) {
        $categories = implode(',', array_map('intval', $_GET['category']));
        $query .= " AND p.category_id IN ($categories)";
    }
    if (!empty($_GET['size'])) {
        $sizes = implode(',', array_map([$pdo, 'quote'], $_GET['size']));
        $query .= " AND pv.size IN ($sizes)";
    }
    if (!empty($_GET['minPrice']) && !empty($_GET['maxPrice'])) {
        $query .= " AND p.base_price BETWEEN :minPrice AND :maxPrice";
    }

    $query .= " GROUP BY p.product_id";
    $stmt = $pdo->prepare($query);

    // Binding parameters for price range
    if (!empty($_GET['minPrice']) && !empty($_GET['maxPrice'])) {
        $stmt->bindParam(':minPrice', $_GET['minPrice'], PDO::PARAM_INT);
        $stmt->bindParam(':maxPrice', $_GET['maxPrice'], PDO::PARAM_INT);
    }

    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        while ($product = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $image_path = $product['image_path'] ?? 'path/to/default-image.jpg'; // Default fallback image
            echo "
            <div class='col-md-4 mb-4'>
                <div class='card shadow-sm product-card'>
                    <img src='$image_path' class='card-img-top product-img' alt='{$product['product_name']}'>
                    <div class='card-body'>
                        <h5 class='card-title'>{$product['product_name']}</h5>
                        <p class='card-text'>₹{$product['base_price']}</p>
                        <a href='productdet.php?product_id={$product['product_id']}' class='btn btn-primary btn-sm'>View Details</a>
                    </div>
                </div>
            </div>";
        }
    } else {
        echo "<p class='text-center'>No products found.</p>";
    }
    ?>
</div>
                <nav>
                    <ul class="pagination">
                        <li class="page-item"><a class="page-link" href="#">Previous</a></li>
                        <li class="page-item active"><a class="page-link" href="#">1</a></li>
                        <li class="page-item"><a class="page-link" href="#">2</a></li>
                        <li class="page-item"><a class="page-link" href="#">Next</a></li>
                    </ul>
                </nav>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
