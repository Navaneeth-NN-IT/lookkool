<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_page = basename($_SERVER['PHP_SELF']);
$userActionsHTML_Desktop = '';
$userActionsHTML_Mobile = '';
$ordersIconHTML_Desktop = '';
$ordersIconHTML_Mobile = '';

// --- Links for when user is NOT logged in ---
$wishlistIconHTML_Desktop = '
    <a class="unique-nav__link wishlist-link protected-link" href="#" data-destination-url="wishlist.php" title="My Wishlist">
        <i class="fa-solid fa-heart fa-lg"></i>
        <span class="nav-tooltip">Wishlist</span>
    </a>';
$wishlistIconHTML_Mobile = '<li><a class="unique-nav__link wishlist-link protected-link" href="#" data-destination-url="wishlist.php" title="My Wishlist"><i class="fa-solid fa-heart fa-lg"></i><span class="nav-icon-text">Wishlist</span></a></li>';

$cartIconHTML_Desktop = '
    <a class="unique-nav__link protected-link ' . ($current_page == "cart.php" ? "active" : "") . '" href="#" data-destination-url="cart.php" title="Cart">
        <i class="fa-solid fa-cart-shopping fa-lg"></i>
        <span class="nav-tooltip">Cart</span>
    </a>';
$cartIconHTML_Mobile = '<li><a class="unique-nav__link protected-link ' . ($current_page == "cart.php" ? "active" : "") . '" href="#" data-destination-url="cart.php"><i class="fa-solid fa-cart-shopping fa-lg"></i><span class="nav-icon-text">Cart</span></a></li>';


