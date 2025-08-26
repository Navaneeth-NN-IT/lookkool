<?php
session_start();
include('connection.php');

$userId = $_SESSION['user_id'] ?? null;
if (isset($_GET['product_id'])) {
    // Retrieve the product_id from the URL parameter
    $productId = $_GET['product_id'];
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE ID = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

$productname = $product['PRODUCT_NAME'];
$productdescription = $product['DESCRIPTION'];
$productImages = explode(",", $product['IMAGE']); // Ensure $productImages is properly initialized
$productprice = $product['PRICE'];
$productcolor = explode(",", $product['color']);
$productsize = explode(",", $product['size']);
$productbrand = $product['brand'];
$productspecification = $product['specification'];
$productwarrantyinfo = $product['warranty_info'];


// Fetch reviews and usernames
$stmt = $pdo->prepare("
    SELECT r.comment, r.rating, u.NAME AS username, r.created_at
    FROM reviews r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.product_id = :product_id
");
$stmt->execute([':product_id' => $productId]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Look Kool, Coimbatore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
        <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <style>
   
    html{
        overflow-x:hidden;
    }
    body{
        overflow-x:hidden;
    }
    .icon-hover:hover {
        border-color: #3b71ca !important;
        background-color: white !important;
        color: #3b71ca !important;
    }

    .icon-hover:hover i {
        color: #3b71ca !important;
    }

    /* Add this custom CSS */
    .nav-link.active {
        background-color: #007bff;
        /* Change this to your desired color */
        color: #fff;
        /* Change this to your desired text color */
        border-color: #007bff;
        /* Change this to your desired border color */
    }

    /* Custom CSS for small image previews */
    .small-image-preview {
        width: 50px;
        height: 50px;
        object-fit: cover;
        cursor: pointer;
        margin-right: 5px;
        border: 1px solid #dee2e6;
    }

    .small-image-preview.active {
        border-color: #007bff;
    }

    .main-image {
        max-width: 450px;
        /* Set the maximum width */
        max-height: 450px;
        /* Set the maximum height */
        width: 450px;
        /* Ensure the image fills its container */
        height: 450px;
        /* Maintain the aspect ratio */
    }

    /* Custom CSS for review section */
    .review-section {
        max-height: 300px;
        /* Set the maximum height */
        overflow-y: auto;
        /* Enable vertical scrolling */
        margin-bottom: 20px;
    }

    .review-container {
        border: 1px solid #dee2e6;
        padding: 10px;
        margin-bottom: 10px;
    }

    .add-review-button {
        display: block;
        width: 100%;
        text-align: center;
        margin: 20px 0;
    }

    .modal-dialog-centered {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .rating {
        direction: rtl;
        unicode-bidi: bidi-override;
    }

    .rating input {
        display: none;
    }

    .rating label {
        font-size: 2rem;
        color: #ddd;
        cursor: pointer;
    }

    .rating label:hover,
    .rating label:hover~label,
    .rating input:checked~label {
        color: #f5c518;
    }

    /* CSS for random product images */
    .img-md {
        width: 96px;
        /* Set the width */
        height: 96px;
        /* Set the height */
    }

    .icon-link {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 150px;
        color: #fff;
        background:#470B49;
        padding: 1.4em 0;
        border-radius: 0;
        transition: background 0.3s ease;
        text-decoration: none;
        line-height: 1;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 3px;
        margin-left:10px;

        
        /* Adjust the border width and color as needed */
    }

    /* CSS for the button with class .icon-link1 */
    .icon-link1 {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 150px;
        color: #fff;
        background: #470B49;
        padding: 1.4em 0;
        border-radius: 0;
        transition: background 0.3s ease;
        text-decoration: none;
        line-height: 1;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 3px;

     
        /* Adjust the border width and color as needed */
    }


    .icon-link1:hover {
        background: white !important;
        color:black !important;
           /* Add black border */
           border: 2px solid #000;
    }

    .icon-link:hover {
        background: white !important;
        color:black !important;
        /* Add black border */
        border: 2px solid #000;
    }

    .info a{
        color:black;
        margin-left:-15px;
    }
    @media (max-width: 768px) {

        .info a{
        color:black;
        font-size:14px;
        margin-left:-15px;
    }
.product1 img{
    width:250px;
    height:350px;
}
.navbar-container{
    min-width:110% !important;
        margin-left:-20px
    }
    }
    .navbar-container{
        width:102% !important;
        margin-left:-20px
    }
  .buy-buttons{
    display:flex;

  }
  /* Style the select element */
#colorSelect {
    width: 40%; /* Make the select take up the full width of its container */
    padding: 10px; /* Add some padding inside the select */
    font-size: 14px; /* Set font size */
    color: #000; /* Text color */
    background-color: #fff; /* Background color */
    border: 1px solid #470B49; /* Border color */
    border-radius: 4px; /* Rounded corners */
    appearance: none; /* Remove the default dropdown arrow (for some browsers) */
    -webkit-appearance: none; /* Remove the default dropdown arrow (for Safari) */
    -moz-appearance: none; /* Remove the default dropdown arrow (for Firefox) */
}

/* Add a custom arrow using a background image */
#colorSelect {
   
    background-repeat: no-repeat;
    background-position: right 10px center;
    background-size: 10px;
}

/* Style options when hovering */
#colorSelect:hover {
    border-color: #470B49;
   
   
}
#sizeSelect {
    width: 40%; /* Make the select take up the full width of its container */
    padding: 10px; /* Add some padding inside the select */
    font-size: 14px; /* Set font size */
    color: #000; /* Text color */
    background-color: #fff; /* Background color */
    border: 1px solid #470B49; /* Border color */
    border-radius: 4px; /* Rounded corners */
    appearance: none; /* Remove the default dropdown arrow (for some browsers) */
    -webkit-appearance: none; /* Remove the default dropdown arrow (for Safari) */
    -moz-appearance: none; /* Remove the default dropdown arrow (for Firefox) */
}

