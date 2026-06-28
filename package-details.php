<?php
session_start();
error_reporting(0);
include('includes/config.php');

if(isset($_POST['submit2']))
{
    $pid=intval($_GET['pkgid']);
    $useremail=$_SESSION['login'];
    $fromdate = $_POST['fromdate'];
    $todate = isset($_POST['todate']) ? $_POST['todate'] : ''; // ToDate might not be submitted for offer packages
    $comment = $_POST['comment'];
    $status = 0;
    
    // 1. Fetch Package Details (including the new duration column)
    $sql_pkg = "SELECT PackageDurationDays FROM tbltourpackages WHERE PackageId=:pid";
    $query_pkg = $dbh->prepare($sql_pkg);
    $query_pkg->bindParam(':pid', $pid, PDO::PARAM_STR);
    $query_pkg->execute();
    $result_pkg = $query_pkg->fetch(PDO::FETCH_OBJ);
    
    $duration = isset($result_pkg->PackageDurationDays) ? (int)$result_pkg->PackageDurationDays : 0;
    $is_offer = $duration > 0;
    
    $booking_error = '';

    // --- GLOBAL VALIDATION: No Past Dates ---
    $today = date('Y-m-d');
    if ($fromdate < $today) {
        $booking_error .= "Booking failed: The 'From Date' cannot be in the past.<br>";
    }

    $todate_final = $todate;
    
    if ($is_offer) {
        // --- FIXED DURATION (OFFER) LOGIC ---
        // Calculate ToDate: Check-out is 12 PM, so add (Duration - 1) days to FromDate for overnight stays, 
        // but if we want the booking to cover the full duration including the final day, we add Duration - 1. 
        // If 3 days/2 nights, FromDate (Day 1) to (Day 3). So we add 2 days.
        $days_to_add = $duration - 1; 
        $todate_final = date('Y-m-d', strtotime("+$days_to_add days", strtotime($fromdate)));
        
    } else {
        // --- VARIABLE DURATION (NO OFFER) LOGIC ---
        // 1. Ensure To Date is not before From Date
        if (!$todate_final || $todate_final < $fromdate) {
            $booking_error .= "Booking failed: The 'To Date' cannot be before the 'From Date'.<br>";
        }
    }
    
    // --- FINAL BOOKING EXECUTION ---
    if ($booking_error) {
        $error = $booking_error;
    } else {
        $sql="INSERT INTO tblbooking(PackageId,UserEmail,FromDate,ToDate,Comment,status) VALUES(:pid,:useremail,:fromdate,:todate,:comment,:status)";
        $query = $dbh->prepare($sql);
        $query->bindParam(':pid',$pid,PDO::PARAM_STR);
        $query->bindParam(':useremail',$useremail,PDO::PARAM_STR);
        $query->bindParam(':fromdate',$fromdate,PDO::PARAM_STR);
        $query->bindParam(':todate',$todate_final,PDO::PARAM_STR); // Use the final calculated/validated ToDate
        $query->bindParam(':comment',$comment,PDO::PARAM_STR);
        $query->bindParam(':status',$status,PDO::PARAM_STR);
        $query->execute();
        $lastInsertId = $dbh->lastInsertId();
        
        if($lastInsertId)
        {
            $msg="Booked Successfully. Check-in: " . date('d-m-Y', strtotime($fromdate)) . " to Check-out: " . date('d-m-Y', strtotime($todate_final));
            // Redirect to payment.php with the Booking ID
            echo "<script type='text/javascript'> document.location = 'payment.php?bkid=$lastInsertId'; </script>";
        }
        else 
        {
            $error="Something went wrong. Please try again";
        }
    }
}
?>
<!DOCTYPE HTML>
<html>
<head>
<title>Tour Package Details</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<script type="applijewelleryion/x-javascript"> addEventListener("load", function() { setTimeout(hideURLbar, 0); }, false); function hideURLbar(){ window.scrollTo(0,1); } </script>
<link href="css/bootstrap.css" rel='stylesheet' type='text/css' />
<link href="css/style.css" rel='stylesheet' type='text/css' />
<link href='//fonts.googleapis.com/css?family=Open+Sans:400,700,600' rel='stylesheet' type='text/css'>
<link href='//fonts.googleapis.com/css?family=Roboto+Condensed:400,700,300' rel='stylesheet' type='text/css'>
<link href='//fonts.googleapis.com/css?family=Oswald' rel='stylesheet' type='text/css'>
<link href="css/font-awesome.css" rel="stylesheet">
<script src="js/jquery-1.12.0.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<link href="css/animate.css" rel="stylesheet" type="text/css" media="all">
<script src="js/wow.min.js"></script>