// Check if the user is logged in
if (isset($_SESSION['user_id'])) {
    // --- USER IS LOGGED IN ---
    $ordersIconHTML_Desktop = '
        <a class="unique-nav__link ' . ($current_page == "myOrders.php" ? "active" : "") . '" href="myOrders.php" title="My Orders">
            <i class="fa-solid fa-box-archive fa-lg"></i>
            <span class="nav-tooltip">Orders</span>
        </a>';
    $ordersIconHTML_Mobile = '
        <a href="myOrders.php" class="orders-icon-mobile ' . ($current_page == "myOrders.php" ? "active" : "") . '" title="My Orders">
            <i class="fa-solid fa-box-archive fa-lg"></i>
        </a>';

    $userActionsHTML_Desktop = '
        <a class="unique-nav__link ' . ($current_page == "wishlist.php" ? "active" : "") . '" href="wishlist.php" title="My Wishlist"><i class="fa-solid fa-heart fa-lg"></i><span class="nav-tooltip">Wishlist</span></a>
        <a class="unique-nav__link ' . ($current_page == "cart.php" ? "active" : "") . '" href="cart.php" title="Cart"><i class="fa-solid fa-cart-shopping fa-lg"></i><span class="nav-tooltip">Cart</span></a>
        ' . $ordersIconHTML_Desktop . '
        <a class="unique-nav__link ' . ($current_page == "profile.php" ? "active" : "") . '" href="profile.php" title="My Profile"><i class="fa-solid fa-user fa-lg"></i><span class="nav-tooltip">Profile</span></a>
        <a class="unique-nav__link" href="logout.php" title="Logout"><i class="fa-solid fa-sign-out-alt fa-lg"></i><span class="nav-tooltip">Logout</span></a>';

    $userActionsHTML_Mobile = '
        <li><a class="unique-nav__link ' . ($current_page == "wishlist.php" ? "active" : "") . '" href="wishlist.php"><i class="fa-solid fa-heart fa-lg"></i><span class="nav-icon-text">Wishlist</span></a></li>
        <li><a class="unique-nav__link ' . ($current_page == "cart.php" ? "active" : "") . '" href="cart.php"><i class="fa-solid fa-cart-shopping fa-lg"></i><span class="nav-icon-text">Cart</span></a></li>
        <li><a class="unique-nav__link ' . ($current_page == "myOrders.php" ? "active" : "") . '" href="myOrders.php"><i class="fa-solid fa-box-archive fa-lg"></i><span class="nav-icon-text">Orders</span></a></li>
        <li><a class="unique-nav__link ' . ($current_page == "profile.php" ? "active" : "") . '" href="profile.php"><i class="fa-solid fa-user fa-lg"></i><span class="nav-icon-text">Profile</span></a></li>
        <li><a class="unique-nav__link" href="logout.php"><i class="fa-solid fa-sign-out-alt fa-lg"></i><span class="nav-icon-text">Logout</span></a></li>';

} else {
    // --- USER IS NOT LOGGED IN ---
    
    // THE DYNAMIC REDIRECT URL IS ADDED TO THE LOGIN LINK
    $loginRedirectUrl = urlencode($_SERVER['REQUEST_URI']);

    $userActionsHTML_Desktop = '
        ' . $wishlistIconHTML_Desktop . '
        ' . $cartIconHTML_Desktop . '
        <a class="unique-nav__link ' . ($current_page == "login.php" ? "active" : "") . '" href="login.php?redirect_url=' . $loginRedirectUrl . '" title="Login">
            <i class="fa-solid fa-right-to-bracket fa-lg"></i>
            <span class="nav-tooltip">Login</span>
        </a>';

    $userActionsHTML_Mobile = '
        ' . $wishlistIconHTML_Mobile . '
        ' . $cartIconHTML_Mobile . '
        <li><a class="unique-nav__link ' . ($current_page == "login.php" ? "active" : "") . '" href="login.php?redirect_url=' . $loginRedirectUrl . '"><i class="fa-solid fa-right-to-bracket fa-lg"></i><span class="nav-icon-text">Login</span></a></li>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="images1/Logo.jpg" type="image/x-icon">
    <script src="https://kit.fontawesome.com/5dadae7ae0.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="nav.css">
    <!-- The rest of your head and CSS remains the same... -->
    <style>
        .unique-nav__desktop-content .unique-nav__link { position: relative; }
        .nav-tooltip { visibility: hidden; opacity: 0; width: auto; white-space: nowrap; background-color: #333; color: #fff; text-align: center; border-radius: 4px; padding: 5px 10px; position: absolute; z-index: 10; bottom: 140%; left: 50%; transform: translateX(-50%); transition: opacity 0.2s ease-in-out; font-size: 12px; font-weight: 500; }
        .nav-tooltip::after { content: ""; position: absolute; top: 100%; left: 50%; margin-left: -5px; border-width: 5px; border-style: solid; border-color: #333 transparent transparent transparent; }
        .unique-nav__desktop-content .unique-nav__link:hover .nav-tooltip { visibility: visible; opacity: 1; }
        .orders-icon-mobile { display: inline-block; padding: 10px; color: #333; font-size: 1.1rem; }
        .orders-icon-mobile.active { color: #007bff; }
    </style>
</head>
<body>

<header class="unique-header unique-navbar">
    <div class="container-fluid">
        <div class="unique-header__inner">
            <div class="unique-header__logo">
                <a href="index.php"><img src="images1/NewLogo.png" alt="Logo"></a>
            </div>

            <nav class="unique-nav">
                <div class="unique-nav__desktop-content">
                    <div class="desktop-search-container">
                        <form action="allproducts.php" method="GET" class="desktop-search-form">
                            <input type="text" name="search_query" placeholder="Search products..." required>
                            <button type="submit" title="Search"><i class="fa-solid fa-search"></i></button>
                        </form>
                    </div>
                    <a class="unique-nav__link <?= ($current_page == 'index.php' || $current_page == '') ? 'active' : '' ?>" href="index.php">Home</a>
                    <a class="unique-nav__link <?= ($current_page == 'allproducts.php') ? 'active' : '' ?>" href="allproducts.php">Shop</a>
                    <a class="unique-nav__link" href="index.php#contact">Contact</a>

                    <?= $userActionsHTML_Desktop; ?>

                    <div class="social-follow-container">
                        <span class="follow-us-text">Follow Us:</span>
                        <a href="https://www.instagram.com/look_kool_coimbatore/" class="social-icon-link"><i class="fa-brands fa-instagram fa-lg"></i></a>
                        <a href="#" class="social-icon-link"><i class="fa-brands fa-facebook fa-lg"></i></a>
                    </div>
                </div>

                <ul class="unique-nav__mobile-list">
                    <li><a class="unique-nav__link <?= ($current_page == 'index.php' || $current_page == '') ? 'active' : '' ?>" href="index.php">Home</a></li>
                    <li><a class="unique-nav__link <?= ($current_page == 'allproducts.php') ? 'active' : '' ?>" href="allproducts.php">Shop</a></li>
                    <li><a class="unique-nav__link" href="index.php#contact">Contact</a></li>
                    <li class="mobile-nav-divider"></li>

                    <?= $userActionsHTML_Mobile; ?>

                    <li class="mobile-social-follow">
                        <span class="follow-us-text">Follow Us</span>
                        <div class="mobile-social-icons">
                            <div class="icon-wrapper"><a href="https://www.instagram.com/look_kool_coimbatore/" class="social-icon-link"><i class="fa-brands fa-instagram fa-lg"></i></a></div>
                            <div class="icon-wrapper"><a href="#" class="social-icon-link"><i class="fa-brands fa-facebook fa-lg"></i></a></div>
                        </div>
                    </li>
                </ul>
            </nav>

            <div class="unique-header__actions-mobile">
                <a href="#" class="search-icon-mobile" title="Search"><i class="fa-solid fa-search"></i></a>
                <?= $ordersIconHTML_Mobile; ?>
                <div class="hamburger-menu">
                    <div class="hamburger-icon"><i class="fa-solid fa-bars"></i></div>
                    <div class="close-icon" style="display: none;"><i class="fa-solid fa-xmark"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="search-bar-mobile">
        <form action="allproducts.php" method="GET" class="mobile-search-form">
            <input type="text" name="search_query" placeholder="Search for products..." required>
            <button type="submit" title="Search"><i class="fa-solid fa-search"></i></button>
        </form>
    </div>
</header>

<script>
// The JavaScript does not need any changes, as it already handles the "protected-link" class correctly.
// Your original JavaScript from the last step is perfect.
document.addEventListener('DOMContentLoaded', function() {
    
    document.body.addEventListener('click', function(event) {
        const protectedLink = event.target.closest('.protected-link');
        if (!protectedLink) return;
        event.preventDefault();

        const destinationUrl = protectedLink.dataset.destinationUrl;
        if (!destinationUrl) return;

        fetch('check_session.php')
            .then(response => response.json())
            .then(session => {
                if (session.loggedIn) {
                    window.location.href = destinationUrl;
                } else {
                    const loginUrl = 'login.php?redirect_url=' + encodeURIComponent(destinationUrl);
                    window.location.href = loginUrl;
                }
            })
            .catch(error => {
                console.error('Session check failed:', error);
                alert('Could not check login status. Please try again.');
            });
    });

    const hamburgerIcon = document.querySelector('.hamburger-icon');
    const closeIcon = document.querySelector('.close-icon');
    const navMenu = document.querySelector('.unique-nav');
    const mobileSearchIcon = document.querySelector('.search-icon-mobile');
    const mobileSearchBar = document.querySelector('.search-bar-mobile');

    if (hamburgerIcon && closeIcon && navMenu) {
        hamburgerIcon.addEventListener('click', function() {
            mobileSearchBar.classList.remove('active');
            navMenu.classList.add('active');
            hamburgerIcon.style.display = 'none';
            closeIcon.style.display = 'block';
        });

        closeIcon.addEventListener('click', function() {
            navMenu.classList.remove('active');
            hamburgerIcon.style.display = 'block';
            closeIcon.style.display = 'none';
        });
    }

    if (mobileSearchIcon && mobileSearchBar) {
        mobileSearchIcon.addEventListener('click', function(e) {
            e.preventDefault();
            navMenu.classList.remove('active');
            hamburgerIcon.style.display = 'block';
            closeIcon.style.display = 'none';
            mobileSearchBar.classList.toggle('active');
        });
    }
});
</script>

</body>
</html>