/* Add a custom arrow using a background image */
#sizeSelect {
   
    background-repeat: no-repeat;
    background-position: right 10px center;
    background-size: 10px;
}

/* Style options when hovering */
#colorSelect:hover {
    border-color: #470B49;
   
   
}

/* Focus state */
#sizeSelect:focus {
    outline: none;
    border-color: #000;
    background-color:#fff;
}

    </style>

</head>

<body>
<div class="navbar-container" id="navbar-container"></div>
<div id="alert-container"></div>
   
<section class="py-5">
    <div class="container">
        <div class="row gx-5">
            <!-- Product details section -->
            <aside class="col-lg-6">
                <!-- Main product image -->
                <div class="border product1 rounded-4 mb-3 d-flex justify-content-center">
                    <a data-fslightbox="mygalley" class="rounded-4" target="_blank" data-type="image"
                       href="<?= $productImages[0] ?>">
                        <!-- Set the first image as the href -->
                        <img style="max-width: 350px; max-height: 500px; margin: auto;"
                             class="rounded-4 fit main-image" src="<?= $productImages[0] ?>" />
                        <!-- Set the first image as the source -->
                    </a>
                </div>
                <!-- Small image previews -->
                <div class="d-flex justify-content-center">
                    <?php foreach ($productImages as $index => $image): ?>
                        <img src="<?= $image ?>" class="small-image-preview<?= $index === 0 ? ' active' : '' ?>"
                             data-index="<?= $index ?>" alt="Preview Image">
                    <?php endforeach; ?>
                </div>
            </aside>

            <main class="col-lg-6">
                <div class="ps-lg-3">
                    <!-- Product name -->
                    <h4 class="title text-dark"><?= $productname ?></h4>
                    <!-- Product rating, orders, and stock -->
                    <div class="d-flex flex-row my-3">
                        <div class="text-warning mb-1 me-2">
                            <?php
                            $averageRating = 0;
                            $totalReviews = count($reviews);
                            if ($totalReviews > 0) {
                                $totalRating = 0;
                                foreach ($reviews as $review) {
                                    $totalRating += $review['rating'];
                                }
                                $averageRating = $totalRating / $totalReviews;
                            }
                            $stars = intval($averageRating);
                            $halfStar = $averageRating - $stars >= 0.5;
                            for ($i = 0; $i < $stars; $i++) {
                                echo '<i class="fa fa-star"></i>';
                            }
                            if ($halfStar) {
                                echo '<i class="fas fa-star-half-alt"></i>';
                            }
                            ?>
                            <span class="ms-1"><?= number_format($averageRating, 1) ?></span>
                        </div>
                        <span class="text-success ms-2">In stock</span>
                    </div>
                    <div class="mb-3">
                        <span class="h5">₹&nbsp;<?= $productprice ?></span>
                        <span class="text-muted">/-</span>
                    </div>
                    <p><?= $productdescription ?></p>
                    <div class="row">
                        <dt class="col-3">Color</dt>
                        <dd class="col-9">
                            <select class="form-select " id="colorSelect">
                                <?php foreach ($productcolor as $color): ?>
                                    <option value="<?= trim($color) ?>"><?= trim($color) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </dd>
                        <dt class="col-3">Size</dt>
                        <dd class="col-9">
                            <select class="form-select" id="sizeSelect">
                                        <?php foreach ($productsize as $size): ?>
                                            <option value="<?= trim($size) ?>"><?= trim($size) ?></option>
                                        <?php endforeach; ?>
                            </select>
                        </dd>
                        <dt class="col-3">Brand</dt>
                        <dd class="col-9"><?= $productbrand ?></dd>
                    </div>
                    <hr />

                    <div class="row mb-4">
                        <div class="col-md-4 col-6 mb-3">
                            <label class="mb-2 d-block">Quantity</label>
                            <div class="input-group mb-3" style="width: 170px;">
                                <button class="btn btn-white border border-secondary px-3" type="button"
                                        id="button-addon1" data-mdb-ripple-color="dark">
                                    <i class="fas fa-minus"></i>
                                </button>
                                <input type="text" class="form-control text-center border border-secondary"
                                       placeholder="0" aria-label="Example text with button addon"
                                       aria-describedby="button-addon1" required />
                                <button class="btn btn-white border border-secondary px-3" type="button"
                                        id="button-addon2" data-mdb-ripple-color="dark">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-8 col-6 mb-3">
                       
                     
                    </div>
                  
                    <div class="buy-buttons">
                             <a href="#" class="btn icon-link shadow-0 addtocartBtn" id="addtocartBtn" >Add to cart</a>
                            <a href="#" class="btn icon-link shadow-0 buyNowBtn" id="buyNowBtn">Buy Now</a>
                    </div>
                   
                </div>
            </main>

        </div>
    </div>
