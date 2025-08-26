<?php
// Include your database connection
include('connection.php');

// Start the session to access session variables
session_start();

// Check if the user is logged in (i.e., user_id is set in the session)
if (!isset($_SESSION['user_id'])) {
    // Redirect the user to the login page if not logged in
    header("Location: login.php");
    exit;
}

// Retrieve user ID from session
$userId = $_SESSION['user_id'];

// Handle removal of a product from cart
if (isset($_GET['remove']) && isset($_GET['productId'])) {
    $productId = $_GET['productId'];

    // Delete the product from the cart in the database
    $sqlDelete = "DELETE FROM cart WHERE USER_ID = ? AND PRODUCT_ID = ?";
    $stmtDelete = $pdo->prepare($sqlDelete);
    $stmtDelete->execute([$userId, $productId]);

    // Redirect back to cart.php after deleting the product
    header("Location: cart.php");
    exit;
}

// Query to fetch distinct cart items for the logged-in user including car model and quantity
$sql = "SELECT DISTINCT p.ID, p.PRODUCT_NAME, p.DESCRIPTION, p.PRICE, p.IMAGE, c.QUANTITY, p.COLOR, p.SIZE, p.BRAND
        FROM cart c
        INNER JOIN products p ON c.PRODUCT_ID = p.ID
        WHERE c.USER_ID = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total price based on cart items
$totalPrice = 0.00;

foreach ($cartItems as $item) {
    $itemPrice = floatval($item['PRICE']);
    $itemQuantity = intval($item['QUANTITY']);
    $totalPrice += $itemPrice * $itemQuantity;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css?family=Montserrat:400,600,500,700&amp;subset=cyrillic-ext" rel="stylesheet">
    <link rel="stylesheet" href="nav.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <title>Cart</title>
    <style>
    body {
    background: white;
    min-height: 100vh; /* Ensure the body takes up at least the full viewport height */
    margin: 0; /* Remove default margin */
    display: flex;
    flex-direction: column; /* Allow vertical stacking */
    font-family: sans-serif;
    font-size: 0.8rem;
    font-weight: bold;
}

.card {
    margin: auto;
    margin-top: 20px; /* Adjust top margin as needed */
    width: 100%; /* Ensure card width adjusts based on viewport */
    max-width: 950px; /* Optional: maximum width */
    background-color: transparent;
    border-radius: 1rem;
    border: transparent;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    min-height: 80vh; /* Ensure the card takes up at least 80% of the viewport height */
    box-sizing: border-box; /* Include padding and border in the element's total width and height */
}

.cart {
    box-shadow: 0 6px 20px 0 rgba(0, 0, 0, 0.0);
    background-color: #fff;
    padding: 4vh 5vh;
    border-bottom-left-radius: 1rem;
    border-top-left-radius: 1rem;
}

@media (max-width: 767px) {
    .card {
        margin-top: 20px; /* Adjust top margin for mobile */
    }

    .cart {
        padding: 4vh;
        border-bottom-left-radius: unset;
        border-top-right-radius: 1rem;
    }
}

.summary {
    background-color: #470B49;
    padding: 4vh;
    color: #fff;
}

@media (max-width: 767px) {
    .summary {
        border-top-right-radius: unset;
       
    }
}

.summary .col-2, .summary .col-10 {
    padding: 0;
}

.row {
    margin: 0;
}

.title b {
    font-size: 1.5rem;
}

.main {
    margin: 0;
    padding: 2vh 0;
    width: 100%;
}

.col-2, .col {
    padding: 0 1vh;
}

a {
    padding: 0 1vh;
}

.close {
    margin-left: auto;
    font-size: 0.7rem;
}

img {
    width: 3.5rem;
}

.back-to-shop {
    margin-top: 4.5rem;
}

h5 {
    margin-top: 4vh;
}

hr {
    margin-top: 1.25rem;
}

form {
    padding: 2vh 0;
}

select, input {
    border: 1px solid rgba(0, 0, 0, 0.137);
    padding: 1.5vh 1vh;
    margin-bottom: 4vh;
    outline: none;
    width: 100%;
    background-color: rgb(247, 247, 247);
}

input:focus::-webkit-input-placeholder {
    color: transparent;
}

.btn1 {
    background-color: #fff;
    color: black;
    width: 100%;
    font-size: 0.7rem;
    margin-top: 4vh;
    padding: 1vh;
    border-radius: 0;
}

.btn:focus {
    box-shadow: none;
    outline: none;
    box-shadow: none;
    color: white;
    -webkit-box-shadow: none;
    -webkit-user-select: none;
    transition: none;
}

.btn:hover {
    color: white;
}

a {
    color: black;
}

a:hover {
    color: black;
    text-decoration: none;
}

.quantity-display {
    text-decoration: none;
}

#code {
    background-image: linear-gradient(to left, rgba(255, 255, 255, 0.253), rgba(255, 255, 255, 0.185)), url("https://img.icons8.com/small/16/000000/long-arrow-right.png");
    background-repeat: no-repeat;
    background-position-x: 95%;
    background-position-y: center;
}

