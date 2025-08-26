<?php
include 'connection.php';

$query = "SELECT * FROM products WHERE is_active = 0";
$stmt = $pdo->prepare($query);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;800&display=swap');

        * {
            padding: 0;
            margin: 0;
            box-sizing: border-box;
            font-family: 'Montserrat', sans-serif;
        }

        body {
            background-color: white;
        }

        .container {
            margin: 30px auto;
        }

      

        .container .product-item {
            min-height: 450px;
            border: none;
            overflow: hidden;
            position: relative;
            border-radius: 0;
        }

        .container .product-item .product {
            width: 100%;
            height: 350px;
            position: relative;
            overflow: hidden;
            cursor: pointer;
        }

        .container .product-item .product img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .container .product-item .product .icons .icon {
            width: 40px;
            height: 40px;
            background-color: #fff;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            transition: transform 0.6s ease;
            transform: rotate(180deg);
            cursor: pointer;
        }

        .container .product-item .product .icons .icon:hover {
            background-color: #b71c1c;
            color: #fff;
        }

        .container .product-item .product .icons .icon:nth-last-of-type(3) {
            transition-delay: 0.2s;
        }

        .container .product-item .product .icons .icon:nth-last-of-type(2) {
            transition-delay: 0.15s;
        }

        .container .product-item .product .icons .icon:nth-last-of-type(1) {
            transition-delay: 0.1s;
        }

        .container .product-item:hover .product .icons .icon {
            transform: translateY(-60px);
        }

        .container .product-item .tag {
            text-transform: uppercase;
            font-size: 0.75rem;
            font-weight: 500;
            position: absolute;
            top: 10px;
            left: 20px;
            padding: 0 0.4rem;
        }

        .container .product-item .title {
            font-size: 0.95rem;
            letter-spacing: 0.5px;
        }

        .container .product-item .fa-star {
            font-size: 0.65rem;
            color: goldenrod;
        }

        .container .product-item .price {
            margin-top: 10px;
            margin-bottom: 10px;
            font-weight: 600;
        }

        .fw-800 {
            font-weight: 800;
        }

        .bg-green {
            background-color: #208f20 !important;
            color: #fff;
        }

        .bg-black {
            background-color: #1f1d1d;
            color: #fff;
        }

        .bg-red {
            background-color: #bb3535;
            color: #fff;
        }

        @media (max-width: 767.5px) {
            .navbar-nav .nav-link.active,
            .navbar-nav .nav-link:hover {
                background-color: #b71c1c;
                color: #fff !important;
            }

            .navbar-nav .nav-link {
                border: 3px solid transparent;
                margin: 0.8rem 0;
                display: flex;
                border-radius: 10px;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
<div id="navbar-container"></div>
<div class="container bg-white">

    <div class="row">
        <?php foreach ($products as $product): ?>
            <?php 
                $images = explode(',', $product['IMAGE']);
                $firstImage = $images[0];
            ?>
            <div class="col-lg-3 col-sm-6 d-flex flex-column align-items-center justify-content-center product-item my-3">
                <a href="productdet.php?product_id=<?php echo htmlspecialchars($product['ID']); ?>" class="text-decoration-none">
                    <div class="product">
                        <img src="<?php echo htmlspecialchars($firstImage); ?>" alt="">
                        <ul class="d-flex align-items-center justify-content-center list-unstyled icons">
                            <li class="icon"><span class="fas fa-expand-arrows-alt"></span></li>
                            <li class="icon mx-3"><span class="far fa-heart"></span></li>
                            <li class="icon"><span class="fas fa-shopping-bag"></span></li>
                        </ul>
                    </div>
              
                    <div class="title pt-4 pb-1 text-dark"><?php echo htmlspecialchars($product['PRODUCT_NAME']); ?></div>
                    <div class="d-flex align-content-center justify-content-center">
                        <?php for ($i = 0; $i < 5; $i++): ?>
                            <span class="fas fa-star"></span>
                        <?php endfor; ?>
                    </div>
                    <div class="price text-dark">$ <?php echo htmlspecialchars($product['PRICE']); ?></div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous"></script>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        var navbarContainer = document.getElementById("navbar-container");
        fetch('navbar.html')
            .then(response => response.text())
            .then(data => {
                navbarContainer.innerHTML = data;
                // Execute any JavaScript code from the navbar.html file
                // This could include event listeners or other interactive features
                const hamburgerIcon = navbarContainer.querySelector('.hamburger-icon');
                const closeIcon = navbarContainer.querySelector('.close-icon');
                const navMenu = navbarContainer.querySelector('.nav');

                hamburgerIcon.addEventListener('click', function() {
                    navMenu.classList.toggle('active');
                    hamburgerIcon.style.display = 'none';
                    closeIcon.style.display = 'block';
                });

                closeIcon.addEventListener('click', function() {
                    navMenu.classList.remove('active');
                    hamburgerIcon.style.display = 'block';
                    closeIcon.style.display = 'none';
                });
            })
            .catch(error => {
                console.error('Error fetching navbar:', error);
            });
    });
</script>

</body>
</html>