<link rel="stylesheet" href="css/jquery-ui.css" />
    <script>
         new WOW().init();
    </script>
<script src="js/jquery-ui.js"></script>
                    <script>
                        $(function() {
                        $( "#datepicker,#datepicker1" ).datepicker();
                        });
                    </script>
      <style>
        .errorWrap {
    padding: 10px;
    margin: 0 0 20px 0;
    background: #fff;
    border-left: 4px solid #dd3d36;
    -webkit-box-shadow: 0 1px 1px 0 rgba(0,0,0,.1);
    box-shadow: 0 1px 1px 0 rgba(0,0,0,.1);
}
.succWrap{
    padding: 10px;
    margin: 0 0 20px 0;
    background: #fff;
    border-left: 4px solid #5cb85c;
    -webkit-box-shadow: 0 1px 1px 0 rgba(0,0,0,.1);
    box-shadow: 0 1px 1px 0 rgba(0,0,0,.1);
}
        </style>                
</head>
<body>
<?php include('includes/header.php');?>
<div class="banner-3">
    <div class="container">
        <h1 class="wow zoomIn animated animated" data-wow-delay=".5s" style="visibility: visible; animation-delay: 0.5s; animation-name: zoomIn;"> Tour Package Details</h1>
    </div>
</div>
<div class="selectroom">
    <div class="container"> 
          <?php if($error){?><div class="errorWrap"><strong>ERROR</strong>:<?php echo htmlentities($error); ?> </div><?php } 
                else if($msg){?><div class="succWrap"><strong>SUCCESS</strong>:<?php echo htmlentities($msg); ?> </div><?php }?>
