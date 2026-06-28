<?php
error_reporting(0);

if(isset($_POST['submit']))
{
    // --- START PHP SERVER-SIDE VALIDATION ---
    $fname=trim($_POST['fname']);
    $mnumber=$_POST['mobilenumber'];
    $email=$_POST['email'];
    $password=$_POST['password']; // Get raw password for validation

    $validation_error = '';

    // 1. Validate Full Name (Letters and spaces only - variable base)
    if (!preg_match('/^[a-zA-Z\s]+$/', $fname)) {
        $validation_error .= "Full Name must contain only letters and spaces.<br>";
    }

    // 2. Validate Email (Proper Format)
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $validation_error .= "Invalid Email Format. Please use a proper email (e.g., user@domain.com).<br>";
    }

    // 3. Validate Password (Exactly 8 chars, 1 letter, 1 number - variable and value)
    // Regex: ^(?=.*[A-Za-z])(?=.*\d).{8}$
    if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8}$/', $password)) {
        $validation_error .= "Password must be exactly 8 characters long and must contain both letters and numbers.<br>";
    }

    if ($validation_error) {
        // Handle validation failure
        $_SESSION['msg'] = "Registration Failed: " . $validation_error;
        header('location:thankyou.php');
        exit();
    }
    // --- END PHP SERVER-SIDE VALIDATION ---

    // If validation passes, proceed with hashing and insertion
    $hashed_password=md5($password); 
    $sql="INSERT INTO  tblusers(FullName,MobileNumber,EmailId,Password) VALUES(:fname,:mnumber,:email,:hashed_password)";
    $query = $dbh->prepare($sql);
    $query->bindParam(':fname',$fname,PDO::PARAM_STR);
    $query->bindParam(':mnumber',$mnumber,PDO::PARAM_STR);
    $query->bindParam(':email',$email,PDO::PARAM_STR);
    $query->bindParam(':hashed_password',$hashed_password,PDO::PARAM_STR);
    $query->execute();
    $lastInsertId = $dbh->lastInsertId();
    if($lastInsertId)
    {
    $_SESSION['msg']="You are Scuccessfully registered. Now you can login ";
    header('location:thankyou.php');
    }
    else 
    {
    $_SESSION['msg']="Something went wrong. Please try again.";
    header('location:thankyou.php');
    }
}
?>
<script>
function checkAvailability() {

$("#loaderIcon").show();
jQuery.ajax({
url: "check_availability.php",
data:'emailid='+$("#email").val(),
type: "POST",
success:function(data){
$("#user-availability-status").html(data);
$("#loaderIcon").hide();
},
error:function (){}
});
}
</script>

<div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
				<div class="modal-dialog" role="document">
					<div class="modal-content">
						<div class="modal-header">
							<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>						
						</div>
							<section>
								<div class="modal-body modal-spa">
									<div class="login-grids">
										<div class="login">
										
											<div class="login-right">
												<form name="signup" method="post" onsubmit="return validateRegistrationForm();">
													<h3>Create your account </h3>
					

				<input type="text" value="" placeholder="Full Name" name="fname" autocomplete="off" required="">
				<input type="text" value="" placeholder="Mobile number" maxlength="11" name="mobilenumber" autocomplete="off" required="">
		<input type="text" value="" placeholder="Email id" name="email" id="email" onBlur="checkAvailability()" autocomplete="off"  required="">	
		 <span id="user-availability-status" style="font-size:12px;"></span> 
	<input type="password" value="" placeholder="Password" name="password" required="">	
													<input type="submit" name="submit" id="submit" value="CREATE ACCOUNT">
												</form>
											</div>
												<div class="clearfix"></div>								
										</div>
											<p>By logging in you agree to our <a href="page.php?type=terms">Terms and Conditions</a> and <a href="page.php?type=privacy">Privacy Policy</a></p>
									</div>
								</div>
							</section>
					</div>
				</div>
			</div>