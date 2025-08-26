<?php
// Start the session
session_start();

// Check if the user ID is set in the session
if (isset($_SESSION['user_id'])) {
    // User is logged in, show profile button
    $profileButton = '<a href="profile.php" class="btn btn-outline-light btn-sm mx-2 profile-btn">Profile</a>';
} else {
    // User is not logged in, show login button
    $profileButton = '<a href="login.php" class="btn btn-outline-light btn-sm mx-2 profile-btn">Login</a>';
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
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/css/bootstrap.min.css"
        integrity="sha384-Gn5384xqQ1aoWXA+058RXPxPg6fy4IWvTNh0E263XmFcJlSAwiGgFAW/dAiS6JXm" crossorigin="anonymous">
    <link
        href="https://fonts.googleapis.com/css?family=Kaushan+Script|Montserrat:400,600,500,700&amp;subset=cyrillic-ext"
        rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    	<link rel="shortcut icon" href="images1/Logo.jpg" type="image/x-icon">
        <link
        href="https://fonts.googleapis.com/css2?family=Arsenal+SC:ital,wght@0,400;0,700;1,400;1,700&family=Montserrat+Alternates:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Playwrite+FR+Moderne:wght@100..400&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Vollkorn+SC&display=swap"
        rel="stylesheet">
   

  
        <link href="https://fonts.googleapis.com/css2?family=Satisfy&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">

</head>
<style>
.maps-reviews{
    height:800px;
    background-color:white;
}
.maps-reviews h1{
  margin-top:50px;
}
 
.maps-reviews iframe{
  margin-top:50px;
} 
.static h3 {
    font-size: 30px;
    text-align: center;
    font-family: "Montserrat", sans-serif;
    font-weight: 700;

}

.preloader {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: #ffffff;
    /* Change background color if needed */
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 9999;
    /* Ensure it's above other elements */
}

.preloader img {
    width: 500px;
    /* Adjust size as needed */
    height: auto;
    /* Maintain aspect ratio */
}

.carousel-item img {
    object-fit: cover;
    width: 100%;
    height: 100%;
}

.cover {
    margin-top: 40px;
}

@media (min-width: 412px) {
    .centered-text {
        font-size: 34px !important;
    }

}

@media (min-width: 423px) {
    .centered-text {
        font-size: 36px !important;
    }


}
@media only screen and (max-width: 391px) {
    .btn-shop-now {
  
    margin-bottom:10px !important;
    }
}
/* CSS for mobile view */
@media only screen and (max-width: 600px) {
    .wrapper h3 {
        margin-top: 40px;
    }

    .products .wrapper .carousel {
        display: flex;
        flex-wrap: nowrap;
        overflow-x: auto;
        scroll-snap-type: x mandatory;
        -webkit-overflow-scrolling: touch;
        /* For smooth scrolling on iOS */
    }

    .products .wrapper .carousel>.card1 {
        flex: 0 0 auto;
        scroll-snap-align: center;
        max-width: 100%;
        /* Adjust the width as per your design */
        margin: 0 5px;
        /* Add some space between cards */
    }
    
    .profile-btn{
        border: 1px solid #000;
        color:black;
        margin-left:20px !important;
    }


@supports (-webkit-touch-callout: none) {
    /* CSS specific to iPhone Safari */
    .carousel-content img.d-none {
        display: block !important;
    }
    .carousel-content img.d-lg-block {
        display: none !important;
    }
}
    #left,
    #right {
        display: none;
    }

    .carousel img {
        width: 100%;
    }
    .btn-shop-now {
    position: absolute;
    top: 67% !important; /* Adjust this value to move the button up or down */
    left: 20% !important;
    width:100px !important;
    transform: translateX(-50%);
    background-color: transparent;
    border: 1px solid black !important;
    color: black;
    padding: 12px 20px;
    font-size: 10px !important;
    font-weight:300;
    cursor: pointer;
    transition: background-color 0.3s, color 0.3s;
    letter-spacing:1px !important;
    z-index: 10;
    border-radius:0;
}

.btn-shop-now:hover {
    background-color: #470B49;
    color: #fff;
}
.carousel-indicators{
    display:none
}

.footer-icons{
    margin-top:30px !important;
}

.links{
    margin-top:30px !important;
}
}

