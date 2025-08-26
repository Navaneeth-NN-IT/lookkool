<?php
session_start();
require 'connection.php';
require 'config.php';
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// --- Security Check 1: User Authentication & Input Validation ---
if (!isset($_SESSION['user_id']) || !isset($_GET['amount']) || !isset($_GET['payment_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$amount_added = filter_input(INPUT_GET, 'amount', FILTER_VALIDATE_FLOAT);
$payment_id = filter_input(INPUT_GET, 'payment_id', FILTER_SANITIZE_STRING);

if (!$amount_added || !$payment_id) {
    header('Location: wallet.php');
    exit;
}

// --- Function Definitions ---
function buildWalletEmailBody($userName, $amount, $paymentId, $newBalance) {
    // (This function is identical to the one in your previous request and is correct)
    $emailBody = "<!DOCTYPE html><html><body style='font-family: Arial, sans-serif; margin: 0; padding: 0; background-color: #f4f4f4;'>";
    $emailBody .= "<table width='100%' border='0' cellpadding='0' cellspacing='0' style='background-color: #f4f4f4;'><tr><td>";
    $emailBody .= "<table align='center' border='0' cellpadding='0' cellspacing='0' width='600' style='background-color: #ffffff; margin: 20px auto; border-collapse: collapse; box-shadow: 0 0 10px rgba(0,0,0,0.1);'>";
    $emailBody .= "<tr><td align='center' style='background-color: #470B49; padding: 20px;'><img src='https://lookkoolladiesworld.com/images1/NewLogo.png' alt='Look Kool Logo' width='150'></td></tr>";
    $emailBody .= "<tr><td style='padding: 30px;'><h1 style='color: #333; font-size: 24px;'>Your Wallet has been Credited!</h1>";
    $emailBody .= "<p style='color: #555; font-size: 16px; line-height: 1.5;'>Hello " . htmlspecialchars($userName) . ",<br>We've successfully added funds to your Lookkool Wallet. Thank you for your transaction.</p><hr style='border: 0; border-top: 1px solid #eee;'>";
    $emailBody .= "<h2 style='font-size: 20px; color: #333;'>Transaction Details</h2>";
    $emailBody .= "<table width='100%' border='0' cellpadding='0' cellspacing='0' style='margin-top: 10px; font-size: 16px;'>";
    $emailBody .= "<tr><td style='padding: 10px; background-color:#f9f9f9;'>Amount Added</td><td align='right' style='padding: 10px; background-color:#f9f9f9; font-weight: bold;'>₹" . number_format($amount, 2) . "</td></tr>";
    $emailBody .= "<tr><td style='padding: 10px;'>Payment ID</td><td align='right' style='padding: 10px;'>" . htmlspecialchars($paymentId) . "</td></tr>";
    $emailBody .= "<tr><td style='padding: 10px;'>Transaction Date</td><td align='right' style='padding: 10px;'>" . date('M d, Y, h:i A') . "</td></tr>";
    $emailBody .= "<tr style='font-weight: bold; font-size: 18px; border-top: 2px solid #ddd;'><td style='padding: 15px 10px;'>New Wallet Balance</td><td align='right' style='padding: 15px 10px;'>₹" . number_format($newBalance, 2) . "</td></tr></table></td></tr>";
    $emailBody .= "<tr><td align='center' style='padding: 20px; font-size: 12px; color: #999; background-color: #f4f4f4;'>&copy; " . date('Y') . " Look Kool. All rights reserved.</td></tr>";
    $emailBody .= "</table></td></tr></table></body></html>";
    return $emailBody;
}

function sendConfirmationEmail($to, $subject, $message) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP(); $mail->Host = SMTP_HOST; $mail->SMTPAuth = true; $mail->Username = SMTP_USERNAME; $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; $mail->Port = SMTP_PORT; $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to); $mail->isHTML(true); $mail->Subject = $subject; $mail->Body = $message; $mail->send();
    } catch (Exception $e) {
        error_log("PHPMailer Error (Wallet): " . $mail->ErrorInfo);
    }
}

