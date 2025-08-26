<?php
session_start();

if (isset($_SESSION['user_id'])) {
    $profileButton = '<a href="profile.php" class="btn  btn-sm mx-2 profile-btn"><i class="fa-solid fa-user fa-xl" style="color: #000;"></i></a>';
    $showPopup = false;
} else {
    $profileButton = '<a href="login.php" class="btn  btn-sm mx-2 profile-btn"><i class="fa-solid fa-right-to-bracket fa-2xl" style="color: #000;"></i></a>';
    $showPopup = true;
}

if (!isset($_SESSION['new_site_notice_shown'])) {
    $_SESSION['new_site_notice_shown'] = false;
}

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
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css" integrity="sha384-Gn5384xqQ1aoWXA+058RXPxPg6fy4IWvTNh0E263XmFcJlSAwiGgFAW/dAiS6JXm" crossorigin="anonymous">
    <link href="https://fonts.googleapis.com/css?family=Kaushan+Script|Montserrat:400,600,500,700&amp;subset=cyrillic-ext" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link rel="shortcut icon" href="images1/Logo.jpg" type="image/x-icon">
    <link href="https://fonts.googleapis.com/css2?family=Arsenal+SC:ital,wght@0,400;0,700;1,400;1,700&family=Montserrat+Alternates:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900&family=Playwrite+FR+Moderne:wght@100..400&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Vollkorn+SC&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Satisfy&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <meta property="og:title" content="Look Kool, Coimbatore">
    <meta property="og:description" content="Look Kool offers the best fashion styles for modern women in Coimbatore. Discover exclusive designs, enjoy online support, and benefit from our 3-day return policy.">
    <meta property="og:image" content="images1/Logo.jpg">
    <meta property="og:url" content="https://www.lookkool.com">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Look Kool, Coimbatore">
    <meta name="twitter:description" content="Look Kool offers the best fashion styles for modern women in Coimbatore. Discover exclusive designs, enjoy online support, and benefit from our 3-day return policy.">
    <meta name="twitter:image" content="images1/Logo.jpg">
