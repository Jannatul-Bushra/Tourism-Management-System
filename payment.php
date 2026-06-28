<?php
session_start();
error_reporting(0);
include('includes/config.php');
if(strlen($_SESSION['login'])==0)
{   
    header('location:index.php');
}
$bid = intval($_GET['bkid']);

// --- Fetch Booking & Package Details for Price Calculation ---
$sql = "SELECT tbltourpackages.PackagePrice, tbltourpackages.PackageDurationDays, 
               tblbooking.FromDate, tblbooking.ToDate 
        FROM tblbooking 
        JOIN tbltourpackages ON tbltourpackages.PackageId = tblbooking.PackageId 
        WHERE tblbooking.BookingId = :bid AND tblbooking.status = 0"; // status=0 ensures only pending bookings are paid
$query = $dbh->prepare($sql);
$query->bindParam(':bid', $bid, PDO::PARAM_INT);
$query->execute();
$result = $query->fetch(PDO::FETCH_OBJ);

$amount_to_pay = 0;
if($result) {
    $base_price = (float)$result->PackagePrice;
    $duration = (int)$result->PackageDurationDays;
    
    if ($duration > 0) {
        // FIXED DURATION package (Price is the total package price)
        $amount_to_pay = $base_price;
    } else {
        // PER-NIGHT (Flexible) package (Calculate price based on nights)
        $date1 = new DateTime($result->FromDate);
        $date2 = new DateTime($result->ToDate);
        $interval = $date1->diff($date2);
        $nights = $interval->days; // Difference in days is the number of nights
        
        $amount_to_pay = $nights * $base_price;
    }
} else {
    // If no result or status is not 0 (already paid/cancelled)
    // You should add a message to the user in the HTML body here.
}
// -------------------------------------------------
// -------------------------------------------------
?>
<!DOCTYPE HTML>
<html>
<head>
<title>TMS | Payment</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="css/bootstrap.css" rel='stylesheet' type='text/css' />
<link href="css/style.css" rel='stylesheet' type='text/css' />
<link href="css/font-awesome.css" rel="stylesheet">
<script src="js/jquery-1.12.0.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<style>
    .payment-box { padding: 20px; border: 1px solid #ddd; margin-top: 20px; }
    .gateway-img { width: 100px; cursor: pointer; border: 2px solid transparent; margin: 5px;}
    .gateway-img:hover, .selected-gateway { border: 2px solid #34ad00; }
    .hide-fields { display: none; }
</style>
</head>
<body>
<?php include('includes/header.php');?>

<div class="banner-3">
    <div class="container">
        <h1>Payment Gateway</h1>
    </div>
</div>

<div class="container">
    <div class="payment-box">
        <h3>Select Payment Method</h3>
        <h4 style="color: #34ad00;">Amount to Pay: BDT. <?php echo htmlentities($amount_to_pay); ?></h4> 
        <hr>
        <form action="send_otp.php" method="post">
            <input type="hidden" name="booking_id" value="<?php echo $bid; ?>">
            <input type="hidden" name="amount" value="<?php echo $amount_to_pay; ?>"> <div class="row text-center">
                <div class="col-md-3">
                    <img src="https://upload.wikimedia.org/wikipedia/bn/thumb/a/a8/%E0%A6%AC%E0%A6%BF%E0%A6%95%E0%A6%BE%E0%A6%B6%E0%A7%87%E0%A6%B0_%E0%A6%B2%E0%A7%8B%E0%A6%97%E0%A7%8B.svg/1280px-%E0%A6%AC%E0%A6%BF%E0%A6%95%E0%A6%BE%E0%A6%B6%E0%A7%87%E0%A6%B0_%E0%A6%B2%E0%A7%8B%E0%A6%97%E0%A7%8B.svg.png" class="gateway-img" onclick="selectMethod('bKash')">
                    <p>bKash</p>
                </div>
                <div class="col-md-3">
                    <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/4/45/Rocket_mobile_banking_logo.svg/375px-Rocket_mobile_banking_logo.svg.png" class="gateway-img" onclick="selectMethod('Rocket')">
                    <p>Rocket</p>
                </div>
                <div class="col-md-3">
                    <img src="https://download.logo.wine/logo/Nagad/Nagad-Logo.wine.png" class="gateway-img" onclick="selectMethod('Nagad')">
                    <p>Nagad</p>
                </div>
                <div class="col-md-3">
                    <img src="https://cdn-icons-png.flaticon.com/512/179/179457.png" class="gateway-img" onclick="selectMethod('Card')">
                    <p>Credit/Debit Card</p>
                </div>
            </div>

            <input type="hidden" id="payment_method" name="payment_method" required>

            <div id="mobile_banking_fields" class="hide-fields">
                <h4>Enter <span id="method_name"></span> Details</h4>
                <div class="form-group">
                    <label>Mobile Number</label>
                    <input type="text" name="mobile_number" class="form-control" placeholder="01XXXXXXXXX">
                </div>
            </div>

            <div id="card_fields" class="hide-fields">
                <h4>Enter Card Details</h4>
                <div class="form-group">
                    <label>Card Number</label>
                    <input type="text" name="card_number" class="form-control" placeholder="XXXX-XXXX-XXXX-XXXX">
                </div>
                <div class="form-group">
                    <label>Bank Name</label>
                    <input type="text" name="bank_name" class="form-control" placeholder="Ex: City Bank, BRAC Bank">
                </div>
            </div>

            <div class="form-group" style="margin-top:20px;">
                <button type="submit" name="request_otp" class="btn btn-success btn-lg">Proceed & Get OTP</button>
            </div>
        </form>
    </div>
</div>

<?php include('includes/footer.php');?>

<script>
    function selectMethod(method) {
        document.getElementById('payment_method').value = method;
        
        // Visual Selection Logic
        var images = document.getElementsByClassName('gateway-img');
        for(var i=0; i<images.length; i++) { images[i].classList.remove('selected-gateway'); }
        event.target.classList.add('selected-gateway');

        // Toggle Fields
        if (method === 'Card') {
            document.getElementById('card_fields').style.display = 'block';
            document.getElementById('mobile_banking_fields').style.display = 'none';
        } else {
            document.getElementById('card_fields').style.display = 'none';
            document.getElementById('mobile_banking_fields').style.display = 'block';
            document.getElementById('method_name').innerText = method;
        }
    }
</script>
</body>
</html>