.productssection {
    height:max-content;
   
    scrollbar-width: thin;
    /* For Firefox */
    scrollbar-color: #878787 transparent;
    /* For Firefox */
}

/* For Chrome, Edge, and Safari */
.productssection::-webkit-scrollbar {
    width: 10px;
    /* Set the width of the scrollbar */
}

/* Scrollbar Track */
.productssection::-webkit-scrollbar-track {
    background: transparent;
    /* Set scrollbar track background color */
}

/* Scrollbar Handle */
.productssection::-webkit-scrollbar-thumb {
    background-color: #fff;
    /* Set scrollbar handle color */
    border-radius: 10px;
    /* Set border radius for scrollbar handle */
    border: 3px solid transparent;
    /* Set border for scrollbar handle */
}

.nav__link:hover {
    text-decoration: none;
    color:white;
}

.carousel-item img {
    max-height: 100%; /* Adjust the height as needed */
    width: auto;       /* Maintain aspect ratio */
    margin: 0 auto;    /* Center the images */
}

.carousel-content {
    position: relative;
}

.btn-shop-now {
    position: absolute;
    top: 85%; /* Adjust this value to move the button up or down */
    left: 50%;
    width:150px;
    transform: translateX(-50%);
    background-color: transparent;
    border: 1px solid black;
    color: black;
    padding: 12px 20px;
    font-size: 16px;
    font-weight:300;
    cursor: pointer;
    transition: background-color 0.3s, color 0.3s;
    letter-spacing:5px;
    z-index: 10;
    border-radius:0;
}

.btn-shop-now:hover {
    background-color: #470B49;
    color: white;
}