<?php 
$pid=intval($_GET['pkgid']);
$sql = "SELECT PackageName, PackageType, PackageLocation, PackagePrice, PackageFetures, PackageDetails, PackageImage, PackageDurationDays from tbltourpackages where PackageId=:pid";
$query = $dbh->prepare($sql);
$query -> bindParam(':pid', $pid, PDO::PARAM_STR);
$query->execute();
$results=$query->fetchAll(PDO::FETCH_OBJ);
$cnt=1;
if($query->rowCount() > 0)
{
foreach($results as $result)
{   ?>

<form name="book" method="post">
        <div class="selectroom_top">
            <div class="col-md-4 selectroom_left wow fadeInLeft animated" data-wow-delay=".5s">
                <img src="admin/pacakgeimages/<?php echo htmlentities($result->PackageImage);?>" class="img-responsive" alt="">
            </div>
            <div class="col-md-8 selectroom_right wow fadeInRight animated" data-wow-delay=".5s">
                <h2><?php echo htmlentities($result->PackageName);?></h2>
                <p class="dow">#PKG-<?php echo htmlentities($result->PackageId);?></p>
                <p><b>Package Type :</b> <?php echo htmlentities($result->PackageType);?></p>
                <p><b>Package Location :</b> <?php echo htmlentities($result->PackageLocation);?></p>
    <p><b>Features</b> <?php echo htmlentities($result->PackageFetures);?></p>

<?php 
// Define variables for use in HTML and JavaScript
$fixedDuration = (int)$result->PackageDurationDays; 
$isOfferPackage = $fixedDuration > 0;
?>

<input type="hidden" id="packageDuration" value="<?php echo $fixedDuration; ?>">
<input type="hidden" id="packagePrice" value="<?php echo htmlentities($result->PackagePrice); ?>">

<div class="ban-bottom">
    <div class="bnr-right">
        <label class="inputLabel">From Date (Check-in)</label>
        <input class="date" id="datepicker2" type="date" name="fromdate" required="" min="<?php echo date('Y-m-d'); ?>">
    </div>
    
    <div class="bnr-right" id="toDateContainer" style="<?php echo $isOfferPackage ? 'display: none;' : ''; ?>">
        <label class="inputLabel">To Date (Check-out)</label>
        <input class="date" id="datepicker3" type="date" name="todate" <?php echo $isOfferPackage ? '' : 'required'; ?>>
    </div>
</div>

<div class="clearfix"></div>

<div class="grand" style="margin-top: 20px;">
    <p>Booking Information</p>
    <h3 id="calculatedPrice">
        <?php if($isOfferPackage) { ?>
            Offer Price: BDT. <?php echo htmlentities($result->PackagePrice);?> for <?php echo $fixedDuration;?> Days / <?php echo $fixedDuration - 1;?> Nights
        <?php } else { ?>
            No Offer: BDT. <?php echo htmlentities($result->PackagePrice);?> Per Night. Select dates to calculate total.
        <?php } ?>
    </h3>
</div>
        <h3>Package Details</h3>
                <p style="padding-top: 1%"><?php echo htmlentities($result->PackageDetails);?> </p> 
                <div class="clearfix"></div>
        </div>
        <div class="selectroom_top">
            <h2>Travels</h2>
            <div class="selectroom-info animated wow fadeInUp animated" data-wow-duration="1200ms" data-wow-delay="500ms" style="visibility: visible; animation-duration: 1200ms; animation-delay: 500ms; animation-name: fadeInUp; margin-top: -70px">
                <ul>
                
                    <li class="spe">
                        <label class="inputLabel">Comment</label>
                        <input class="special" type="text" name="comment" required="">
                    </li>
                    <?php if($_SESSION['login'])
                    {?>
                        <li class="spe" align="center">
                    <button type="submit" name="submit2" class="btn-primary btn">Book</button>
                        </li>
                        <?php } else {?>
                            <li class="sigi" align="center" style="margin-top: 1%">
                            <a href="#" data-toggle="modal" data-target="#myModal4" class="btn-primary btn" > Book</a></li>
                            <?php } ?>
                    <div class="clearfix"></div>
                </ul>
            </div>
            
        </div>
        </form>
<?php }} ?>


    </div>
</div>
<?php include('includes/footer.php');?>
<?php include('includes/signup.php');?>       
<?php include('includes/signin.php');?>       
<?php include('includes/write-us.php');?>