.navbar33 {
    margin-top: 0px;
}

.btn {
    margin: 10px !important;
}

.rap {
    white-space: nowrap !important;
    display: flex !important;
}

.form-select {
    width: 90px !important;
    height: 40px !important;
    font-size: 12px;
    margin-top: 20px;
    line-height: 1.2;
}

@media (max-width: 767px) {
    .nav {
        display: none;
    }

    .nav.active {
        display: block;
    }

    .cart {
        box-shadow: 0 6px 20px 0 rgba(0, 0, 0, 0);
        margin-top: 0; /* Adjust margin to fit mobile view */
        width: 100%; /* Ensure cart width fits mobile viewport */
    }

    .text-muted {
        font-size: 10px !important;
    }

    .row {
        font-size: 9px;
    }

    .head {
        font-size: 15px !important;
        margin-top: 90px;
        white-space: nowrap;
        font-family: "Montserrat", sans-serif;
        font-weight: 700 !important;
    }

    .text-right {
        margin-left: 50px;
        font-size: 13px;
    }

    .description {
        display: none;
    }

    .form-select {
        width: 65px !important;
        height: 25px !important;
        font-size: 10px !important;
        margin-top: 20px;
        line-height: 1.2;
    }
    .navbar-container{
    min-width:110% !important;
        margin-left:-20px
    }
    }
    .navbar-container{
        margin-bottom:30px;
        margin-top:-65px;
        width:102% !important;
        margin-left:-20px
    }

    
    </style>
