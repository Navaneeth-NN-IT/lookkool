// wallet_scripts.js
$(document).ready(function() {

    // Tab functionality
    $('.tab-link').on('click', function() {
        let tabId = $(this).data('tab');
        $('.tab-link').removeClass('active');
        $(this).addClass('active');
        $('.tab-content').removeClass('active');
        $('#' + tabId).addClass('active');
    });

    // --- AJAX FORM SUBMISSIONS ---

    // 1. Redeem Gift Coupon
    $('#redeemCouponForm').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        const code = $('#gift_code').val();

        if (!code) {
            showModal('error', 'Error', 'Please enter a gift coupon code.');
            return;
        }

        $.ajax({
            type: 'POST',
            url: 'wallet_actions.php',
            data: {
                action: 'redeem_coupon',
                gift_code: code
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showModal('success', 'Success!', response.message);
                    updateWalletBalance(response.newBalance);
                    reloadTransactionHistory();
                    form[0].reset();
                } else {
                    showModal('error', 'Redeem Failed', response.message);
                }
            },
            error: function() {
                showModal('error', 'Error', 'Could not connect to the server.');
            }
        });
    });
    
    // 2. Buy Gift Coupon
    $('#buyGiftCouponForm').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);

        $.ajax({
            type: 'POST',
            url: 'wallet_actions.php',
            data: {
                action: 'buy_gift_coupon',
                amount: $('#gift-amount').val(),
                recipient_email: $('#recipient-email').val()
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showModal('success', 'Gift Sent!', `${response.message}<br>Code: <strong>${response.giftCode}</strong>`);
                    updateWalletBalance(response.newBalance);
                    reloadTransactionHistory();
                    form[0].reset();
                } else {
                    showModal('error', 'Purchase Failed', response.message);
                }
            },
            error: function() {
                 showModal('error', 'Error', 'An unexpected server error occurred.');
            }
        });
    });

    // 3. Send Money to User
    $('#sendMoneyForm').on('submit', function(e) {
        e.preventDefault();
        const form = $(this);
        
        // This is a placeholder as the backend logic can be complex.
        // The AJAX structure is ready for when you implement the logic.
        showModal('error', 'Coming Soon', 'User-to-user transfers are currently in development.');
        
        /*
        // REAL IMPLEMENTATION WOULD LOOK LIKE THIS:
        $.ajax({
            type: 'POST',
            url: 'wallet_actions.php',
            data: {
                action: 'send_money',
                recipient: $('#recipient-identifier').val(),
                amount: $('#send-amount').val()
            },
            dataType: 'json',
            success: function(response) {
                 if (response.success) {
                    showModal('success', 'Money Sent!', response.message);
                    updateWalletBalance(response.newBalance);
                    reloadTransactionHistory();
                    form[0].reset();
                } else {
                    showModal('error', 'Transfer Failed', response.message);
                }
            },
            error: function() { showModal('error', 'Error', 'Server connection failed.'); }
        });
        */
    });


    // --- MODAL & UI FUNCTIONS ---

    function showModal(type, title, message) {
        $('#modalIcon').removeClass('success error').addClass(type);
        $('#modalIcon').html(type === 'success' ? '&#10003;' : '&#10007;');
        $('#modalTitle').text(title);
        $('#modalMessage').html(message);
        $('.modal').css('display', 'flex');
    }

    $('#modalClose').on('click', function() {
        $('.modal').fadeOut();
    });
    
    function updateWalletBalance(newBalance) {
        const balanceElement = $('#balanceAmount');
        balanceElement.fadeOut(200, function() {
            $(this).text('₹' + parseFloat(newBalance).toFixed(2)).fadeIn(200);
        });
    }
    
    function reloadTransactionHistory() {
        $('#transactionList').load('wallet.php #transactionList > *');
    }
});