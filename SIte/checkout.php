<?php
session_start();
include('connection.php');

// Redirect user to login page if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];

// Check if product IDs and quantities are submitted
if (!isset($_POST['product_ids']) || !isset($_POST['product_quantities']) || !is_array($_POST['product_ids']) || !is_array($_POST['product_quantities'])) {
    echo 'No products found';
    exit;
}

// Retrieve product IDs, quantities, colors, and sizes from form data
$cartProductIds = $_POST['product_ids'];
$productQuantities = [];
$productColors = [];
$productSizes = [];
foreach ($cartProductIds as $productId) {
    $productQuantities[$productId] = $_POST['product_quantities'][$productId];
    $productColors[$productId] = isset($_POST['selected_colors'][$productId]) ? $_POST['selected_colors'][$productId] : '';
    $productSizes[$productId] = isset($_POST['selected_sizes'][$productId]) ? $_POST['selected_sizes'][$productId] : '';
}

// Retrieve products from database based on cart product IDs
$placeholders = rtrim(str_repeat('?,', count($cartProductIds)), ',');
$stmt = $pdo->prepare("SELECT * FROM products WHERE ID IN ({$placeholders})");
$stmt->execute($cartProductIds);
$productsInCart = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($productsInCart)) {
    echo 'No products found';
    exit;
}

// Fetch user's address details from database
$stmtAddress = $pdo->prepare("SELECT ADDRESS, CITY, STATE, PINCODE, PHONE_NUMBER FROM users WHERE id = ?");
$stmtAddress->execute([$userId]);
$userAddress = $stmtAddress->fetch(PDO::FETCH_ASSOC);

if (!$userAddress) {
    header("Location: products.php");
    exit;
}

$fullAddress = "{$userAddress['ADDRESS']}, {$userAddress['CITY']}, {$userAddress['STATE']} - {$userAddress['PINCODE']}, Phone: {$userAddress['PHONE_NUMBER']}";

// Calculate total amount based on product prices and quantities
$totalAmount = 0;
$orderDetails = [];
foreach ($productsInCart as $product) {
    $productId = $product['ID'];
    if (isset($productQuantities[$productId])) {
        $quantity = $productQuantities[$productId];
        $color = $productColors[$productId];
        $size = $productSizes[$productId];

        // Calculate the price for this item
        $itemTotalPrice = $product['PRICE'] * $quantity;
        $totalAmount += $itemTotalPrice;

        // Add the item to the order details
        $orderDetails[] = [
            'productId' => $productId,
            'productName' => $product['PRODUCT_NAME'],
            'quantity' => $quantity,
            'color' => $color,
            'size' => $size,
            'itemTotalPrice' => $itemTotalPrice
        ];
    }
}

$shippingCharges = 10;
$deliveryCharges = 50;

// Add extra charges if total amount is less than 999
if ($totalAmount < 999) {
    $totalAmount += ($shippingCharges + $deliveryCharges);
    $shippingChargesText = "₹10";
    $deliveryChargesText = "₹50";
} else {
    $shippingCharges = 0;
    $deliveryCharges = 0;
    $shippingChargesText = "Free";
    $deliveryChargesText = "Free";
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..700;1,400..700&display=swap" rel="stylesheet">
    <title>Checkout</title>
    

    <style>
        body {
            font-family: "Lora", serif;
        font-weight: 400;
            margin: 0;
            padding: 20px;
            box-sizing: border-box;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0);
            margin-top:30px;
        }
        h1 {
            text-align: center;
            margin-bottom: 20px;
        }
        .shipping-details {
            margin-bottom: 20px;
        }
        .product-details {
            text-align: center; /* Center product details */
        }
        .product {
            display: flex;
            align-items: center;
            justify-content: center; /* Center content horizontally */
            margin-bottom: 20px;
            border: 1px solid #ddd; /* Optional: Add border for each product */
            padding: 20px;
            border-radius: 8px;
        }
        .product img {
            max-width: 150px;
            height: auto;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-right: 20px; /* Add space between image and text */
        }
        .product-info {
            flex: 1; /* Allow text to fill remaining space */
        }
        .product-info h4 {
            margin-bottom: 10px;
        }
        .product-info p {
            margin-bottom: 10px;
            color: #666; /* Dim description text */
        }
        .checkout-form {
            margin-top: 20px;
            border-top: 1px solid #ddd;
            padding-top: 20px;
        }
        .checkout-form label {
            display: block;
            margin-bottom: 8px;
        }
        .checkout-form select {
            width: 100%;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 16px;
        }
        .checkout-form button {
            display: block;
            width: 100%;
            padding: 12px;
            background-color: #470B49;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 30px;
        }

        @media (max-width: 767px) {
            
               h1 {
            text-align: center;
            margin-bottom: 20px;
            font-size:24px;
        }
            .navbar-container{
             min-width:110% !important;
            margin-left:-20px
    }
    .product img {
            max-width: 100px !important;
            height: auto;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-right: 20px; /* Add space between image and text */
        }
        
          .container {
            width: 92% !important;
            margin: 0 auto;
            padding: 20px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0);
            margin-top:20px;
        }
        
         .product-info {
            flex: 1; /* Allow text to fill remaining space */
        }
        .product-info h4 {
            margin-bottom: 10px;
        }
        .product-info p {
            margin-bottom: 10px;
            color: #000; /* Dim description text */
            font-size:12px;
        }
        }
        .navbar-container{
        margin-bottom:30px;
        margin-top:-18px;
        width:108% !important;
        margin-left:-20px;
         
    }
    </style>