</head>
<body>
<div class="navbar-container" id="navbar-container"></div>
<div class="card">
    <div class="row">
        <div class="col-md-8 cart">
            <div class="title">
                <div class="row head">
                    <div class="col">
                        <h4>Shopping Cart</h4>
                    </div>
                    <div class="col align-self-center text-right text-muted"><?php echo count($cartItems); ?> items</div>
                </div>
            </div>
            <?php foreach ($cartItems as $item) : ?>
                <div class="row border-top border-bottom main align-items-center">
                <div class="col-2">
                    <?php 
                    // Split the comma-separated image filenames and select the first one
                    $imageFilenames = explode(',', $item['IMAGE']);
                    $firstImage = trim($imageFilenames[0]);
                    ?>
                    <img class="img-fluid" src="<?php echo htmlspecialchars($firstImage); ?>" alt="<?php echo htmlspecialchars($item['PRODUCT_NAME']); ?>">
                </div>

                    <div class="col">
                        <div class="row text-muted"><?php echo $item['PRODUCT_NAME']; ?></div>
                    </div>
                    <div class="col rap">
                        <a href="#" onclick="updateQuantity(<?php echo $item['ID']; ?>, 'decrement')"><i class="fa-solid fa-minus fa-xs"></i></a>
                        <a href="#" class="quantity-display" id="quantity_<?php echo $item['ID']; ?>"><?php echo $item['QUANTITY']; ?></a>
                        <a href="#" onclick="updateQuantity(<?php echo $item['ID']; ?>, 'increment')"><i class="fa-solid fa-plus fa-xs"></i></a>
                    </div>
                    <div class="col rap item-price"><?php echo $item['PRICE']; ?></div>
                    <div class="col rap">
                        <a href="?remove=true&productId=<?php echo $item['ID']; ?>" class="close"><i class="fa-solid fa-xmark fa-sm"></i></a>
                    </div>
                    <div class="row">
                        <div class="col-6 rap">
                            <div class="row align-items-center">
                                <dt class="col-4">Color</dt>
                                <dd class="col-8">
                                    <?php $productcolor = explode(",", $item['COLOR']); ?>
                                    <select class="form-select" name="color_<?php echo $item['ID']; ?>" id="colorSelect_<?php echo $item['ID']; ?>" required>
                                        <option value="">Select Color</option>
                                        <?php foreach ($productcolor as $color): ?>
                                            <option value="<?= trim($color) ?>"><?= trim($color) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </dd>
                            </div>
                        </div>
                        <div class="col-6 rap">
                            <div class="row align-items-center">
                                <dt class="col-4">Size</dt>
                                <dd class="col-8">
                                    <?php $productsize = explode(",", $item['SIZE']); ?>
                                    <select class="form-select" name="size_<?php echo $item['ID']; ?>" id="sizeSelect_<?php echo $item['ID']; ?>" required>
                                        <option value="">Select Size</option>
                                        <?php foreach ($productsize as $size): ?>
                                            <option value="<?= trim($size) ?>"><?= trim($size) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </dd>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="selected_colors[<?php echo $item['ID']; ?>]" id="selected_color_<?php echo $item['ID']; ?>">
                    <input type="hidden" name="selected_sizes[<?php echo $item['ID']; ?>]" id="selected_size_<?php echo $item['ID']; ?>">
                </div>
            <?php endforeach; ?>
            <div class="back-to-shop"><a href="index.php">&leftarrow;</a><span class="text-muted">Back to shop</span></div>
        </div>
        <div class="col-md-4 summary">
            <div>
                <h5><b>Summary</b></h5>
            </div>
            <hr>
            <div class="row">
                <div class="col" style="padding-left:0;">ITEMS <?php echo count($cartItems); ?></div>
            </div>
            <form id="checkoutForm" method="post" action="checkout.php">
                <?php foreach ($cartItems as $item) : ?>
                    <input type="hidden" name="product_ids[]" value="<?php echo $item['ID']; ?>">
                    <input type="hidden" name="product_quantities[<?php echo $item['ID']; ?>]" value="<?php echo $item['QUANTITY']; ?>">
                    <input type="hidden" name="selected_colors[<?php echo $item['ID']; ?>]" id="hidden_color_<?php echo $item['ID']; ?>" value="<?php echo htmlspecialchars($_POST['selected_colors'][$item['ID']] ?? ''); ?>">
                    <input type="hidden" name="selected_sizes[<?php echo $item['ID']; ?>]" id="hidden_size_<?php echo $item['ID']; ?>" value="<?php echo htmlspecialchars($_POST['selected_sizes'][$item['ID']] ?? ''); ?>">
                <?php endforeach; ?>
                <div class="row" style="border-top: 1px solid rgba(0,0,0,.1); padding: 2vh 0;">
                    <div class="col">TOTAL PRICE</div>
                    <div class="col price text-right" id="totalPrice">&euro; <?php echo number_format($totalPrice, 2); ?></div>
                </div>
                <button type="submit" class="btn1">CHECKOUT</button>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    <?php foreach ($cartItems as $item) : ?>
        const colorSelect_<?php echo $item['ID']; ?> = document.getElementById('colorSelect_<?php echo $item['ID']; ?>');
        const sizeSelect_<?php echo $item['ID']; ?> = document.getElementById('sizeSelect_<?php echo $item['ID']; ?>');
        const hiddenColor_<?php echo $item['ID']; ?> = document.getElementById('hidden_color_<?php echo $item['ID']; ?>');
        const hiddenSize_<?php echo $item['ID']; ?> = document.getElementById('hidden_size_<?php echo $item['ID']; ?>');

        // Update hidden inputs on change
        colorSelect_<?php echo $item['ID']; ?>.addEventListener('change', function() {
            hiddenColor_<?php echo $item['ID']; ?>.value = colorSelect_<?php echo $item['ID']; ?>.value;
        });

        sizeSelect_<?php echo $item['ID']; ?>.addEventListener('change', function() {
            hiddenSize_<?php echo $item['ID']; ?>.value = sizeSelect_<?php echo $item['ID']; ?>.value;
        });
    <?php endforeach; ?>

    // Update hidden inputs before form submission
    document.getElementById('checkoutForm').addEventListener('submit', function(e) {
        <?php foreach ($cartItems as $item) : ?>
            const colorSelect_<?php echo $item['ID']; ?> = document.getElementById('colorSelect_<?php echo $item['ID']; ?>');
            const sizeSelect_<?php echo $item['ID']; ?> = document.getElementById('sizeSelect_<?php echo $item['ID']; ?>');
            const hiddenColor_<?php echo $item['ID']; ?> = document.getElementById('hidden_color_<?php echo $item['ID']; ?>');
            const hiddenSize_<?php echo $item['ID']; ?> = document.getElementById('hidden_size_<?php echo $item['ID']; ?>');

            hiddenColor_<?php echo $item['ID']; ?>.value = colorSelect_<?php echo $item['ID']; ?>.value;
            hiddenSize_<?php echo $item['ID']; ?>.value = sizeSelect_<?php echo $item['ID']; ?>.value;
        <?php endforeach; ?>
    });

   // Ensure the color and size selections are retained on page reload
   <?php foreach ($cartItems as $item) : ?>
        const selectedColor_<?php echo $item['ID']; ?> = '<?php echo $_POST['selected_colors'][$item['ID']] ?? ''; ?>';
        const selectedSize_<?php echo $item['ID']; ?> = '<?php echo $_POST['selected_sizes'][$item['ID']] ?? ''; ?>';

        if (selectedColor_<?php echo $item['ID']; ?>) {
            document.getElementById('colorSelect_<?php echo $item['ID']; ?>').value = selectedColor_<?php echo $item['ID']; ?>;
        }
        if (selectedSize_<?php echo $item['ID']; ?>) {
            document.getElementById('sizeSelect_<?php echo $item['ID']; ?>').value = selectedSize_<?php echo $item['ID']; ?>;
        }
    <?php endforeach; ?>
});

