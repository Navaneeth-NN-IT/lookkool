<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="nav.css">
    <style>
        * {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  font-family: "Poppins", sans-serif;
}



p {
  color: #555;
}

.container {
  max-width: 1300px;
  margin: auto;
  padding-left: 25px;
  padding-right: 25px;
}

.row {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  justify-content: space-around;
}

.col-2 {
  flex-basis: 50%;
  min-width: 300px;
}

.col-2 img {
  max-width: 100%;
  padding: 50px 0;
}

.col-2 h1 {
  font-size: 50px;
  line-height: 60px;
  margin: 25px 0;
}





.categories {
  margin: 70px 0;
}

.col-3 {
  flex-basis: 30%;
  min-width: 250px;
  margin-bottom: 30px;
}

.col-3 img {
  width: 100%;
}

.small-container {
  max-width: 1080px;
  margin: auto;
  padding-left: 25px;
  padding-right: 25px;
}

.col-4 {
  flex-basis: 25%;
  padding: 10px;
  min-width: 200px;
  margin-bottom: 50px;
  transition: transform 0.5s;
}

.col-4 img {
  width: 100%;
}

.title {
  text-align: center;
  margin: 0 auto 80px;
  position: relative;
  line-height: 60px;
  color: #555;
}
.title::after {
  content: "";
  background: #ff523b;
  width: 80px;
  height: 5px;
  border-radius: 5px;
  position: absolute;
  bottom: 0;
  left: 50%;
  transform: translate(-50%);
}

h4 {
  color: #555;
  font-weight: normal;
}

.col-4 p {
  font-size: 14px;
}

.rating .fas {
  color: #ff523b;
}

.rating .far {
  color: #ff523b;
}

.col-4:hover {
  transform: translateY(-5px);
}

/* Offer */

