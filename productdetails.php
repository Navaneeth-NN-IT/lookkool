<?php
session_start();
include('connection.php');

$userId = $_SESSION['user_id'] ?? null;
$productId = $_GET['product_id'] ?? null;

$stmt = $pdo->prepare("SELECT * FROM products WHERE ID = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch reviews for the product
$stmt = $pdo->prepare("SELECT * FROM reviews WHERE product_id = ?");
$stmt->execute([$productId]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

function isProductInCart($pdo, $userId, $productId)
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$userId, $productId]);
    return $stmt->fetchColumn() > 0;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">


</head>

<body class="block-center-center">
    <section class="Product inline-center-center gap-4">
        <?php if ($product): ?>
        <div class="Visual block-center-center">
            <img src="<?= $product['IMAGE'] ?>" alt="<?= $product['PRODUCT_NAME'] ?>">
        </div>
        <form action="single_checkout.php" method="GET" class="Form block-start-start gap-4 add-to-cart-form">
            <h3><?= $product['PRODUCT_NAME'] ?></h3>
            <p><?= $product['DESCRIPTION'] ?></p>
            <div class="Price">$<?= $product['PRICE'] ?></div>
            <?php if (isProductInCart($pdo, $userId, $productId)): ?>
            <button class="Button1 btn-primary in-cart" type="button" name="buy_now">In Cart</button>
            <?php else: ?>
            <button class="Button1 btn-primary add-to-cart" type="button" name="add_to_cart">Add to Cart</button>
            <?php endif; ?>
            <button class="Button Primary buy-now24" type="button" name="buy_now">Buy Now</button>
            <input type="hidden" name="product_id" value="<?= $productId ?>">
        </form>
        <?php else: ?>
        <p>Product not found</p>
        <?php endif; ?>
    </section>

    <section class="MoreProducts">
        <h2 class="text-center">More Products</h2>
        <div class="container-fluid full-width">
            <div class="row">
                <?php
            $stmt = $pdo->query("SELECT * FROM products ORDER BY RAND() LIMIT 3");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)):
                $productId = $row['ID'];
                $productName = $row['PRODUCT_NAME'];
                $productPrice = $row['PRICE'];
                $productImage = $row['IMAGE'];
                $isInCart = isProductInCart($pdo, $userId, $productId);
            ?>
                <div class="col-md-4">
                    <div class="ProductItem text-center">
                        <div class="Visual img">
                            <img src="<?= $productImage ?>" alt="<?= $productName ?>" class="img-fluid">
                        </div>
                        <h3><?= $productName ?></h3>
                        <div class="Price">$<?= $productPrice ?></div>
                        <form class="add-to-cart-form" action="checkout.php" method="post">
                            <input type="hidden" name="product_id" value="<?= $productId ?>">
                            <?php if ($isInCart): ?>
                            <button class="Button1 btn-primary in-cart" type="submit" name="buy_now">In Cart</button>
                            <?php else: ?>
                            <button class="Button1 btn-primary add-to-cart" type="submit" name="add_to_cart">Add to
                                Cart</button>
                            <?php endif; ?>
                            <button class="Button1 btn-primary buy-now1" type="submit" name="buy_now">Buy Now</button>
                        </form>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </section>




    <section class="ProductReviews">
        <div class="container">
            <h3>User Reviews</h3>
            <div class="row">
                <?php foreach ($reviews as $review): ?>
                <div class="col-md-6">
                    <div class="card mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Rating: <?= $review['rating'] ?></h5>
                            <p class="card-text"><?= $review['comment'] ?></p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>


    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const addToCartForms = document.querySelectorAll('.add-to-cart-form');

        addToCartForms.forEach(form => {
            form.addEventListener('submit', function(event) {
                event.preventDefault();

                const formData = new FormData(form);
                const productId = formData.get('product_id');
                const button = form.querySelector('[type="submit"]');

                const xhr = new XMLHttpRequest();
                xhr.open('POST', 'addToCart.php');
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                xhr.onload = function() {
                    if (xhr.status === 200) {
                        const response = JSON.parse(xhr.responseText);
                        if (response.success) {
                            // Reload the page to reflect the changes
                            window.location.reload();
                        } else {
                            alert('Failed to add product to cart.');
                        }
                    } else if (xhr.status === 401) {
                        const response = JSON.parse(xhr.responseText);
                        if (response.redirect) {
                            window.location.href = response.redirect;
                        }
                    } else {
                        alert('Error ' + xhr.statusText);
                    }
                };
                xhr.send('product_id=' + productId);
            });
        });

        const inCartButtons = document.querySelectorAll('.in-cart');

        inCartButtons.forEach(button => {
            button.addEventListener('click', function(event) {
                event.preventDefault();
                window.location.href = 'cart.php';
            });
        });
    });

    document.addEventListener('DOMContentLoaded', function() {
        const buyNowButtons = document.querySelectorAll('.buy-now1');

        buyNowButtons.forEach(button => {
            button.addEventListener('click', function(event) {
                event.preventDefault();

                // Extract the product ID from the closest form element
                const productId = this.closest('form').querySelector('input[name="product_id"]')
                    .value;

                // Redirect to the productdetails.php page with the product ID
                window.location.href = 'productdetails.php?product_id=' + productId;
            });
        });
    });

    document.addEventListener('DOMContentLoaded', function() {
        const buyNowButton = document.querySelector('.buy-now24'); // Update the class name

        buyNowButton.addEventListener('click', function() {
            // Get the product ID from the URL
            const urlParams = new URLSearchParams(window.location.search);
            const productId = urlParams.get('product_id');

            // Redirect to single_checkout.php with the product ID in the URL
            window.location.href = 'single_checkout.php?productId=' + productId;
        });
    });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous">
    </script>
</body>

</html>