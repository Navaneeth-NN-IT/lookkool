<?php

session_start();

if (isset($_POST['razorpay_payment_id'], $_POST['razorpay_order_id'], $_POST['razorpay_signature'])) {
    $_SESSION['razorpay_payment_id'] = $_POST['razorpay_payment_id'];
    $_SESSION['razorpay_order_id'] = $_POST['razorpay_order_id'];
    $_SESSION['razorpay_signature'] = $_POST['razorpay_signature'];
    echo 'Success';
} else {
    echo 'Error: Missing payment details';
}
?>