.offer {
  background: radial-gradient(#fff, #ffd6d6);
  margin-top: 80px;
  padding: 30px 0;
}

.col-2 .offer-img {
  padding: 50px;
}

small {
  color: #555;
}

/* testimonial */

.testimonial {
  padding-top: 100px;
}

.testimonial .col-3 {
  text-align: center;
  padding: 40px 20px;
  box-shadow: 0 0 20px 0px rgba(0, 0, 0, 0.1);
  cursor: pointer;
  transition: transform 0.5s;
}

.testimonial .col-3 img {
  width: 100px;
  margin-top: 20px;
  border-radius: 50%;
}

.testimonial .col-3:hover {
  transform: translateY(-10px);
}

.fa-quote-left {
  font-size: 34px;
  color: #ff523b;
}

.col-3 p {
  font-size: 14px;
  margin: 12px 0;
  color: #777777;
}

.testimonial .col-3 h3 {
  font-weight: 600;
  color: #555;
  font-size: 16px;
}

.brands {
  margin: 100px auto;
}

.col-5 {
  width: 160px;
}

.col-5 img {
  width: 100%;
  cursor: pointer;
  filter: grayscale(100%);
}

.col-5 img:hover {
  width: 100%;
  cursor: pointer;
  filter: grayscale(0);
}

/* footer */



/* media query for menu */



/* all products page */

.row-2 {
  justify-content: space-between;
  margin: 100px auto 50px;
}

select {
  border: 1px solid #ff523b;
  padding: 5px;
}

select:focus {
  outline: none;
}

.page-btn {
  margin: 0 auto 80px;
}

.page-btn span {
  display: inline-block;
  border: 1px solid #ff523b;
  margin-left: 10px;
  width: 40px;
  height: 40px;
  text-align: center;
  line-height: 40px;
  cursor: pointer;
}

.page-btn span:hover {
  background: #ff523b;
  color: #ffffff;
}

/* single product details */

.single-product {
  margin-top: 80px;
}

.single-product .col-2 img {
  padding: 0;
}

.single-product .col-2 {
  padding: 20px;
}

.single-product h4 {
  margin: 20px 0;
  font-size: 22px;
  font-weight: bold;
}

.single-product select {
  display: block;
  padding: 10px;
  margin-top: 20px;
}

.single-product input {
  width: 50px;
  height: 40px;
  padding-left: 10px;
  font-size: 20px;
  margin-right: 10px;
  border: 1px solid #ff523b;
}

input:focus {
  outline: none;
}

.single-product .fas {
  color: #ff523b;
  margin-left: 10px;
}

.small-img-row {
  display: flex;
  justify-content: space-between;
}

.small-img-col {
  flex-basis: 24%;
  cursor: pointer;
}



/* media query for less than 600 screen size */

@media only screen and (max-width: 600px) {
  .row {
    text-align: center;
  }
  .col-2,
  .col-3,
  .col-4 {
    flex-basis: 100%;
  }

  .single-product .row {
    text-align: left;
  }

  .single-product .col-2 {
    padding: 20px 0;
  }
  .single-product h1 {
    font-size: 26px;
    line-height: 32px;
  }
  .cart-info p {
    display: none;
  }
}

    </style>
</head>
<body>
<header class="header">
        <div class="top-bar">
            <div class="container">
                <div class="top-bar__content">
                    <div class="top-bar__item">

                        <span class="top-bar__label">Phone:</span>
                        <span class="top-bar__info">+91 90872 00026</span>
                    </div>
                    <div class="top-bar__item">
                        <span class="top-bar__label">Email:</span>
                        <span class="top-bar__info">mannmachineautomotives@gmail.com</span>
                    </div>
                    <div class="top-bar__item remove">
                        <span class="top-bar__label">Delivery:</span>
                        <span class="top-bar__info">5-7 days</span>
                    </div>
                </div>
            </div>
        </div>

        <header class="header navbar33">
            <div class="container-fluid">
                <div class="header__inner">
                    <div class="header__logo">
                        <img src="images/logo.png">
                    </div>


                    <div class="hamburger-menu">
                        <div class="hamburger-icon">
                            <i class="fa-solid fa-bars " style="color: #3ABB83;"></i>
                        </div>
                        <div class="close-icon">
                            <i class="fa-solid fa-xmark  " style="color: #3ABB83;"></i>
                        </div>
                    </div>


                    <nav class="nav">
                        <div class="mob">
                            <a class="nav__link active" href="#">Home</a>
                            <a class="nav__link" href="#">About</a>
                            <a class="nav__link" href="#">Blog</a>
                            <a class="nav__link" href="#">Work</a>
                            <a class="nav__link" href="#">Contact</a>

                          
                            <a href="cart.php" class="btn btn-outline-dark btn-sm mx-2">
                                <i class="fa-solid fa-shopping-cart"></i> Cart
                            </a>


                        </div>
                    </nav>


                </div>
            </div>
        </header>

        <?php
// Include your database connection
include ('connection.php');



?>

<div class="small-container">
    <div class="row row-2">
        <h2>All Products</h2>
       
    </div>
    <div class="row">
        <?php
        // Query to fetch product details from the database
        $stmt = $pdo->query("SELECT * FROM products");

        // Loop through each product row
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo '<div class="col-4">';
            echo '<a href="productdetails.php?product_id=' . $row['ID'] . '">';
            echo '<img src="' . $row['IMAGE'] . '" alt="" />';
            echo '</a>';
            echo '<h4>' . $row['PRODUCT_NAME'] . '</h4>';
           
            echo '<p>₹' . $row['PRICE'] . '</p>';
            
            echo '</div>';
        }
        ?>
    </div>
</div>


<!-- js for toggle menu -->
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
  var MenuItems = document.getElementById('MenuItems');
  MenuItems.style.maxHeight = '0px';

  function menutoggle() {
    if (MenuItems.style.maxHeight == '0px') {
      MenuItems.style.maxHeight = '200px';
    } else {
      MenuItems.style.maxHeight = '0px';
    }
  }
</script>
<script src="https://kit.fontawesome.com/5dadae7ae0.js" crossorigin="anonymous"></script>
</body>
</html>