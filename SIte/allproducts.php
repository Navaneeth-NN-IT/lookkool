



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Products</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Slab:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/noUiSlider/15.5.1/nouislider.min.css" />
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/noUiSlider/15.8.1/nouislider.min.js" integrity="sha512-g/feAizmeiVKSwvfW0Xk3ZHZqv5Zs8PEXEBKzL15pM0SevEvoX8eJ4yFWbqakvRj7vtw1Q97bLzEpG2IVWX0Mg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..700;1,400..700&display=swap" rel="stylesheet">
    <style>
        .content {
            margin-top: 30px;
        }
       
        .pagination {
    justify-content: center;
    margin-top: 20px;
}

.page-item.active .page-link {
    background-color: #007bff;
    border-color: #007bff;
    color: #fff;
}

.page-link {
    cursor: pointer;
    transition: background-color 0.2s ease;
}

.page-link:hover {
    background-color: #e9ecef;
}

        .card-img-top {
    width: 100%;
    height: 400px; /* Adjust the height as needed */
    object-fit: cover; /* Ensures the image covers the container without stretching */
}
#priceRangeSlider {
  width: 100%;
  height: 10px; /* Adjust the height as needed */
  margin: 20px 0; /* Optional: Adds some space around the slider */
}
/* For the slider track color */
#priceRangeSlider .noUi-connect {
    background-color: #470B49 !important;
}



body, html {
        height: 100%;
        font-family: "Roboto Slab", serif;
        font-weight: 300;
      }
    .icon-hover:hover {
  border-color: #470B49!important;
  background-color: white !important;
}

.icon-hover:hover i {
  color: #470B49 !important;
}

/* Change the checkbox and radio button primary color */
.form-check-input:checked {
  background-color: #470B49;
  border-color: #470B49;
}

.form-check-input:focus {
  border-color: #470B49;
  box-shadow: 0 0 0 0.25rem rgba(71, 11, 73, 0.25);
}

/* Change buttons with primary class */
.btn-primary {
  background-color: #470B49;
  border-color: #470B49;
}

.btn-primary:hover {
  background-color: #5a0c5e;
  border-color: #5a0c5e;
}

/* Change the accordion toggle button color */
.accordion-button:not(.collapsed) {
  background-color: #470B49;
  color: #fff;
  border-color: #470B49;
}

.accordion-button:not(.collapsed)::after {
  filter: invert(1); /* Change arrow color to white */
}
/* For WebKit browsers (Chrome, Safari, newer versions of Edge) */
input[type="range"]::-webkit-slider-thumb {
  background-color: #470B49;
  border: 2px solid #470B49;
}

/* For Firefox */
input[type="range"]::-moz-range-thumb {
  background-color: #470B49;
  border: 2px solid #470B49;
}

/* For Internet Explorer */
input[type="range"]::-ms-thumb {
  background-color: #470B49;
  border: 2px solid #470B49;
}
/* Change the color of the pagination links */
.pagination .page-link {
  color: #470B49; /* Text color */
  border: 1px solid #470B49; /* Border color */
}

/* Change the background color and text color of the active page */
.pagination .page-item.active .page-link {
  background-color: #470B49; /* Background color */
  border-color: #470B49; /* Border color */
  color: white; /* Text color for active item */
}

/* Change the hover and focus states */
.pagination .page-link:hover,
.pagination .page-link:focus {
  background-color: #f0f0f0; /* Background on hover */
  border-color: #470B49; /* Border color on hover */
  color: #470B49; /* Text color on hover */
}

/* Optional: Disable state styling (e.g., for Previous and Next buttons) */
.pagination .page-item.disabled .page-link {
  color: #cccccc; /* Disabled text color */
  border-color: #e0e0e0; /* Disabled border color */
}

/* Optional: Styling for the Previous and Next buttons */
.pagination .page-item .page-link[aria-label="Previous"]::before,
.pagination .page-item .page-link[aria-label="Next"]::before {
  color: #470B49; /* Arrow color */
}