</head>
<style>
/* Minified CSS */
.maps-reviews{height:800px;background-color:white}.maps-reviews h1{margin-top:50px}.maps-reviews iframe{margin-top:50px}.static h3{font-size:30px;text-align:center;font-family:"Montserrat",sans-serif;font-weight:700}.preloader{position:fixed;top:0;left:0;width:100%;height:100%;background-color:#ffffff;display:flex;justify-content:center;align-items:center;z-index:9999}.preloader img{width:500px;height:auto}.carousel-item img{object-fit:cover;width:100%;height:100%}.cover{margin-top:40px}@media(min-width:412px){.centered-text{font-size:34px!important}}@media(min-width:423px){.centered-text{font-size:36px!important}}@media only screen and (max-width:391px){.btn-shop-now{margin-bottom:10px!important}}@media only screen and (max-width:600px){.wrapper h3{margin-top:40px}.products .wrapper .carousel{display:flex;flex-wrap:nowrap;overflow-x:auto;scroll-snap-type:x mandatory;-webkit-overflow-scrolling:touch}.products .wrapper .carousel>.card1{flex:0 0 auto;scroll-snap-align:center;max-width:100%;margin:0 5px}.profile-btn{color:black;margin-left:20px!important}@supports(-webkit-touch-callout:none){.carousel-content img.d-none{display:block!important}.carousel-content img.d-lg-block{display:none!important}}#left,#right{display:none}.carousel img{width:100%}.btn-shop-now{position:absolute;top:67%!important;left:20%!important;width:100px!important;transform:translateX(-50%);background-color:transparent;border:1px solid black!important;color:black;padding:12px 20px;font-size:10px!important;font-weight:300;cursor:pointer;transition:background-color .3s,color .3s;letter-spacing:1px!important;z-index:10;border-radius:0}.btn-shop-now:hover{background-color:#470B49;color:#fff}.carousel-indicators{display:none}.footer-icons{margin-top:30px!important}.links{margin-top:30px!important}}.productssection{height:max-content;scrollbar-width:thin;scrollbar-color:#878787 transparent}.productssection::-webkit-scrollbar{width:10px}.productssection::-webkit-scrollbar-track{background:transparent}.productssection::-webkit-scrollbar-thumb{background-color:#fff;border-radius:10px;border:3px solid transparent}.nav__link:hover{text-decoration:none;color:#470B49}.carousel-item img{max-height:100%;width:auto;margin:0 auto}.carousel-content{position:relative}.btn-shop-now{position:absolute;top:85%;left:50%;width:150px;transform:translateX(-50%);background-color:transparent;border:1px solid black;color:black;padding:12px 20px;font-size:16px;font-weight:300;cursor:pointer;transition:background-color .3s,color .3s;letter-spacing:5px;z-index:10;border-radius:0}.btn-shop-now:hover{background-color:#470B49;color:white}.product-image:hover{transform:scale(1.1)}.product-image-container{width:250px!important;height:250px;position:relative}.product-image{width:100%;height:100%;object-fit:cover;display:block;transition:transform .5s cubic-bezier(.25,.8,.25,1)}.product-card{position:relative;overflow:hidden}.productssection{height:min-content}#preloader{position:fixed;top:0;left:0;width:100%;height:100%;background-color:#ffffff;display:flex;justify-content:center;align-items:center;z-index:9999}#preloader img{width:400px;height:auto}.custom-bg-image-container{position:relative;height:600px;overflow:hidden}.custom-bg-image{width:100%;height:100%;object-fit:cover}.custom-overlay{position:absolute;top:0;left:0;right:0;bottom:0;background-color:rgba(0,0,0,.5);z-index:1}.custom-text-overlay{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);z-index:2;text-align:center;color:white;white-space:nowrap}.custom-text-overlay a{margin-top:160px!important}.custom-text-overlay h2{margin-top:100px!important;font-size:45px!important;font-weight:600;color:#fff}.custom-text-overlay h1{font-size:55px!important;color:#fff;font-weight:700;margin-top:50px}.custom-btn-shop-now{text-decoration:none;background-color:transparent;padding:10px 20px;color:#fff;border:2px solid #fff;border-radius:5px;transition:background-color .3s,border-color .3s}.custom-btn-shop-now:hover{background-color:#fff;color:#000;transform:scale(1.1);border:none}@media(max-width:768px){.custom-text-overlay h1{font-size:1.3rem!important;color:#fff;font-weight:700;margin-top:50px}.custom-text-overlay h2{margin-top:100px!important;font-size:1.3rem!important;font-weight:600;color:#fff}}.product-label{position:absolute;top:.1px;right:.1px;background-color:#000;color:white;padding:5px 10px;font-weight:500;font-size:10px;z-index:2;transition:transform .5s cubic-bezier(.25,.8,.25,1)}.product-image-container{position:relative}.popup-overlay{position:fixed;top:0;left:0;width:100%;height:100%;background-color:rgba(0,0,0,.7);display:flex;justify-content:center;align-items:center;z-index:10000}.popup-content{background-color:#fff;padding:30px;border-radius:15px;text-align:center;max-width:400px;width:90%;box-shadow:0 4px 8px rgba(0,0,0,.1);animation:popupAnimation .5s ease-in-out;position:relative}@keyframes popupAnimation{from{transform:scale(.5);opacity:0}to{transform:scale(1);opacity:1}}.popup-content h2{margin-bottom:20px;font-size:24px;color:#333}.popup-content p{margin-bottom:20px;font-size:16px;color:#666}.popup-content a{display:inline-block;margin:10px;padding:10px 20px;background-color:transparent;color:#000;text-decoration:none;border:1px solid #000;border-radius:5px;transition:background-color .3s,color .3s,transform .3s}.popup-content a:hover{background-color:#000;color:#fff;transform:scale(1.05)}.popup-content .skip-btn{background-color:transparent;color:#000;border:1px solid #000}.popup-content .skip-btn:hover{background-color:#000;color:#fff}.popup-close{position:absolute;top:10px;right:10px;background:transparent;border:none;font-size:20px;cursor:pointer;color:#000}
.product-image-container {
    position: relative;
    width: 250px !important;
    height: 250px;
    overflow: hidden;
}

.product-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.5s cubic-bezier(0.25, 0.8, 0.25, 1);
}

.product-label {
    position: absolute;
    top: 0.1px;
    right: 0.1px;
    background-color: #000;
    color: white;
    padding: 5px 10px;
    font-weight: 500;
    font-size: 10px;
    z-index: 2;
    transition: transform 0.5s cubic-bezier(0.25, 0.8, 0.25, 1);
}