.google-logo {
            font-family: Arial, sans-serif; 
            font-weight: bold;
            text-align: center;
  font-size: 30px;
  z-index: 999 !important;
  position: relative;
        }
        .g-blue { color: #4285F4; }
        .o-red { color: #EA4335; }
        .o-yellow { color: #FBBC05; }
        .g-green { color: #34A853; }
        .l-blue { color: #4285F4; }
        .e-red { color: #EA4335;  }
        .e-black{color:#000;}
      
        .product-image {
    position: relative;
    width: 250px;
    height: 350px !important;
    transition: transform 0.5s cubic-bezier(0.25, 0.8, 0.25, 1); /* Smooth transition for the hover effect */
}

.product-image:hover {
    transform: scale(1.1); /* Scale up the image when hovered */
}

.product-card {
    position: relative;
    overflow: hidden; /* Ensure the image doesn't overflow out of its container */
}

.productssection{
    height:min-content;
}
</style>

<body>
     <!-- <div class="preloader">
        <img src="images/loader1.gif" alt="Loading...">
    </div>  -->


    <header class="header">
        

        <header class="header navbar33">
            <div class="container-fluid">
                <div class="header__inner">
                    <div class="header__logo">
                        <img src="images1/Logo1.jpg">
                    </div>


                    <div class="hamburger-menu">
                        <div class="hamburger-icon">
                            <i class="fa-solid fa-bars " style="color: #fff;"></i>
                        </div>
                        <div class="close-icon">
                            <i class="fa-solid fa-xmark  " style="color: #fff;"></i>
                        </div>
                    </div>


                    <nav class="nav">
                        <div class="mob">
                            <a class="nav__link " href="#">Home</a>
                            <a class="nav__link" href="#shop">Shop</a>
                            <!--<a class="nav__link" href="#about">About</a>-->
                            <!--<a class="nav__link" href="#services">Services</a>-->
                            <a class="nav__link" href="#contact">Contact</a>
                            <a class="nav__link" href="cart.php"><i class="fa-solid fa-cart-shopping fa-lg"></i>&nbsp; CART</a>

                            <?php echo $profileButton; ?>



                        </div>
                    </nav>


                </div>
            </div>
        </header><br>

        <section class="mb-5 position-relative ">
        <div id="carousel" class="carousel slide carousel-fade" data-ride="carousel">
   

    <!-- Wrapper for slides -->
    <div class="carousel-inner" role="listbox">
        <!-- Slide 1 -->
        <div class="carousel-item active" data-interval="1000">
            <div class="carousel-content">
                <img class="d-block d-lg-none img-fluid" src="images1/11.png" alt="Slide">
                <img class="d-none d-lg-block img-fluid" src="images1/1.png" alt="Slide">
                <a href="allproducts.php" class="btn btn-shop-now">Shop Now</a>
            </div>
        </div>
        <!-- Slide 2 -->
        <!-- <div class="carousel-item" data-interval="5000">
            <div class="carousel-content">
                <img class="d-block d-lg-none img-fluid" src="images/33.svg" alt="Slide">
                <img class="d-none d-lg-block img-fluid" src="images/3.svg" alt="Slide">
                <a href="#shop" class="btn btn-shop-now">Shop Now</a>
            </div>
        </div>
        
        <div class="carousel-item" data-interval="5000">
            <div class="carousel-content">
                <img class="d-block d-lg-none img-fluid" src="images/22.svg" alt="Slide">
                <img class="d-none d-lg-block img-fluid" src="images/2.svg" alt="Slide">
                <a href="#shop" class="btn btn-shop-now">Shop Now</a>
            </div>
        </div>
       
        <div class="carousel-item" data-interval="5000">
            <div class="carousel-content">
                <img class="d-block d-lg-none img-fluid" src="images/44.png" alt="Slide">
                <img class="d-none d-lg-block img-fluid" src="images/4.png" alt="Slide">
                <a href="#shop" class="btn btn-shop-now">Shop Now</a>
            </div>
        </div>
        
        <div class="carousel-item" data-interval="5000">
            <div class="carousel-content">
                <img class="d-block d-lg-none img-fluid" src="images/55.svg" alt="Slide">
                <img class="d-none d-lg-block img-fluid" src="images/5.svg" alt="Slide">
                <a href="#shop" class="btn btn-shop-now">Shop Now</a>
            </div>
        </div> -->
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

                $product_query = "SELECT * FROM products WHERE category_id = $category_id AND is_active = 0";
                $product_result = $pdo->query($product_query);

                echo "<div class='cover'>";
                echo "<h3>$category_name</h3>";
                echo "<h6><a href='allproducts.php'>View All</a></h6>";
                echo "</div>";
                echo "<div class='category-section'>";
                echo "<button class='arrow left'><i class='fas fa-chevron-left'></i></button>"; // Left arrow button
                echo "<ul>";

                if ($product_result->rowCount() > 0) {
                    while ($product_row = $product_result->fetch(PDO::FETCH_ASSOC)) {
                        $images = !empty($product_row['IMAGE']) ? explode(',', $product_row['IMAGE']) : ['images/logo.png'];
                        $image_list = implode(',', $images);

                        echo "<li>";
                        echo "<a href='productdet.php?product_id={$product_row['ID']}' class='icon-link'>";
                        echo "<img src='{$images[0]}' alt='Product Image' class='product-image' data-images='$image_list'>";
                        echo "</a>";
                        echo "<h1 class='product-name'>{$product_row['PRODUCT_NAME']}</h1>";
                        echo "<div class='flex-row'>";
                        echo "<p class='price'>₹&nbsp;<span>{$product_row['PRICE']}</span></p>";
                        echo "</div>";
                        echo "</li>";
                    }
                }

                echo "</ul>";
                echo "<button class='arrow right'><i class='fas fa-chevron-right'></i></button>"; // Right arrow button
                echo "</div>";
            }
        }
        ?>
    </main>
</div>


<div class="parallax">
            <h1>Grab your exciting offers!!..</h1>
        </div>

        <a name="why"></a>
        <div class="why">
            <div class="container enna">
                <br>
                
                <div class="row">
                    <div class="col-md-3 col-sm-6 mb-6">
                        <div class="text-center">
                            <i class="fa-solid fa-truck-fast fa-2xl" style="color: #470B49;"></i>
                            <h5 class="mt-3">Free Delivery</h5>
                            <p>We provide free home delivery for products above ₹999.</p>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-6">
                        <div class="text-center">
                            <i class="fa-solid fa-rotate-left fa-2xl" style="color: #470B49;"></i>
                            <h5 class="mt-3">7 Days Return</h5>
                            <p>Return product within 7 days for any product you buy.</p>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-6">
                        <div class="text-center">
                            <i class="fa-solid fa-user-group fa-2xl" style="color: #470B49;"></i>
                            <h5 class="mt-3">Online Support</h5>
                            <p>We’re always here for you Monday- Saturday 9 AM to 9PM.</p>
                        </div>
                    </div>
                    <div class="col-md-3 col-sm-6 mb-6">
                        <div class="text-center">
                            <i class="fa-solid fa-indian-rupee-sign fa-2xl" style="color: #470B49;"></i>
                            <h5 class="mt-3"> Lowest Price</h5>
                            <p>We ensure quality products with best industry prices.</p>
                        </div>
                    </div>
                </div>
            </div>

        </div>


       
        
       

        <!-- <script src="https://static.elfsight.com/platform/platform.js" data-use-service-core defer></script>
        <div class="elfsight-app-e8dc7f05-faec-40a2-a3d7-fc54bd02e01e" data-elfsight-app-lazy></div> -->
       
        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3389.377230280454!2d76.94621689530283!3d11.044163688470993!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3ba8f746d437ddfb%3A0x9fbe9c947e0587fc!2sLook%20Kool%20Women&#39;s%20Wear!5e0!3m2!1sen!2sin!4v1722517052139!5m2!1sen!2sin" width="100%" height="300" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>   <a name="contact"></a>

        <footer class="footer-section">
            <div class="container">
                <div class="footer-cta pt-5 pb-5">
                    <div class="row">
                        <div class="col-xl-4 col-md-4 mb-30 ">
                            <div class="single-cta footer-icons">
                                <i class="fas fa-map-marker-alt " style="color: #470B49;"></i>
                                <div class="cta-text">
                                    <h4>&nbsp;&nbsp;Find us</h4>
                                    <span>&nbsp;&nbsp;Look Kool, 39/8, Union Road<br>
                                    &nbsp;&nbsp;Kavundampalayam, Coimbatore-641030
                                    </span>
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
                                    <a href="index.html"><img src="images1/Logo.jpg" class="img-fluid" alt="logo"></a>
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
                                <p>Copyright &copy; 2024, All Right Reserved <a href="">Look Kool</a>, Coimbatore</p>
                            </div>
                        </div>
                        <div class="col-xl-6 col-lg-6 text-center text-lg-left">
                            <div class="copyright-text">
                                <p> Developed by <a href="https://www.instagram.com/simply_._navaneeth/">Navaneeth NN</a></p>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </footer>
        <script src="https://code.jquery.com/jquery-3.2.1.slim.min.js"
            integrity="sha384-KJ3o2DKtIkvYIK3UENzmM7KCkRr/rE9/Qpg6aAZGJwFDMVNA/GpGFF93hXpG5KkN" crossorigin="anonymous">
        </script>
        <script src="https://cdn.jsdelivr.net/npm/popper.js@1.12.9/dist/umd/popper.min.js"
            integrity="sha384-ApNbgh9B+Y1QKtv3Rn7W3mgPxhU9K/ScQsAP7hUibX39j7fakFPskvXusvfa0b4Q" crossorigin="anonymous">
        </script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.0.0/dist/js/bootstrap.min.js"
            integrity="sha384-JZR6Spejh4U02d8jOt6vLEHfe/JQGiRRSQQxSfFWpi1MquVdAyjUar5+76PVCmYl" crossorigin="anonymous">
        </script>

<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
        <script src="https://kit.fontawesome.com/5dadae7ae0.js" crossorigin="anonymous"></script>


        <script>
        $(document).ready(function() {
            // Initialize Carousel
            $('.carousel').carousel();
        });

        $(document).ready(function() {
    // Handle form submission
    $('#subscribeForm').submit(function(event) {
        // Prevent default form submission
        event.preventDefault();
        
        // Get the email value
        var email = $('#emailInput').val();

        // Send AJAX request
        $.ajax({
            type: 'POST',
            url: 'subscribe.php',
            data: { email: email },
            success: function(response) {
                // Handle success response
                alert(response); // You can replace this with your desired success action
            },
            error: function(xhr, status, error) {
                // Handle error
                console.error(xhr.responseText);
                alert('An error occurred. Please try again.'); // You can replace this with your desired error action
            }
        });
    });
});


        </script>
<script>
  AOS.init();
</script>
<script>
        // Show the preloader
        const preloader = document.querySelector(".preloader");
        preloader.style.display = "flex"; // Show the preloader initially

        // Hide the preloader after 3 seconds
        setTimeout(function() {
            preloader.style.display = "none";
        }, 3000);
    </script>
<script>
// Function to open the popup form
function openPopupForm() {
    document.getElementById('popupForm').style.display = 'block';
}

// Function to close the popup form
function closePopupForm() {
    document.getElementById('popupForm').style.display = 'none';
}
</script>


        <script>
        setTimeout(function() {
            var preloader = document.querySelector('.preloader');
            preloader.style.display = 'none';
        }, 3000); // 5000 milliseconds = 5 seconds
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
                    brandColor: "#470B49",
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

<!-- Include jQuery library -->
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Function to handle left arrow button click
    function slideLeft(container) {
        const scrollAmount = 500; // Adjust scroll amount as needed
        const scrollStep = 10; // Adjust scroll step as needed
        const duration = 400; // Adjust duration as needed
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

    // Function to handle right arrow button click
    function slideRight(container) {
        const scrollAmount = 500; // Adjust scroll amount as needed
        const scrollStep = 10; // Adjust scroll step as needed
        const duration = 400; // Adjust duration as needed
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

    // Add event listeners to left arrow buttons
    document.querySelectorAll('.arrow.left').forEach(function(leftArrow) {
        leftArrow.addEventListener('click', function() {
            const container = this.closest('.category-section').querySelector('ul');
            slideLeft(container);
        });
    });

    // Add event listeners to right arrow buttons
    document.querySelectorAll('.arrow.right').forEach(function(rightArrow) {
        rightArrow.addEventListener('click', function() {
            const container = this.closest('.category-section').querySelector('ul');
            slideRight(container);
        });
    });
});




</script>


<script src="https://cdnjs.cloudflare.com/ajax/libs/hammer.js/2.0.8/hammer.min.js"></script>
<script>
    $(document).ready(function() {
        $('#carousel').carousel({
            interval: 2000 // Default interval for slides other than the first one
        });

        // Set the interval for each slide
        $('#carousel').on('slide.bs.carousel', function (e) {
            var nextSlide = $(e.relatedTarget);
            var interval = nextSlide.data('interval');
            if (interval) {
                $('#carousel').carousel('pause');
                clearTimeout($('#carousel')[0]._timeout);
                $('#carousel')[0]._timeout = setTimeout(function() {
                    $('#carousel').carousel('next');
                }, interval);
            }
        });

        // Swipe functionality
        var myElement = document.getElementById('carousel');
        var mc = new Hammer(myElement);

        mc.on("swipeleft", function() {
            $('#carousel').carousel('next');
        });

        mc.on("swiperight", function() {
            $('#carousel').carousel('prev');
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
            }, 2000); // Interval between image changes
        });
    });
</script>



</body>

</html>