// --- Data Fetching and Email Sending ---
try {
    $userQuery = $pdo->prepare("SELECT u.NAME, u.EMAIL, w.balance FROM users u JOIN wallets w ON u.ID = w.user_id WHERE u.ID = :user_id");
    $userQuery->execute([':user_id' => $user_id]);
    $userData = $userQuery->fetch(PDO::FETCH_ASSOC);
    if (!$userData) throw new Exception("Could not retrieve your user details.");

    $subject = "Your Look Kool Wallet has been credited with ₹" . number_format($amount_added, 2);
    $email_body = buildWalletEmailBody($userData['NAME'], $amount_added, $payment_id, $userData['balance']);
    sendConfirmationEmail($userData['EMAIL'], $subject, $email_body);

} catch (Exception $e) {
    echo "<div style='text-align:center; padding: 40px; font-family: sans-serif;'><h2>An Error Occurred</h2><p>" . htmlspecialchars($e->getMessage()) . "</p></div>";
    exit;
}

include 'header.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Top-Up Successful - Look Kool</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <!-- Using your professional confirmation page CSS -->
    <style>
        :root { --primary-color: #470B49; --success-color: #198754; --light-gray: #f8f9fa; --medium-gray: #e9ecef; --text-color: #212529; --border-radius: 8px; --font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; }
        body { background-color: #fff; font-family: var(--font-family); }
        .confirmation-container { max-width: 800px; margin: 40px auto; padding: 20px; }
        .confirmation-header { text-align: center; margin-bottom: 40px; }
        .confirmation-header .icon { width: 70px; height: 70px; background-color: var(--success-color); color: white; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 2.5rem; margin-bottom: 20px; box-shadow: 0 4px 15px rgba(25, 135, 84, 0.4); }
        .confirmation-header h1 { font-weight: 700; color: var(--text-color); }
        .confirmation-header p { font-size: 1.1rem; color: #6c757d; max-width: 600px; margin: 10px auto 0; }
        .card-custom { background-color: #fff; border: 1px solid var(--medium-gray); border-radius: var(--border-radius); box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
        .card-custom .card-header { background-color: var(--light-gray); border-bottom: 1px solid var(--medium-gray); font-weight: 600; font-size: 1.1rem; padding: 1rem 1.25rem; }
        .card-custom .card-body { padding: 1.25rem; }
        .details-list .detail-item { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid var(--medium-gray); }
        .details-list .detail-item:last-child { border-bottom: none; }
        .details-list .total-row { font-size: 1.25rem; font-weight: 700; border-top: 2px solid var(--medium-gray); padding-top: 15px; margin-top: 5px; color: var(--primary-color); }
        .action-buttons { text-align: center; margin-top: 40px; display: flex; justify-content: center; gap: 15px; }
        .btn-custom { padding: 10px 25px; font-weight: 600; border-radius: var(--border-radius); text-decoration: none; transition: all 0.2s ease-in-out; border: 2px solid var(--primary-color); display: inline-block; }
        .btn-custom-primary { background-color: var(--primary-color); color: white; }
        .btn-custom-primary:hover { background-color: #350836; border-color: #350836; color: white; transform: translateY(-2px); }
        .btn-custom-secondary { background-color: transparent; color: var(--primary-color); }
        .btn-custom-secondary:hover { background-color: var(--primary-color); color: white; transform: translateY(-2px); }
        @media (max-width: 576px) { .action-buttons { flex-direction: column; } }
    </style>
</head>
<body>

<div class="confirmation-container">
    <div class="confirmation-header">
        <div class="icon"><i class="bi bi-check-lg"></i></div>
        <h1>Top-Up Successful!</h1>
        <p>Hello <strong><?= htmlspecialchars($userData['NAME']) ?></strong>, we've successfully credited your Lookkool Wallet. A confirmation email is on its way.</p>
    </div>

    <div class="card-custom">
        <div class="card-header">Transaction Summary</div>
        <div class="card-body">
            <div class="details-list">
                <div class="detail-item"><span>Amount Credited</span><span style="color: var(--success-color); font-weight: 600;">+ ₹<?= number_format($amount_added, 2) ?></span></div>
                <div class="detail-item"><span>Payment ID</span><span><?= htmlspecialchars($payment_id) ?></span></div>
                <div class="detail-item"><span>Transaction Date</span><span><?= date('M d, Y') ?></span></div>
                <div class="detail-item total-row"><span>New Wallet Balance</span><span>₹<?= number_format($userData['balance'], 2) ?></span></div>
            </div>
        </div>
    </div>

    <div class="action-buttons">
        <a href="wallet.php" class="btn-custom btn-custom-secondary">Go to My Wallet</a>
        <a href="index.php" class="btn-custom btn-custom-primary">Continue Shopping</a>
    </div>
</div>

</body>
</html>