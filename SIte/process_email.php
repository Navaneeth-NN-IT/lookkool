<?php
session_start();
include('connection.php');
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';



// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $mail = new PHPMailer(true);
    $senderEmail = filter_var($_POST['senderEmail'], FILTER_VALIDATE_EMAIL);
    $recipients = $_POST['recipients'];
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);

    // Validate inputs
    if ($senderEmail && !empty($recipients) && !empty($subject) && !empty($message)) {
        // Instantiate PHPMailer
        $mail->isSMTP();
        $mail->Host       = 'smtp.hostinger.com'; // Set the SMTP server to send through
        $mail->SMTPAuth   = true;
        $mail->Username   = 'support@lookkoolladiesworld.com'; // SMTP username
        $mail->Password   = 'Lookkool@123'; // SMTP password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587; // TCP port to connect to

        // Set From
        $mail->setFrom($senderEmail);

        // Add recipients
        foreach ($recipients as $recipient) {
            $mail->addAddress($recipient);
        }

        // Set email subject
        $mail->Subject = $subject;

        // Set email message
        $mail->isHTML(true); // Set email format to HTML
        $mail->Body = $message;

        // Send email
        if ($mail->send()) {
            echo "Email sent successfully!";
        } else {
            echo "Failed to send email. Error: " . $mail->ErrorInfo;
        }
    } else {
        echo "Please fill in all required fields.";
    }
}
?>
