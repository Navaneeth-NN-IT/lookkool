$(document).ready(function () {
    const productData = $('#productData');
    const images = JSON.parse(productData.data('images'));
    const variants = JSON.parse(productData.data('variants'));
    const productId = productData.data('product-id');

    const mainImage = $('#mainImage');
    const stockStatus = $('#stockStatus');
    let selectedColor = null;
    let selectedSize = null;

    function updateStockStatus() {
        if (!selectedColor || !selectedSize) {
            return;
        }

        $.ajax({
            url: 'getStockStatus.php',
            method: 'GET',
            data: {
                product_id: productId,
                color: selectedColor,
                size: selectedSize
            },
            success: function(response) {
                const data = JSON.parse(response);
                if (data.error) {
                    console.error("Error fetching stock status:", data.error);
                    return;
                }

                const stockCount = data.stock_count;
                if (stockCount > 0) {
                    stockStatus.text(`In Stock (${stockCount} available)`).css("color", "green");
                } else {
                    stockStatus.text("Out of Stock").css("color", "red");
                }
            },
            error: function() {
                stockStatus.text("Error checking stock status").css("color", "red");
            }
        });
    }

    $('#colorContainer .color-circle').on('click', function () {
        $('#colorContainer .color-circle').removeClass('active');
        $(this).addClass('active');
        selectedColor = $(this).data('color');
        updateStockStatus();

        if (images[selectedColor] && images[selectedColor][0]) {
            mainImage.attr('src', images[selectedColor][0]);
        }
    });

    $('#sizeContainer .size-box').on('click', function () {
        $('#sizeContainer .size-box').removeClass('active');
        $(this).addClass('active');
        selectedSize = $(this).data('size');
        updateStockStatus();
    });

    const firstColor = $('#colorContainer .color-circle').first();
    const firstSize = $('#sizeContainer .size-box').first();
    
    if (firstColor.length > 0) {
        firstColor.click();
    }
    
    if (firstSize.length > 0) {
        firstSize.click();
    }

    $('#addToCart, #buyNow').on('click', function () {
        if (!selectedColor || !selectedSize) {
            alert("Please select a color and size.");
            return;
        }

        const variant = variants.find(v => v.color === selectedColor && v.size === selectedSize);

        if (!variant || variant.stock_count <= 0) {
            alert("Selected variant is out of stock.");
            return;
        }

        const action = $(this).attr('id') === 'addToCart' ? 'Add to Cart' : 'Buy Now';
        alert(`${action} clicked for ${selectedColor} - ${selectedSize}`);
    });

    $('.thumbnail-img').on('click', function () {
        const selectedThumbnail = $(this).attr('src');
        mainImage.attr('src', selectedThumbnail);
    });

    let quantity = 1;

    function updateQuantityDisplay() {
        $('#quantityDisplay').text(quantity);
    }

    $('#increaseQuantity').on('click', function () {
        quantity++;
        updateQuantityDisplay();
    });

    $('#decreaseQuantity').on('click', function () {
        if (quantity > 1) {
            quantity--;
            updateQuantityDisplay();
        }
    });

    updateQuantityDisplay();

    setInterval(function() {
        updateStockStatus();
    }, 1000);
});