.product-image-container:hover .product-image,
.product-image-container:hover .product-label {
    transform: scale(1.1);
}

.subscribe-form input[type="email"] {
    padding: 10px;
    border: 1px solid #470B49;
    border-radius: 5px;
    outline: none;
    width: 70%;
    margin-right: 10px;
}

.subscribe-form button {
    padding: 10px 20px;
    background-color: #470B49;
    border: none;
    color: white;
    border-radius: 5px;
    cursor: pointer;
    transition: background-color 0.3s;
}

.subscribe-form button:hover {
    background-color: #370838;
}
@media only screen and (max-width: 768px) {
    .popup-content a {
        font-size: 12px; /* Adjust the size as needed */
    }
    
    .parallax h1{
        font-size:24px;
    }
}

@media only screen and (max-width: 768px) {
    .category-section ul {
        overflow-x: auto;
        scroll-behavior: smooth;
    }

    .category-section ul::-webkit-scrollbar {
        display: none;
    }
    .problem {
    white-space: nowrap;
    display: flex;
    align-items: center;
    gap: 10px !important; /* Adjust spacing between the icon and text */
}

.problem .cta-text {
    white-space: normal; /* Allow wrapping within the text container */
}

}

</style>

<body>
    <div id="preloader">
        <img src="images1/preloader.gif" alt="Loading...">
    </div>

    <header class="header">
        <header class="header navbar33">
            <div class="container-fluid">
                <div class="header__inner">
                    <div class="header__logo">
                        <img src="images1/NewLogo.png">
                    </div>
                    <div class="hamburger-menu">
                        <div class="hamburger-icon">
                            <i class="fa-solid fa-bars " style="color: ##470B49;"></i>
                        </div>
                        <div class="close-icon">
                            <i class="fa-solid fa-xmark  " style="color: ##470B49;"></i>
                        </div>
                    </div>
                    <nav class="nav">
                        <div class="mob">
                            <a class="nav__link " href="#">Home</a>
                            <a class="nav__link" href="#shop">Shop</a>
                            <a class="nav__link" href="#contact">Contact</a>
                            <a class="nav__link" href="cart.php"><i class="fa-solid fa-cart-shopping fa-xl"></i></a>
                            <?php echo $profileButton; ?>
                        </div>
                    </nav>
                </div>
            </div>
        </header><br>

        <section class="mb-5 position-relative">
            <div class="custom-bg-image-container">
                <img src="images1/background.png" alt="Background Image" class="custom-bg-image">
                <div class="custom-overlay"></div>
                <div class="custom-text-overlay">
                    <div>
                        <h2>Casual/Top</h2>
                        <h1>The Best Fashion Style For You</h1>
                        <a href="allproducts.php" class="btn custom-btn-shop-now">SHOP NOW</a>
                    </div>
                </div>
            </div>
        </section>

        <a name="shop"></a>
        <div class="productssection" id="productsSection">
            <main>
                <u><h1 class="section-title1">FEATURED PRODUCTS</h1></u>
                <?php
                include('connection.php');

                $category_query = "SELECT * FROM categories";
                $category_result = $pdo->query($category_query);

                if ($category_result->rowCount() > 0) {
                    while ($category_row = $category_result->fetch(PDO::FETCH_ASSOC)) {
                        $category_id = $category_row['category_id'];
                        $category_name = $category_row['category_name'];

                        $product_query = "SELECT * FROM products WHERE category_id = :category_id AND is_active = 1";
                        $stmt = $pdo->prepare($product_query);
                        $stmt->bindParam(':category_id', $category_id, PDO::PARAM_INT);
                        $stmt->execute();

                        echo "<div class='cover'>";
                        echo "<h3>$category_name</h3>";
                        echo "<h6><a href='allproducts.php?category_id=$category_id'>View All</a></h6>";
                        echo "</div>";
                        echo "<div class='category-section'>";
                        echo "<button class='arrow left'><i class='fas fa-chevron-left'></i></button>"; 
                        echo "<ul>";

                        if ($stmt->rowCount() > 0) {
                            while ($product_row = $stmt->fetch(PDO::FETCH_ASSOC)) {

                                $variant_query = "SELECT * FROM productvariants WHERE product_id = :product_id";
                                $variant_stmt = $pdo->prepare($variant_query);
                                $variant_stmt->bindParam(':product_id', $product_row['product_id'], PDO::PARAM_INT);
                                $variant_stmt->execute();

                                if ($variant_stmt->rowCount() > 0) {
                                    $variant_row = $variant_stmt->fetch(PDO::FETCH_ASSOC);
                                    $variant_id = $variant_row['variant_id'];

                                    $image_query = "SELECT * FROM productimages WHERE variant_id = :variant_id";
                                    $image_stmt = $pdo->prepare($image_query);
                                    $image_stmt->bindParam(':variant_id', $variant_id, PDO::PARAM_INT);
                                    $image_stmt->execute();

                                    $images = [];
                                    while ($image_row = $image_stmt->fetch(PDO::FETCH_ASSOC)) {
                                        $images[] = $image_row['image_path'];
                                    }

                                    $label = (rand(0, 1) == 0) ? 'Hot' : 'Trending';

                                    echo "<li>";
                                    echo "<a href='productdet.php?product_id={$product_row['product_id']}' class='icon-link'>";
                                    echo "<div class='product-image-container'>";
                                    echo "<img src='{$images[0]}' alt='Product Image' class='product-image' data-images='" . implode(',', $images) . "'>";
                                    echo "<div class='product-label'>$label</div>";
                                    echo "</div>";
                                    echo "</a>";
                                    echo "<h1 class='product-name'>{$product_row['product_name']}</h1>";
                                    echo "<div class='flex-row'>";
                                    echo "<p class='price'>₹&nbsp;<span>{$product_row['base_price']}</span></p>";
                                    echo "</div>";
                                    echo "</li>";
                                }
                            }
                        }

                        echo "</ul>";
                        echo "<button class='arrow right'><i class='fas fa-chevron-right'></i></button>"; 
                        echo "</div>";
                    }
                }
                ?>
            </main>
        </div>

        <div class="parallax">
            <h1>Your Wardrobe’s Happiest Place</h1>
        </div>

        <a name="why"></a>
        <div class="why">
            <div class="container enna">
                <br>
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

        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3389.377230280454!2d76.94621689530283!3d11.044163688470993!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ba8f746d437ddfb%3A0x9fbe9c947e0587fc!2sLook%20Kool%20Women&#39;s%20Wear!5e0!3m2!1sen!2sin!4v1722517052139!5m2!1sen!2sin" width="100%" height="300" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>   <a name="contact"></a>

        <footer class="footer-section">
            <div class="container">
                <div class="footer-cta pt-5 pb-5">
                    <div class="row">
                        <div class="col-xl-4 col-md-4 mb-30 problem ">
                            <div class="single-cta footer-icons ">
                                <i class="fas fa-map-marker-alt " style="color: #470B49;"></i>
                                <div class="cta-text">
                                    <h4>Find us</h4>
                                    <span>Look Kool, 39/8, Union Road,</span> <br>
                                    <span>Kavundampalayam,</span> <br>
                                    <span>Coimbatore-641030</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-4 col-md-4 mb-30">
                            <div class="single-cta footer-icons">
                                <i class="fas fa-phone" style="color: #470B49;"></i>
                                <div class="cta-text">
                                    <h4>Call us</h4>
                                    <span>+91 99765 59167</span><br>
                                    <span>+91 86104 63137</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-4 col-md-4 mb-30">
                            <div class="single-cta footer-icons">
                                <i class="far fa-envelope-open" style="color: #470B49;"></i>
                                <div class="cta-text">
                                    <h4>Mail us</h4>
                                    <span>support@lookkoolladiesworld.com</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="footer-content pt-5 pb-5">
                    <div class="row">
                        <div class="col-xl-4 col-lg-4 mb-50">
                            <div class="footer-widget">
                                <div class="footer-logo">
                                    <a href="index.html"><img src="images1/NewLogo.png" class="img-fluid" alt="logo"></a>
                                </div>

                                <div class="footer-social-icon">
                                    <span>Follow us</span>
                                    <a href="https://www.instagram.com/look_kool_coimbatore/"><i
                                            class="fa-brands fa-instagram fa-2xl" style="color: #000000;"></i></a>
                                    <a
                                        href=""><i
                                            class="fa-brands fa-facebook fa-2xl" style="color: #000000;"></i></a>

                                </div>
                            </div>
                        </div>
                        <div class="col-xl-4 col-lg-4 col-md-6 mb-30">
                            <div class="footer-widget links">
                                <div class="footer-widget-heading">
                                    <h3>Useful Links</h3>
                                </div>
                                <ul>
                                    <li><a href="privacy.html">Privacy Policy</a></li>
                                    <li><a href="termsofsale.html">Terms of Sale</a></li>
                                    <li><a href="cancellation.html">Cancellation Policy</a></li>
                                    <li><a href="shipping.html">Shipping Policy</a></li>
                                    <li><a href="return.html">Return Policy</a></li>
                                    <li><a href="refund.html">Refund Policy</a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-xl-4 col-lg-4 col-md-6 mb-50">
                            <div class="footer-widget links">
                                <div class="footer-widget-heading">
                                    <h3>Subscribe</h3>
                                </div>
                                <div class="subscribe-form">
                                    <form id="subscribeForm" action="#">
                                        <input type="email" id="emailInput" placeholder="Email Address" required>
                                        <button type="submit"><i class="fab fa-telegram-plane"></i></button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="copyright-area">
                <div class="container">
                    <div class="row">
                        <div class="col-xl-6 col-lg-6 text-center text-lg-left">
                            <div class="copyright-text">
                                <p>Copyright &copy; 2025, All Right Reserved <a href="">Look Kool</a>, Coimbatore</p>
                            </div>
                        </div>
                        <div class="col-xl-6 col-lg-6 text-center text-lg-left">
                            <div class="copyright-text">
                                <p> Developed by <a href="https://skyendinnovations.in/">Skyend Innovations</a>, Coimbatore</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </footer>
        <script src="https://code.jquery.com/jquery-3.2.1.slim.min.js" integrity="sha384-KJ3o2DKtIkvYIK3UENzmM7KCkRr/rE9/Qpg6aAZGJwFDMVNA/GpGFF93hXpG5KkN" crossorigin="anonymous"></script>
        <script src="https://cdn.jsdelivr.net/npm/popper.js@1.12.9/dist/umd/popper.min.js" integrity="sha384-ApNbgh9B+Y1QKtv3Rn7W3mgPxhU9K/ScQsAP7H UibX39j7fakFPskvXusvfa0b4Q" crossorigin="anonymous"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/js/bootstrap.min.js" integrity="sha384-JZR6Spejh4U02d8jOt6vLEHfe/JQGiRRSQQxSfFWpi1MquVdAyjUar5+76PVCmYl" crossorigin="anonymous"></script>
        <script src="https://unpkg.com/aos@2.3.1/dist/aos.js" defer></script>
        <script src="https://kit.fontawesome.com/5dadae7ae0.js" crossorigin="anonymous" defer></script>
        <script src="scripts.min.js" defer></script>
        <script>
            $(document).ready(function() {
                $('#subscribeForm').submit(function(event) {
                    event.preventDefault();
                    var email = $('#emailInput').val();
                    $.ajax({
                        type: 'POST',
                        url: 'subscribe.php',
                        data: { email: email },
                        success: function(response) {
                            alert(response);
                        },
                        error: function(xhr, status, error) {
                            console.error(xhr.responseText);
                            alert('An error occurred. Please try again.');
                        }
                    });
                });
            });
        </script>
        <script>
            AOS.init();
        </script>
        <script>
            window.addEventListener('load', function() {
                const preloader = document.getElementById('preloader');
                const content = document.getElementById('content');
                preloader.style.display = 'none';
                content.style.display = 'block';
            });
        </script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const hamburgerIcon = document.querySelector('.hamburger-icon');
                const closeIcon = document.querySelector('.close-icon');
                const navMenu = document.querySelector('.nav');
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
            });
        </script>
        <script>
            (function(w, d, s, u) {
                w.gbwawc = {
                    url: u,
                    options: {
                        waId: "+91 86104 63137",
                        siteName: "Look Kool",
                        siteTag: "Ladies World",
                        siteLogo: "https://assets.gallabox.com/gb-home/wa-chat-widget/bot+avatars/1.png",
                        widgetPosition: "RIGHT",
                        triggerMessage: "",
                        welcomeMessage: "Welcome to Look Kool!! Feel free to contact us!!",
                        brandColor: "#000",
                        messageText: "",
                        replyOptions: ['', ''],
                    },
                };
                var h = d.getElementsByTagName(s)[0],
                    j = d.createElement(s);
                j.async = true;
                j.src = u + "/whatsapp-widget.min.js?_=" + Math.random();
                h.parentNode.insertBefore(j, h);
            })(window, document, "script", "https://waw.gallabox.com");
        </script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                function slideLeft(container) {
                    const scrollAmount = 500;
                    const scrollStep = 10;
                    const duration = 400;
                    const startTime = performance.now();
                    const startScroll = container.scrollLeft;
                    const targetScroll = startScroll - scrollAmount;
                    function scroll(timestamp) {
                        const elapsedTime = timestamp - startTime;
                        const progress = Math.min(elapsedTime / duration, 1);
                        const newScroll = startScroll + (targetScroll - startScroll) * progress;
                        container.scrollLeft = newScroll;
                        if (progress < 1) {
                            requestAnimationFrame(scroll);
                        }
                    }
                    requestAnimationFrame(scroll);
                }
                function slideRight(container) {
                    const scrollAmount = 500;
                    const scrollStep = 10;
                    const duration = 400;
                    const startTime = performance.now();
                    const startScroll = container.scrollLeft;
                    const targetScroll = startScroll + scrollAmount;
                    function scroll(timestamp) {
                        const elapsedTime = timestamp - startTime;
                        const progress = Math.min(elapsedTime / duration, 1);
                        const newScroll = startScroll + (targetScroll - startScroll) * progress;
                        container.scrollLeft = newScroll;
                        if (progress < 1) {
                            requestAnimationFrame(scroll);
                        }
                    }
                    requestAnimationFrame(scroll);
                }
                document.querySelectorAll('.arrow.left').forEach(function(leftArrow) {
                    leftArrow.addEventListener('click', function() {
                        const container = this.closest('.category-section').querySelector('ul');
                        slideLeft(container);
                    });
                });
                document.querySelectorAll('.arrow.right').forEach(function(rightArrow) {
                    rightArrow.addEventListener('click', function() {
                        const container = this.closest('.category-section').querySelector('ul');
                        slideRight(container);
                    });
                });
            });
        </script>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const images = document.querySelectorAll('.product-image');
                images.forEach(img => {
                    let imageArray = img.dataset.images.split(',');
                    let currentIndex = 0;
                    setInterval(() => {
                        currentIndex = (currentIndex + 1) % imageArray.length;
                        img.src = imageArray[currentIndex];
                    }, 2000);
                });
            });
        </script>
        <?php if ($showPopup): ?>
            <div class="popup-overlay" id="popupOverlay">
                <div class="popup-content">
                    <button class="popup-close" onclick="closePopup()">&times;</button>
                    <h2>Welcome to Look Kool!</h2>
                    <p>Create an account or login to enjoy exclusive benefits.</p>
                    <a href="register.php">Create Account</a>
                    <a href="login.php">Login</a>
                </div>
            </div>
        <?php endif; ?>
        <?php if (!$_SESSION['new_site_notice_shown']): ?>
            <div class="popup-overlay" id="secondPopupOverlay" style="display: flex;">
                <div class="popup-content">
                    <button class="popup-close" onclick="closeSecondPopup()">&times;</button>
                    <h2>New Site Notice</h2>
                    <p>This is a newly launched site. If you encounter any issues, please mail the issue at <a href="mailto:skyendinnovations@gmail.com">skyendinnovations@gmail.com</a>.</p>
                </div>
            </div>
            <?php $_SESSION['new_site_notice_shown'] = true; ?>
        <?php endif; ?>
        <script>
            function closePopup() {
                document.getElementById('popupOverlay').style.display = 'none';
                document.getElementById('secondPopupOverlay').style.display = 'flex';
            }
            function closeSecondPopup() {
                document.getElementById('secondPopupOverlay').style.display = 'none';
            }
            window.addEventListener('load', function() {
                if (!<?php echo json_encode($showPopup); ?>) {
                    document.getElementById('secondPopupOverlay').style.display = 'flex';
                }
            });
        </script>
</body>

</html>