<script>
    document.addEventListener('DOMContentLoaded', (event) => {
        const fromDateInput = document.getElementById('datepicker2');
        const toDateInput = document.getElementById('datepicker3');
        const priceDisplay = document.getElementById('calculatedPrice');
        
        // Get data passed from PHP hidden fields
        const fixedDuration = parseInt(document.getElementById('packageDuration').value) || 0;
        const packagePrice = parseFloat(document.getElementById('packagePrice').value);
        const isOfferPackage = fixedDuration > 0;

        // --- Core Date/Price Logic ---
        function calculateDurationAndPrice() {
            const fromDateVal = fromDateInput.value;
            
            if (!fromDateVal) {
                // Reset to default message if from date is cleared
                if (isOfferPackage) {
                    priceDisplay.innerHTML = `Offer Price: BDT. ${packagePrice} for ${fixedDuration} Days / ${fixedDuration - 1} Nights`;
                } else {
                    priceDisplay.innerHTML = `No Offer: BDT. ${packagePrice} Per Night. Select dates to calculate total.`;
                }
                return;
            }

            if (isOfferPackage) {
                // *** OFFER PACKAGE LOGIC (Fixed Duration) ***
                const bookingDays = fixedDuration;
                const bookingNights = fixedDuration - 1;
                
                // Calculate To Date for display
                const checkOutDate = new Date(fromDateVal);
                checkOutDate.setDate(checkOutDate.getDate() + bookingDays - 1);
                
                priceDisplay.innerHTML = `
                    Offer: **${bookingDays} days / ${bookingNights} nights**.<br>
                    Check-out: ${checkOutDate.toLocaleDateString('en-GB')}.<br>
                    Total Price: **BDT ${packagePrice}**
                `;
                
            } else {
                // *** NO OFFER (VARIABLE DURATION / PER NIGHT) LOGIC ***
                const toDateVal = toDateInput.value;

                // 1. Set minimum date for 'To Date' (must be >= From Date)
                if (fromDateVal) {
                    toDateInput.setAttribute('min', fromDateVal);
                }

                if (fromDateVal && toDateVal) {
                    const date1 = new Date(fromDateVal);
                    const date2 = new Date(toDateVal);
                    
                    if (date2 < date1) {
                        // Display error if client-side validation fails
                        priceDisplay.innerHTML = '<span style="color: red; font-weight: bold;">Error: Check-out date cannot be before Check-in date.</span>';
                        return;
                    }
                    
                    // Calculate night difference (days between dates)
                    const timeDiff = date2.getTime() - date1.getTime();
                    const nightDiff = Math.ceil(timeDiff / (1000 * 3600 * 24)); 
                    const dayDiff = nightDiff + 1;

                    // Calculate total price 
                    const totalPrice = nightDiff * packagePrice;

                    // Update display
                    priceDisplay.innerHTML = `
                        Your booking: **${dayDiff} days / ${nightDiff} nights**.<br>
                        Check-in: ${date1.toLocaleDateString('en-GB')} | Check-out: ${date2.toLocaleDateString('en-GB')}.<br>
                        Total Price: **BDT ${totalPrice}**
                    `;

                } else {
                    priceDisplay.innerHTML = `No Offer: BDT. ${packagePrice} Per Night. Select dates to calculate total.`;
                }
            }
        }

        // Attach listeners to update display on date change
        fromDateInput.addEventListener('change', calculateDurationAndPrice);
        toDateInput.addEventListener('change', calculateDurationAndPrice);
        
        // Initial call to display the default info
        calculateDurationAndPrice();
    });
</script>





<script>
function validateRegistrationForm() {
    // These variable names match the 'name' attributes in signup.php form (fname, email, password)
    var name = document.forms["signup"]["fname"].value;
    var email = document.forms["signup"]["email"].value;
    var password = document.forms["signup"]["password"].value;
    
    // Regex Definitions
    // Must contain letters and spaces only
    var nameRegex = /^[a-zA-Z\s]+$/;
    
    // Must be exactly 8 chars, contain at least one letter, and one number
    var passwordRegex = /^(?=.*[A-Za-z])(?=.*\d).{8}$/; 

    // Standard email format check
    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/; 

    // 1. Validate Name (Variable Base)
    if (!nameRegex.test(name)) {
        alert("Error: Full Name must contain only letters and spaces.");
        document.forms["signup"]["fname"].focus();
        return false;
    }
    
    // 2. Validate Password (8 chars, letter, and number)
    if (!passwordRegex.test(password)) {
        alert("Error: Password must be exactly 8 characters long and must contain both letters and numbers.");
        document.forms["signup"]["password"].focus();
        return false;
    }
    
    // 3. Validate Email (Client-side format check)
    if (!emailRegex.test(email)) {
        alert("Error: Please enter a valid email address (e.g., user@domain.com).");
        document.forms["signup"]["email"].focus();
        return false;
    }

    return true;
}
</script>
</body>
</html>