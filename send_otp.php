<?php
session_start();
include('includes/config.php');

if(isset($_POST['request_otp'])) {
    $email = $_SESSION['login'];
    $booking_id = $_POST['booking_id'];
    $payment_method = $_POST['payment_method'];
    $amount = $_POST['amount']; // <--- CAPTURE THE AMOUNT

    // Generate Random 6 Digit OTP
    $otp = rand(100000, 999999);
    
    // Store data in session to verify later
    $_SESSION['payment_verification'] = [
        'otp' => $otp,
        'booking_id' => $booking_id,
        'payment_method' => $payment_method,
        'amount' => $amount // <--- STORE THE AMOUNT
    ];

    // Send Email Logic
    $to = $email;
    $subject = "Payment OTP Verification - TMS";
    $message = "Hello, \n\nYour OTP for payment verification is: " . $otp . "\n\nDo not share this with anyone.\n\nThank You,\nTMS Team";
    $headers = "From: no-reply@tms.com";

    if(mail($to, $subject, $message, $headers)) {
        echo "<script>alert('OTP sent to your email: $email'); window.location='verify_otp.php';</script>";
    } else {
        // For testing purposes on localhost if mail fails, we alert the OTP directly
        echo "<script>alert('Simulated Email: Your OTP is $otp'); window.location='verify_otp.php';</script>";
    }
} else {
    header('location:index.php');
}
?>