</section>


    <section class="bg-light border-top py-4">
        <div class="container">
            <div class="row gx-4">
                <div class="col-lg-8 mb-4">
                    


                    <!-- Reviews Section -->
                    <div class="border rounded-2 px-3 py-2 bg-white mt-4">
                        <h5 class="mt-2">Customer Reviews</h5>
                        <div class="review-section">
                            <?php foreach ($reviews as $review): ?>
                            <div class="review-container">
                                <div class="d-flex justify-content-between">
                                    <span><strong><?= htmlspecialchars($review['username']) ?></strong></span>
                                    <span class="text-warning">
                                        <?php
                                        $reviewStars = intval($review['rating']);
                                        for ($i = 0; $i < $reviewStars; $i++) {
                                            echo '<i class="fa fa-star"></i>';
                                        }
                                        ?>
                                    </span>
                                </div>
                                <p><?= htmlspecialchars($review['comment']) ?></p>
                                <p><small>Posted on <?= date('Y-m-d', strtotime($review['created_at'])) ?></small></p>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <button class="btn icon-link1 add-review-button" data-bs-toggle="modal"
                            data-bs-target="#reviewModal">Add Review</button>
                    </div>
                </div>

                <!-- Similar Items Section -->
                <div class="col-lg-4">
                    <div class="px-0 border rounded-2 shadow-0">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">You may also like</h5>
                                <?php
