<?php
session_start();
include('includes/config.php');

// Initialize the $error variable to prevent "Undefined variable $error" Warning (Fix for previous issue)
$error = null; 

if(!isset($_SESSION['payment_verification'])) {
    header('location:index.php');
}

if(isset($_POST['pay_now'])) {
    $user_otp = $_POST['otp_code'];
    $user_pin = $_POST['pin_code'];
    
    $generated_otp = $_SESSION['payment_verification']['otp'];
    $booking_id = $_SESSION['payment_verification']['booking_id'];
    $payment_method = $_SESSION['payment_verification']['payment_method'];
    $amount = $_SESSION['payment_verification']['amount']; // <--- RETRIEVE THE AMOUNT

    if($user_otp == $generated_otp) {
        // 1. Insert into Payment Table
        $transaction_id = strtoupper(uniqid($payment_method)); 

        $sql_pay = "INSERT INTO tblpayment(BookingId, PaymentType, TransactionNo, PaymentAmount) VALUES(:bid, :ptype, :txn, :amt)";
        $query_pay = $dbh->prepare($sql_pay);
        $query_pay->bindParam(':bid', $booking_id, PDO::PARAM_STR);
        $query_pay->bindParam(':ptype', $payment_method, PDO::PARAM_STR);
        $query_pay->bindParam(':txn', $transaction_id, PDO::PARAM_STR);
        $query_pay->bindParam(':amt', $amount, PDO::PARAM_STR); // <--- BIND THE ACTUAL AMOUNT
        $query_pay->execute();

        // 2. Update Booking Status to Confirmed (1)
        $sql_update = "UPDATE tblbooking SET status=1 WHERE BookingId=:bid";
        $query_update = $dbh->prepare($sql_update);
        $query_update->bindParam(':bid', $booking_id, PDO::PARAM_STR);
        $query_update->execute();

        // Clear Session
        unset($_SESSION['payment_verification']);

        echo "<script>alert('Payment Successful! Transaction ID: $transaction_id. Amount Paid: $amount BDT.'); window.location='tour-history.php';</script>";
    } else {
        $error = "Invalid OTP. Please try again.";
    }
}
?>
<!DOCTYPE HTML>
<html>
<head>
<title>TMS | Verify Payment</title>
<link href="css/bootstrap.css" rel='stylesheet' type='text/css' />
<link href="css/style.css" rel='stylesheet' type='text/css' />
<script src="js/jquery-1.12.0.min.js"></script>
<script src="js/bootstrap.min.js"></script>
</head>
<body>
<?php include('includes/header.php');?>
<div class="banner-3">
    <div class="container">
        <h1>Verify Payment</h1>
    </div>
</div>
<div class="container">
    <div class="col-md-6 col-md-offset-3" style="margin-top: 50px; border: 1px solid #ddd; padding: 20px;">
        <h3>Enter Verification Details</h3>
        <?php if($error){?><div class="alert alert-danger"><?php echo htmlentities($error); ?> </div><?php } ?> 
        
        <form method="post">
            <div class="form-group">
                <label>OTP Code (Sent to Email)</label>
                <input type="text" name="otp_code" class="form-control" required placeholder="Enter 6-digit OTP">
            </div>
            <div class="form-group">
                <label>Wallet/Card PIN</label>
                <input type="password" name="pin_code" class="form-control" required placeholder="Enter PIN to confirm">
            </div>
            <button type="submit" name="pay_now" class="btn btn-primary btn-block">Verify & Pay</button>
        </form>
    </div>
</div>
<?php include('includes/footer.php');?>
</body>
</html>