/* Optional: Customize disabled and focused page link styles */
.pagination .page-item.disabled .page-link,
.pagination .page-item.disabled .page-link:focus,
.pagination .page-item.disabled .page-link:hover {
  background-color: #f9f9f9; /* Disabled background */
  border-color: #dcdcdc; /* Disabled border */
}
.navbar-container{
    width:102%;
    margin-left:-15px;
}


   

        @media (max-width: 768px) {
            .navbar-container{
    width:109%;
    margin-left:-15px;
}
            .card-img-top {
                height: 170px; /* Adjust image height for mobile */
            }

            .card-title {
                font-size: 12px; /* Reduce font size for mobile */
            }

            .card-text {
                font-size: 10px; /* Reduce font size for mobile */
            }
            .card-body .shop{
                font-size:13px;
            }
        }
    </style>
</head>
<body>
<div class="navbar-container" id="navbar-container"></div>

<section class="content">
    <div class="container">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-3">
                <!-- Toggle button -->
                <button class="btn btn-outline-secondary mb-3 w-100 d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                    <span>Show filter</span>
                </button>
                <!-- Collapsible wrapper -->
                <div class="collapse card d-lg-block mb-5" id="navbarSupportedContent">
                    <div class="accordion" id="accordionPanelsStayOpenExample">

                        <!-- Filters Form -->
                        <form method="GET" action="allproducts.php">
                            <!-- Categories Filter -->
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="headingOne">
                                    <button class="accordion-button text-dark bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#panelsStayOpen-collapseOne" aria-expanded="true" aria-controls="panelsStayOpen-collapseOne">
                                        Categories
                                    </button>
                                </h2>
                                <div id="panelsStayOpen-collapseOne" class="accordion-collapse collapse show" aria-labelledby="headingOne">
                                    <div class="accordion-body">
                                        <?php
                                        include('connection.php');
                                        $category_query = "SELECT * FROM categories";
                                        $category_result = $pdo->query($category_query);
                                        while ($category_row = $category_result->fetch(PDO::FETCH_ASSOC)) {
                                            $checked = isset($_GET['category']) && in_array($category_row['category_id'], $_GET['category']) ? 'checked' : '';
                                            echo "<div class='form-check'>
                                                <input class='form-check-input' type='checkbox' name='category[]' value='{$category_row['category_id']}' $checked />
                                                <label class='form-check-label'>{$category_row['category_name']}</label>
                                            </div>";
                                        }
                                        ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Size Filter -->
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="headingTwo">
                                    <button class="accordion-button text-dark bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#panelsStayOpen-collapseTwo" aria-expanded="true" aria-controls="panelsStayOpen-collapseTwo">
                                        Size
                                    </button>
                                </h2>
                                <div id="panelsStayOpen-collapseTwo" class="accordion-collapse collapse show" aria-labelledby="headingTwo">
                                    <div class="accordion-body">
                                        <div>
                                            <?php
                                            $sizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'];
                                            foreach ($sizes as $size) {
                                                $checked = isset($_GET['size']) && in_array($size, $_GET['size']) ? 'checked' : '';
                                                echo "<div class='form-check'>
                                                    <input class='form-check-input' type='checkbox' name='size[]' value='$size' $checked />
                                                    <label class='form-check-label'>$size</label>
                                                </div>";
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Price Filter -->
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="headingThree">
                                    <button class="accordion-button text-dark bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#panelsStayOpen-collapseThree" aria-expanded="true" aria-controls="panelsStayOpen-collapseThree">
                                        Price
                                    </button>
                                </h2>
                                <div id="panelsStayOpen-collapseThree" class="accordion-collapse collapse show" aria-labelledby="headingThree">
                                    <div class="accordion-body">
                                        <div id="priceRangeSlider" class="mb-3"></div>
                                        <div class="row mb-3">
                                            <div class="col-6">
                                                <p class="mb-0">Min</p>
                                                <div class="form-outline">
                                                    <input type="text" id="minPrice" name="minPrice" class="form-control" value="<?php echo isset($_GET['minPrice']) ? htmlspecialchars($_GET['minPrice']) : '0'; ?>" />
                                                    <label class="form-label" for="minPrice">$0</label>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <p class="mb-0">Max</p>
                                                <div class="form-outline">
                                                    <input type="text" id="maxPrice" name="maxPrice" class="form-control" value="<?php echo isset($_GET['maxPrice']) ? htmlspecialchars($_GET['maxPrice']) : '10000'; ?>" />
                                                    <label class="form-label" for="maxPrice">$50000</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Submit Button for All Filters -->
                            <button type="submit" class="btn btn-primary mt-3 w-100">Apply Filters</button>
                        </form>

                    </div>
                </div>
            </div>

            <!-- Product Listing -->
            <div class="col-lg-9">
                <div class="row">
                    <?php
                    include('connection.php');

                    // Build query
                    $query = "SELECT * FROM products WHERE is_active = 0";

                    // Filter by category
                    if (!empty($_GET['category'])) {
                        $categories = implode(',', array_map('intval', $_GET['category']));
                        $query .= " AND category_id IN ($categories)";
                    }

                    // Filter by size
                    if (!empty($_GET['size'])) {
                        $sizeConditions = [];
                        foreach ($_GET['size'] as $size) {
                            // Use FIND_IN_SET to check if the size exists in the comma-separated size column
                            $size = htmlspecialchars($size);  // Sanitize user input
                            $sizeConditions[] = "FIND_IN_SET('$size', size)";
                        }
                        // Combine all size conditions with OR, so any product containing at least one selected size will be displayed
                        $query .= " AND (" . implode(' OR ', $sizeConditions) . ")";
                    }

                    // Filter by price
                    $minPrice = isset($_GET['minPrice']) ? intval($_GET['minPrice']) : 0;
                    $maxPrice = isset($_GET['maxPrice']) ? intval($_GET['maxPrice']) : 10000;
                    $query .= " AND PRICE BETWEEN $minPrice AND $maxPrice";

                    // Execute the query
                    $result = $pdo->query($query);

                    if ($result) {
                        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
                            // Split the images if there are multiple
                            $images = explode(',', $row['IMAGE']);
                            $imagesJson = json_encode($images);

                            echo "<div class='col-6 col-md-4 mb-4'>
                            <div class='card'>
                                <div class='card-img-wrapper' data-images='$imagesJson'>
                                    <img src='{$images[0]}' class='card-img-top' alt='{$row['PRODUCT_NAME']}' data-current-image='0'>
                                </div>
                                <div class='card-body'>
                                    <h5 class='card-title'>{$row['PRODUCT_NAME']}</h5>
                                    <p class='card-text'>\${$row['PRICE']}</p>
                                    <a href='productdet.php?product_id={$row['ID']}' class='btn btn-primary shop'>View Details</a>
                                </div>
                            </div>
                        </div>";
                        }
                    } else {
                        echo "<p>No products found</p>";
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
</section>


<script src="https://kit.fontawesome.com/5dadae7ae0.js" crossorigin="anonymous"></script>
<!-- Include Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Include jQuery (if needed) -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
    const filterIcon = document.getElementById('filterIcon');
    const filterSection = document.getElementById('filterSection');

    filterIcon.addEventListener('click', function() {
        filterSection.classList.toggle('active');
    });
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
    document.addEventListener('DOMContentLoaded', function() {
        var priceSlider = document.getElementById('priceRangeSlider');
        var minPriceInput = document.getElementById('minPrice');
        var maxPriceInput = document.getElementById('maxPrice');

        noUiSlider.create(priceSlider, {
            start: [minPriceInput.value, maxPriceInput.value],
            connect: true,
            range: {
                'min': 0,
                'max': 50000
            },
            step: 1
        });

        priceSlider.noUiSlider.on('update', function(values) {
            minPriceInput.value = Math.round(values[0]);
            maxPriceInput.value = Math.round(values[1]);
        });

        minPriceInput.addEventListener('change', function() {
            priceSlider.noUiSlider.set([this.value, null]);
        });

        maxPriceInput.addEventListener('change', function() {
            priceSlider.noUiSlider.set([null, this.value]);
        });
    });
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Function to toggle images
    function toggleImages(cardImgWrapper) {
        const images = JSON.parse(cardImgWrapper.getAttribute('data-images'));
        const imgElement = cardImgWrapper.querySelector('img');
        let currentIndex = parseInt(imgElement.getAttribute('data-current-image'));

        setInterval(() => {
            currentIndex = (currentIndex + 1) % images.length;
            imgElement.src = images[currentIndex];
            imgElement.setAttribute('data-current-image', currentIndex);
        }, 1300); // 2 seconds
    }

    // Apply to all image containers
    document.querySelectorAll('.card-img-wrapper').forEach(toggleImages);
});
</script>

</body>
</html>