// Fetch three random products from the database
$stmt = $pdo->query("SELECT * FROM products WHERE is_active='0' ORDER BY RAND() LIMIT 3");
$randomProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Render each random product
foreach ($randomProducts as $product) {
    // Split the comma-separated list of image file names into an array
    $imageArray = explode(",", $product['IMAGE']);
    
    // Get the first image file name from the array
    $firstImage = $imageArray[0];

    // Render the product information
?>
                                <div class="d-flex mb-3">
                                    <a href="#" class="me-3">
                                        <img src="<?= $firstImage ?>" style="min-width: 96px; height: 96px;"
                                            class="img-md img-thumbnail" />
                                    </a>
                                    <div class="info">
                                        <a href="#" class="product-link nav-link mb-1"
                                            data-product-id="<?= $product['ID'] ?>">
                                            <?= $product['PRODUCT_NAME'] ?>
                                        </a>
                                        <strong class="text-dark">$<?= $product['PRICE'] ?></strong>
                                    </div>
                                </div>
                                <?php
}
?>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>


    <!-- Review Modal -->
    <div class="modal fade" id="reviewModal" tabindex="-1" aria-labelledby="reviewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="reviewModalLabel">Add Review</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    

                    <form id="reviewForm">
                        <div class="mb-3">
                            <label for="reviewText" class="form-label">Review</label>
                            <textarea class="form-control" id="reviewText" rows="3" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Rating</label>
                            <div class="rating">
                                <input type="radio" name="rating" id="rating5" value="5">
                                <label for="rating5">&#9733;</label>
                                <input type="radio" name="rating" id="rating4" value="4">
                                <label for="rating4">&#9733;</label>
                                <input type="radio" name="rating" id="rating3" value="3">
                                <label for="rating3">&#9733;</label>
                                <input type="radio" name="rating" id="rating2" value="2">
                                <label for="rating2">&#9733;</label>
                                <input type="radio" name="rating" id="rating1" value="1">
                                <label for="rating1">&#9733;</label>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Submit Review</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
   document.addEventListener('DOMContentLoaded', function() {
    const productLinks = document.querySelectorAll('.product-link');

    productLinks.forEach(function(link) {
        link.addEventListener('click', function(event) {
            event.preventDefault();
            const productId = this.dataset.productId;
            window.location.href = `productdet.php?product_id=${productId}`;
        });
    });

    const tabLinks = document.querySelectorAll('.nav-link');

    tabLinks.forEach(function(tabLink) {
        tabLink.addEventListener('click', function(event) {
            event.preventDefault();

            tabLinks.forEach(function(link) {
                link.classList.remove('active');
            });

            this.classList.add('active');

            const targetTabPaneId = this.getAttribute('href');

            const tabPanes = document.querySelectorAll('.tab-pane');
            tabPanes.forEach(function(pane) {
                pane.classList.remove('show', 'active');
            });

            const targetTabPane = document.querySelector(targetTabPaneId);
            targetTabPane.classList.add('show', 'active');
        });
    });

    const decreaseBtn = document.querySelector('#button-addon1');
    const increaseBtn = document.querySelector('#button-addon2');
    const quantityInput = document.querySelector('.form-control');

    decreaseBtn.addEventListener('click', function() {
        let currentValue = parseInt(quantityInput.value);
        if (!isNaN(currentValue) && currentValue > 1) {
            quantityInput.value = currentValue - 1;
            updatePlaceholder(currentValue - 1);
        }
        decreaseBtn.blur();
    });

    increaseBtn.addEventListener('click', function() {
        let currentValue = parseInt(quantityInput.value);
        if (!isNaN(currentValue)) {
            quantityInput.value = currentValue + 1;
            updatePlaceholder(currentValue + 1);
        } else {
            quantityInput.value = 1;
            updatePlaceholder(1);
        }
        increaseBtn.blur();
    });

    function updatePlaceholder(value) {
        if (value === 1) {
            quantityInput.setAttribute('placeholder', '1 item');
        } else {
            quantityInput.setAttribute('placeholder', value + ' items');
        }
    }
   
    const buyNowBtn = document.querySelector('.buyNowBtn');

    buyNowBtn.addEventListener('click', function(event) {
        event.preventDefault();

        const productId = <?= json_encode($productId) ?>;
        const quantity = quantityInput.value;
        const selectedSize = document.getElementById('sizeSelect').value;
        const selectedColor = document.getElementById('colorSelect').value;

        if (quantity) {
            window.location.href = `single_checkout.php?productId=${productId}&quantity=${quantity}&color=${encodeURIComponent(selectedColor)}&size=${encodeURIComponent(selectedSize)}`;
        } else {
            if (!quantity) {
                quantityInput.classList.add('is-invalid');
            } else {
                quantityInput.classList.remove('is-invalid');
            }

          
        }
    });

    const smallImagePreviews = document.querySelectorAll('.small-image-preview');
    const mainImage = document.querySelector('.main-image');

    smallImagePreviews.forEach(function(preview) {
        preview.addEventListener('click', function() {
            smallImagePreviews.forEach(function(prev) {
                prev.classList.remove('active');
            });

            this.classList.add('active');

            mainImage.src = this.src;
        });
    });

      

    const closeButton = document.getElementById('closeButton');

    closeButton.addEventListener('click', function() {
        const reviewModal = new bootstrap.Modal(document.getElementById('reviewModal'));
        reviewModal.hide();
    });

    reviewForm.addEventListener('submit', function(event) {
        event.preventDefault();

        const modalBody = document.querySelector('.modal-body');
        const thankYouMessage = document.createElement('div');
        thankYouMessage.classList.add('alert', 'alert-success');
        thankYouMessage.textContent = 'Thanks for your valuable feedback!';
        modalBody.appendChild(thankYouMessage);

        setTimeout(function() {
            const reviewModal = new bootstrap.Modal(document.getElementById('reviewModal'));
            reviewModal.hide();
        }, 2000);
    });

        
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
});



    </script>

    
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
<script>
      $(document).ready(function() {
    // Fetch the product ID from PHP
    var productId = '<?php echo $productId; ?>';

    $('#addtocartBtn').click(function(e) {
        e.preventDefault();

        // Perform the AJAX request
        $.ajax({
            url: 'addToCart.php',
            type: 'POST',
            data: { productId: productId },
            success: function(response) {
                // Log the response for debugging
                console.log("Response from server:", response);
                console.log("Response type:", typeof response);

                // If the response is a string, parse it as JSON
                if (typeof response === 'string') {
                    response = JSON.parse(response);
                }

                // Handle the response from the server
                if (response.redirect) {
                    window.location.href = response.redirect;
                } else if (response.success) {
                    // Log success message
                    console.log("Product added to cart successfully!");
                    alert("Product added to cart successfully");
                   
                } else if (response.error) {
                    console.log("Error:", response.error);
                    alert(response.error);
                }
            },
            error: function(xhr, status, error) {
                // Handle errors
                console.error("AJAX error:", xhr, status, error);
                window.location.href = "login.php";
            }
        });
    });
});

    </script>
    
    <script>
        document.getElementById('reviewForm').addEventListener('submit', function(event) {
    event.preventDefault();

    const reviewText = document.getElementById('reviewText').value;
    const rating = document.querySelector('input[name="rating"]:checked').value;

    fetch('submit_review.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            productId: <?= json_encode($productId) ?>,
            reviewText: reviewText,
            rating: rating
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
             alert('Thank you for your feedback! Refresh the page to continue' );
            // You can update the UI dynamically instead of refreshing
            const reviewSection = document.querySelector('.review-section');
            const newReview = `
                <div class="review-container">
                    <div class="d-flex justify-content-between">
                        <span><strong>${data.username}</strong></span>
                        <span class="text-warning">
                            ${'&#9733;'.repeat(parseInt(rating))}
                        </span>
                    </div>
                    <p>${data.reviewText}</p>
                    <p><small>Posted on ${new Date().toISOString().split('T')[0]}</small></p>
                </div>
            `;
            reviewSection.innerHTML += newReview;
            document.getElementById('reviewForm').reset();
            $('#reviewModal').modal('hide');
        } else if (data.message === 'User not logged in') {
            window.location.href = 'login.php';
        } else {
            alert('An error occurred: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An unexpected error occurred. Please try again later.');
    });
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