</head>
<body>
<div class="navbar-container" id="navbar-container"></div>
<div class="container">
    <h1>Checkout</h1>
    <div class="shipping-details">
        <h3>Shipping Address</h3>
        <p><?php echo htmlspecialchars($fullAddress); ?></p>
    </div>
    <div class="product-details">
       
        <?php
        foreach ($orderDetails as $orderDetail) {
            $productIndex = array_search($orderDetail['productId'], array_column($productsInCart, 'ID'));
            if ($productIndex !== false) {
                $product = $productsInCart[$productIndex];
                $imageFilenames = explode(',', $product['IMAGE']);
                $firstImage = trim($imageFilenames[0]);

                echo '<div class="product">';
                echo '<img src="' . htmlspecialchars($firstImage) . '" alt="' . htmlspecialchars($orderDetail['productName']) . '">';
                echo '<div class="product-info">';
                echo '<h4>' . htmlspecialchars($orderDetail['productName']) . '</h4>';
                echo '<p>Price: &euro;' . number_format($orderDetail['itemTotalPrice'] / $orderDetail['quantity'], 2) . '</p>';
                echo '<p>Quantity: ' . htmlspecialchars($orderDetail['quantity']) . '</p>';
                echo '<p>Selected Color: ' . htmlspecialchars($orderDetail['color']) . '</p>';
                echo '<p>Selected Size: ' . htmlspecialchars($orderDetail['size']) . '</p>';
                echo '</div>';
                echo '</div>';
            } else {
                echo '<div class="product">';
                echo '<p>Product not found.</p>';
                echo '</div>';
            }
        }
        ?>
    </div>
    <div class="checkout-form">
        <form method="post" id="paymentForm">
            <?php foreach ($cartProductIds as $productId): ?>
                <input type="hidden" name="product_ids[]" value="<?php echo $productId; ?>">
                <input type="hidden" name="product_quantities[<?php echo $productId; ?>]" value="<?php echo $productQuantities[$productId]; ?>">
                <input type="hidden" name="selected_colors[<?php echo $productId; ?>]" value="<?php echo htmlspecialchars($productColors[$productId]); ?>">
                <input type="hidden" name="selected_sizes[<?php echo $productId; ?>]" value="<?php echo htmlspecialchars($productSizes[$productId]); ?>">
            <?php endforeach; ?>
            
            <div class="form-group">
                <p><b>Shipping Charges: </b><?php echo $shippingChargesText; ?></p>
                <p><b>Delivery Charges: </b><?php echo $deliveryChargesText; ?></p>
                <label for="totalAmount">Total Amount</label>
                <span id="totalAmount"><?php echo number_format($totalAmount, 2); ?></span>
            </div>

            <button type="button" id="rzp-button">Confirm Purchase</button>
        </form>
    </div>


<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>

<script>
  document.getElementById('rzp-button').onclick = function(e) {
    e.preventDefault();
    var form = document.getElementById('paymentForm');
    var formData = new FormData(form);

    // Send formData to server to create the order
    fetch('multiple_create_order.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok ' + response.statusText);
        }
        return response.json();
    })
    .then(data => {
        if (data.error) {
            alert(data.error);
        } else {
            var options = {
                "key": "rzp_test_sk8YF416YqOFEu",
                "amount": data.amount,
                "currency": data.currency,
                "name": data.name,
                "description": "Test Transaction",
                "image": "images/payment.png",
                "order_id": data.order_id,
                "handler": function(response) {
                    // Build params string with Razorpay details and product details
                    var params = "razorpay_payment_id=" + encodeURIComponent(response.razorpay_payment_id) +
                                 "&razorpay_order_id=" + encodeURIComponent(response.razorpay_order_id) +
                                 "&razorpay_signature=" + encodeURIComponent(response.razorpay_signature);

                    // Add product details to params string
                    formData.forEach((value, key) => {
                        if (Array.isArray(value)) {
                            value.forEach(val => {
                                params += "&" + encodeURIComponent(key) + "[]=" + encodeURIComponent(val);
                            });
                        } else {
                            params += "&" + encodeURIComponent(key) + "=" + encodeURIComponent(value);
                        }
                    });

                    var xhr = new XMLHttpRequest();
                    xhr.open("POST", "multiple_placeorder.php", true);
                    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
                    xhr.onreadystatechange = function () {
                        if (xhr.readyState === 4 && xhr.status === 200) {
                            var response = xhr.responseText;
                            if (response.includes("Failed to")) {
                                alert(response);
                            } else {
                                window.location.href = "order_confirmation.php";
                            }
                        }
                    };
                    xhr.send(params);
                },
                "prefill": {
                    "name": data.name,
                    "email": data.email,
                    "contact": data.contact
                },
                "notes": {
                    "address": data.address
                },
                "theme": {
                    "color": "#470B49"
                }
            };
            var rzp = new Razorpay(options);
            rzp.open();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred. Please try again.');
    });
};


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
    <!-- Bootstrap JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-MrcW6ZMFYlzcLA8Nl+NtUVF0sA7MsXsP1UyJoMp4YLEuNSfAP+JcXn/tWtIaxVXM" crossorigin="anonymous">
    </script>



</body>
</html>