function updateQuantity(productId, action) {
    const quantityDisplay = document.getElementById(`quantity_${productId}`);
    let quantity = parseInt(quantityDisplay.innerHTML);

    if (action === 'increment') {
        quantity++;
    } else if (action === 'decrement' && quantity > 1) {
        quantity--;
    }

    quantityDisplay.innerHTML = quantity;

    // Update hidden input for checkout form
    document.querySelector(`input[name="product_quantities[${productId}]"]`).value = quantity;

    // Optionally, update total price via AJAX or calculate it client-side
    updateTotalPrice();

      // Send AJAX request to update quantity in the database
      const xhr = new XMLHttpRequest();
    xhr.open('POST', 'update_quantity.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4 && xhr.status === 200) {
            // Handle response if needed
            const response = JSON.parse(xhr.responseText);
            if (response.status === 'success') {
                console.log('Quantity updated successfully');
            } else {
                console.error('Error updating quantity:', response.message);
            }
        }
    };
    xhr.send(`productId=${productId}&quantity=${quantity}`);
}

function updateTotalPrice() {
    let totalPrice = 0;
    document.querySelectorAll('.main').forEach(function(row) {
        const quantity = parseInt(row.querySelector('.quantity-display').innerHTML);
        const price = parseFloat(row.querySelector('.item-price').innerHTML);
        totalPrice += quantity * price;
    });
    document.getElementById('totalPrice').innerHTML = `&euro; ${totalPrice.toFixed(2)}`;
}


var navbarContainer = document.getElementById("navbar-container");
    fetch('navbar.html')
        .then(response => response.text())
        .then(data => {
            navbarContainer.innerHTML = data;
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


</script>


    <script src="https://kit.fontawesome.com/5dadae7ae0.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
