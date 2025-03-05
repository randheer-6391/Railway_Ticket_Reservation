<?php 
include('DBConnection.php'); 

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register'])) {
    $uname = trim($_POST['username']);
    $pass1 = trim($_POST['password1']);
    $pass2 = trim($_POST['password2']);
    $secque = trim($_POST['secque']);
    $secans = trim($_POST['secans']);
    $fname = trim($_POST['fname']);
    $mname = trim($_POST['mname']);
    $lname = trim($_POST['lname']);
    $gender = isset($_POST['gender']) ? trim($_POST['gender']) : '';
    $dob = trim($_POST['dob']);
    $email = trim($_POST['email']);
    $phno = trim($_POST['phno']);

    $errors = []; // Initialize errors array
    $field_errors = []; // For specific field errors

    // Check required fields
    if (empty($uname)) {
        $field_errors['username'] = "Username is required.";
    }
    
    if (empty($pass1)) {
        $field_errors['password1'] = "Password is required.";
    } elseif (!preg_match("/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/", $pass1)) {
        $field_errors['password1'] = "Password must contain at least one uppercase letter, one lowercase letter, one digit, one special character, and be at least 8 characters long.";
    }
    
    if (empty($pass2)) {
        $field_errors['password2'] = "Please confirm your password.";
    } elseif ($pass1 !== $pass2) {
        $field_errors['password2'] = "Passwords do not match.";
    }
    
    if (empty($secque) || $secque === "default") {
        $field_errors['secque'] = "Please select a security question.";
    }
    
    if (empty($secans)) {
        $field_errors['secans'] = "Security answer is required.";
    }
    
    if (empty($fname)) {
        $field_errors['fname'] = "First name is required.";
    } elseif (!preg_match("/^[a-zA-Z ]*$/", $fname)) {
        $field_errors['fname'] = "First name can only contain letters and spaces.";
    }
    
    if (!empty($mname) && !preg_match("/^[a-zA-Z ]*$/", $mname)) {
        $field_errors['mname'] = "Middle name can only contain letters and spaces.";
    }
    
    if (empty($lname)) {
        $field_errors['lname'] = "Last name is required.";
    } elseif (!preg_match("/^[a-zA-Z ]*$/", $lname)) {
        $field_errors['lname'] = "Last name can only contain letters and spaces.";
    }
    
    if (empty($gender)) {
        $field_errors['gender'] = "Please select your gender.";
    }
    
    if (empty($dob)) {
        $field_errors['dob'] = "Date of birth is required.";
    } else {
        // Date of birth validation (user must be at least 18 years old)
        $dobDate = DateTime::createFromFormat('Y-m-d', $dob);
        $currentDate = new DateTime();
        $age = $currentDate->diff($dobDate)->y;

        if ($age < 18) {
            $field_errors['dob'] = "You must be at least 18 years old to register.";
        }
    }
    
    if (empty($email)) {
        $field_errors['email'] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $field_errors['email'] = "Invalid email format.";
    }
    
    if (empty($phno)) {
        $field_errors['phno'] = "Phone number is required.";
    } elseif (!preg_match("/^[0-9]{10}$/", $phno)) {
        $field_errors['phno'] = "Phone number must be exactly 10 digits.";
    }

    // If no field errors, proceed with registration
    if (empty($field_errors)) {
        // Check if username exists
        $stmt = $conn->prepare("SELECT * FROM user WHERE username = ?");
        $stmt->bind_param("s", $uname);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $field_errors['username'] = "Username is already registered";
        } else {
            // Secure password hashing
            $hashed_pass = password_hash($pass1, PASSWORD_BCRYPT);
            $hashed_secans = password_hash($secans, PASSWORD_BCRYPT);

            // Insert data securely
            $stmt = $conn->prepare("INSERT INTO user 
                (username, password, first_name, middle_name, last_name, gender, date_of_birth, email, mobile_number, security_question, security_answare) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            $stmt->bind_param("sssssssssss", $uname, $hashed_pass, $fname, $mname, $lname, $gender, $dob, $email, $phno, $secque, $hashed_secans);

            if ($stmt->execute()) {
                $success_message = "Registration successful! Now, you can book your journey.";
            } else {
                $errors[] = "Registration failed. Please try again.";
            }
        }
    }
}
?>


<!doctype html>
<html lang="en">
<head>
	<title>IR</title>
	<!-- Required meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <link rel="icon" type="icon/png" href="asset/img/logo/rail_icon.png">

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="asset/css/bootstrap.min.css">

    <!-- :start of optional css-->

    <!-- font-awesome for icon -->
    <link rel="stylesheet" href="asset/font-awesome/css/all.min.css">

    <!-- animation css -->
    <link rel="stylesheet" href="asset/css/animate.css">

    <!-- hover css animations -->
    <link rel="stylesheet" href="asset/css/hover-min.css">

    <!-- custom css -->
    <link rel="stylesheet" type="text/css" href="asset/css/custom.css">


    <!-- :end of optional css -->


    <!-- Optional JavaScript -->
    <!-- jQuery first, then Popper.js, then Bootstrap JS -->
    <script src="asset/js/jquery-3.4.1.slim.min.js"></script>
    <script src="asset/js/popper.min.js"></script>
    <script src="asset/js/bootstrap.min.js"></script>
    <script src="asset/js/validation.js"></script>

    <style>
        .container{
            /*padding-top: 40px;*/
        }
        .text-main h5, .text-main{
            font-size: 16px;
            font-weight: bold;
            color: #333;
            font-family: serif;
        }
        .error {
            color: red;
            font-size: 12px;
            display: block;
            margin-top: 5px;
        }
        .success-message {
            color: green;
            font-weight: bold;
            padding: 10px;
            margin: 10px 0;
            background-color: #dff0d8;
            border: 1px solid #d6e9c6;
            border-radius: 4px;
        }
    </style>

</head>
<body>

	<!-- header navbar -->
    <?php include('header.html') ?>

   <!-- light background color -->
<form action="" name="regForm" id="regForm" method="post" class="bg-light">

    <!-- container -->
    <div class="container">
        <div class="row">
            
            <!-- title individual registration -->
    <!-- 1st row start -->
            <div class="col-12">
                <div class="text-blue mt-5 mb-4">
                    <h2>Individual Registration</h2>
                </div>
                <hr> <!-- horizontal line -->
            </div> <!-- 1st row ends -->

            <div class="col-12">
               <div class="text-dark">
                    <h6>Please use a vaild E-Mail and mobile number in registration</h6>
                </div>
                <hr>     
            </div>

            <?php if (isset($success_message)): ?>
            <div class="col-12">
                <div class="success-message text-center">
                    <?php echo $success_message; ?>
                </div>
            </div>
            <?php endif; ?>

    <!--  2nd row start -->
            <!-- username -->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="text-main text-center">
                    <h5>Username<span class="text-red text-strong">&nbsp;*&nbsp;</span>:</h5>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-md-3 ">
                <div class="text-main input-group">
                    <input class="form-control" type="text" id="uname" name="username" value="<?php echo isset($uname) ? htmlspecialchars($uname) : ''; ?>">
                </div>
                <!-- error code -->
                <span id="er_uname" class="error"><?php echo isset($field_errors['username']) ? $field_errors['username'] : ''; ?></span>
            </div> <!-- username ends -->

            <!-- password -->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="text-main text-center">
                    <h5>Password<span class="text-red text-strong">&nbsp;*&nbsp;</span>:</h5>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-md-3">
                <div class="text-main input-group">
                    <input class="form-control" type="password" id="pass1" name="password1">
                </div>
                <!-- er_pass1 code -->
                <span id="er_pass1" class="error"><?php echo isset($field_errors['password1']) ? $field_errors['password1'] : ''; ?></span>
            </div> <!-- password ends --> 
    <!-- 2nd row ends -->


    <!-- Horizontal row -->
            <div class="col-12"><hr></div>


    <!-- 3rd row  -->
            <!-- Confirm password -->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="text-main text-center">
                    <h5>Confirm Password<span class="text-red text-strong">&nbsp;*&nbsp;</span>:</h5>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-md-3">
                <div class="text-main input-group">
                    <input class="form-control" type="password" id="pass2" name="password2">
                </div>
                <!-- er_pass2 code -->
                <span id="er_pass2" class="error"><?php echo isset($field_errors['password2']) ? $field_errors['password2'] : ''; ?></span>
            </div> <!-- password ends --> 

    <!--3rd row ends -->
            

    <!-- Horizontal row -->
            <div class="col-12"><hr></div>


    <!-- 4th row -->
            <!-- security question -->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="text-main text-center">
                    <h5>Security Question<span class="text-red text-strong">&nbsp;*&nbsp;</span>:</h5>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-md-3 ">
                <div class="text-main input-group">
                    <select class="custom-select" id="secQue" name="secque">
                        <option class="" value="default">Select Security Question</option>
                        <option class="" value="1" <?php echo (isset($secque) && $secque == '1') ? 'selected' : ''; ?>>first mobile no</option>
                        <option class="" value="2" <?php echo (isset($secque) && $secque == '2') ? 'selected' : ''; ?>>your pet name</option>
                        <option class="" value="3" <?php echo (isset($secque) && $secque == '3') ? 'selected' : ''; ?>>your nick name</option>
                        <option class="" value="4" <?php echo (isset($secque) && $secque == '4') ? 'selected' : ''; ?>>your favourite teacher name</option>
                    </select>
                </div>
                <!-- er_secque code -->
                <span id="er_secque" class="error"><?php echo isset($field_errors['secque']) ? $field_errors['secque'] : ''; ?></span>
            </div> <!-- security question ends -->

            <!-- security answare -->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="text-main text-center">
                    <h5>Security Answare<span class="text-red text-strong">&nbsp;*&nbsp;</span>:</h5>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-md-3">
                <div class="text-main input-group">
                    <input class="form-control" type="text" id="secAns" name="secans" value="<?php echo isset($secans) ? htmlspecialchars($secans) : ''; ?>">
                </div>
                <!-- er_secans code -->
                <span id="er_secans" class="error"><?php echo isset($field_errors['secans']) ? $field_errors['secans'] : ''; ?></span>
            </div> <!-- security answare ends --> 
    <!-- 4th row ends -->


    <!-- Horizontal row -->
            <div class="col-12"><hr></div>

    <!--5th row  -->
            <!-- alert personal details -->
            <div class="col-12 alert alert-primary text-bold">Personal Details</div>
            <!-- name field -->
            <div class="col-12 col-sm-3 col-md-3">
                <div class="text-main text-center">
                    <h5>Name<span class="text-red text-strong">&nbsp;*&nbsp;</span>:</h5>
                </div>
            </div><!-- name ends  -->

            <!-- input field of names -->
            <div class="col-12 col-sm-3 col-md-3 ">
                <div class="text-main input-group">
                    <input type="text" id="fn" name="fname" value="<?php echo isset($fname) ? htmlspecialchars($fname) : ''; ?>" placeholder="First Name" class="form-control">
                </div>
                <span id="fname-error" class="error"><?php echo isset($field_errors['fname']) ? $field_errors['fname'] : ''; ?></span>
            </div> 

            <div class="col-12 col-sm-3 col-md-3 ">
                <div class="text-main input-group">
                    <input type="text" id="mn" name="mname" value="<?php echo isset($mname) ? htmlspecialchars($mname) : ''; ?>" placeholder="Middle Name" class="form-control">
                </div>
                <span id="mname-error" class="error"><?php echo isset($field_errors['mname']) ? $field_errors['mname'] : ''; ?></span>
            </div> 

            <div class="col-12 col-sm-3 col-md-3 ">
                <div class="text-main input-group">
                    <input type="text" id="ln" name="lname" value="<?php echo isset($lname) ? htmlspecialchars($lname) : ''; ?>" placeholder="Last Name" class="form-control">
                </div>
                <span id="lname-error" class="error"><?php echo isset($field_errors['lname']) ? $field_errors['lname'] : ''; ?></span>
            </div>  <!-- input field ends -->
    <!-- 5th row ends -->

    <!-- Horizontal row -->
            <div class="col-12"><hr></div>

    <!-- 6th row start -->
            <!-- Gender -->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="text-main text-center">
                    <h5>Gender<span class="text-red text-strong">&nbsp;*&nbsp;</span>:</h5>
                </div>
            </div>

            <!-- male -->
            <div class="col-6 col-sm-2">
                <div class="text-main input-group">
                    <input class="" type="radio" name="gender" value="M" <?php echo (isset($gender) && $gender == 'M') ? 'checked' : ''; ?>>
                    <span class="text-main">&nbsp;&nbsp;Male</span>
                </div>
            </div>

            <!-- female -->
            <div class="col-6 col-sm-2">
                <div class="text-main input-group">
                    <input class="" type="radio" name="gender" value="F" <?php echo (isset($gender) && $gender == 'F') ? 'checked' : ''; ?>>
                    <span class="text-main">&nbsp;&nbsp;Female</span>
                </div>
            </div>
            <div class="col-12 col-sm-4">
                <div class="text-main input-group">
                    <input class="" type="radio" name="gender" value="O" <?php echo (isset($gender) && $gender == 'O') ? 'checked' : ''; ?>>
                    <span class="text-main">&nbsp;&nbsp;Other</span>
                </div>
            </div>
            <!-- input field ends -->
            
            <!-- error code -->
            <div class="col-12">
                <span id="er_gender" class="error"><?php echo isset($field_errors['gender']) ? $field_errors['gender'] : ''; ?></span>
            </div>

    <!-- 6th row ends -->

    <!-- Horizontal row -->
            <div class="col-12"><hr></div>

    <!-- 7th row -->
             <!-- DOB -->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="text-main text-center">
                    <h5>Date Of Birth<span class="text-red text-strong">&nbsp;*&nbsp;</span>:</h5>
                </div>
            </div>

            <!-- input tag -->
            <div class="col-12 col-sm-3">
                <div class="text-main input-group">
                    <input class="form-control" type="date" id="dob" name="dob" value="<?php echo isset($dob) ? htmlspecialchars($dob) : ''; ?>">
                </div>
                <!-- error code -->
                <span id="er_dob" class="error"><?php echo isset($field_errors['dob']) ? $field_errors['dob'] : ''; ?></span>
            </div>
    <!-- 7th row ends -->

    <!-- Horizontal row -->
            <div class="col-12"><hr></div>

    <!-- 8th row -->
            <!-- email -->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="text-main text-center">
                    <h5>Email<span class="text-red text-strong">&nbsp;*&nbsp;</span>:</h5>
                </div>
            </div>

            <!-- email input-->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="text-main input-group">
                    <input class="form-control" type="email" id="email" name="email" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
                </div>
                <!-- error code -->
                <span id="er_email" class="error"><?php echo isset($field_errors['email']) ? $field_errors['email'] : ''; ?></span>
            </div>

            <!-- phone number -->
            <div class="col-12 col-sm-6 col-md-3">
                <div class="text-main text-center">
                    <h5>Mobile No<span class="text-red text-strong">&nbsp;*&nbsp;</span>:</h5>
                </div>
            </div>

            <!-- number input -->
            <div class="col-12 col-sm-6 col-md-3">
                <!-- 91 label -->
                <div class="text-main input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text alert-dark text-dark">+91</span>
                    </div>
                    <input class="form-control" type="text" id="phno" name="phno" value="<?php echo isset($phno) ? htmlspecialchars($phno) : ''; ?>">
                </div>
                <!-- error code -->
                <span id="er_phno" class="error"><?php echo isset($field_errors['phno']) ? $field_errors['phno'] : ''; ?></span>
            </div>
    <!-- 8th row ends -->

    
    <!-- Horizontal row -->
            <div class="col-12"><hr></div>
            <div class="col-12"><hr></div>

    <!-- 9th row  -->
            <!-- register button -->
            <div class="col-12">
                <div class="text-main text-center">
                    <input class="btn btn-success" type="submit" name="register" value="Register">
                    <input class="btn btn-success" type="reset" name="cancel" value="Reset">
                </div>
            </div>

    <!-- 9th row ends -->

        </div> <!-- row ends -->
    </div> <!-- container ends -->
    <br>
    <br>
</form> <!-- main div ends -->





    <!-- Footer -->
    <?php include('footer.html') ?>
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                // Real-time validation for all fields
                
                // Username validation
                document.getElementById("uname").addEventListener("input", function() {
                    let uname = this.value.trim();
                    let errorSpan = document.getElementById("er_uname");
                    
                    if (uname === "") {
                        errorSpan.textContent = "Username is required.";
                    } else if (uname.length < 3) {
                        errorSpan.textContent = "Username must be at least 3 characters.";
                    } else {
                        errorSpan.textContent = "";
                    }
                });
                
                // Password validation
                document.getElementById("pass1").addEventListener("input", function() {
                    let pass1 = this.value.trim();
                    let errorSpan = document.getElementById("er_pass1");
                    
                    if (pass1 === "") {
                        errorSpan.textContent = "Password is required.";
                    } else if (!/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/.test(pass1)) {
                        errorSpan.textContent = "Password must have at least 8 characters, 1 uppercase, 1 lowercase, 1 number, and 1 special character.";
                    } else {
                        errorSpan.textContent = "";
                    }
                    
                    // Also check confirm password if it has a value
                    let pass2 = document.getElementById("pass2").value.trim();
                    let errorSpan2 = document.getElementById("er_pass2");
                    
                    if (pass2 !== "" && pass1 !== pass2) {
                        errorSpan2.textContent = "Passwords do not match.";
                    } else if (pass2 !== "") {
                        errorSpan2.textContent = "";
                    }
                });
                
                // Confirm password validation
                document.getElementById("pass2").addEventListener("input", function() {
                    let pass2 = this.value.trim();
                    let pass1 = document.getElementById("pass1").value.trim();
                    let errorSpan = document.getElementById("er_pass2");
                    
                    if (pass2 === "") {
                        errorSpan.textContent = "Please confirm your password.";
                    } else if (pass1 !== pass2) {
                        errorSpan.textContent = "Passwords do not match.";
                    } else {
                        errorSpan.textContent = "";
                    }
                });
                
                // Security question validation
                document.getElementById("secQue").addEventListener("change", function() {
                    let secQue = this.value;
                    let errorSpan = document.getElementById("er_secque");
                    
                    if (secQue === "default") {
                        errorSpan.textContent = "Please select a security question.";
                    } else {
                        errorSpan.textContent = "";
                    }
                });
                
                // Security answer validation
                document.getElementById("secAns").addEventListener("input", function() {
                    let secAns = this.value.trim();
                    let errorSpan = document.getElementById("er_secans");
                    
                    if (secAns === "") {
                        errorSpan.textContent = "Security answer is required.";
                    } else {
                        errorSpan.textContent = "";
                    }
                });
                
                // First name validation
                document.getElementById("fn").addEventListener("input", function() {
                    validateName('fn', 'fname-error');
                });
                
                // Middle name validation
                document.getElementById("mn").addEventListener("input", function() {
                    validateName('mn', 'mname-error');
                });
                
                // Last name validation
                document.getElementById("ln").addEventListener("input", function() {
                    validateName('ln', 'lname-error');
                });
                
                // Gender validation
                document.querySelectorAll('input[name="gender"]').forEach(function(radio) {
                    radio.addEventListener("change", function() {
                        document.getElementById("er_gender").textContent = "";
                    });
                });
                
                // Date of birth validation
                document.getElementById("dob").addEventListener("change", function() {
                    let dob = this.value;
                    let errorSpan = document.getElementById("er_dob");
                    
                    if (dob === "") {
                        errorSpan.textContent = "Date of birth is required.";
                    } else {
                        // Check if user is at least 18 years old
                        let dobDate = new Date(dob);
                        let currentDate = new Date();
                        let age = currentDate.getFullYear() - dobDate.getFullYear();
                        
                        // Adjust age if birthday hasn't occurred yet this year
                        if (currentDate.getMonth() < dobDate.getMonth() || 
                            (currentDate.getMonth() === dobDate.getMonth() && currentDate.getDate() < dobDate.getDate())) {
                            age--;
                        }
                        
                        if (age < 18) {
                            errorSpan.textContent = "You must be at least 18 years old to register.";
                        } else {
                            errorSpan.textContent = "";
                        }
                    }
                });
                
                // Email validation
                document.getElementById("email").addEventListener("input", function() {
                    let email = this.value.trim();
                    let errorSpan = document.getElementById("er_email");
                    
                    if (email === "") {
                        errorSpan.textContent = "Email is required.";
                    } else if (!/^\S+@\S+\.\S+$/.test(email)) {
                        errorSpan.textContent = "Invalid email format.";
                    } else {
                        errorSpan.textContent = "";
                    }
                });
                
                // Phone number validation
                document.getElementById("phno").addEventListener("input", function() {
                    let phno = this.value.trim();
                    let errorSpan = document.getElementById("er_phno");
                    
                    if (phno === "") {
                        errorSpan.textContent = "Phone number is required.";
                    } else if (!/^\d{10}$/.test(phno)) {
                        errorSpan.textContent = "Phone number must be exactly 10 digits.";
                    } else {
                        errorSpan.textContent = "";
                    }
                });
                
                // Name validation function
                function validateName(fieldId, errorId) {
                    let nameInput = document.getElementById(fieldId);
                    let errorSpan = document.getElementById(errorId);
                    let nameRegex = /^[a-zA-Z ]+$/;
                    
                    if (nameInput.value.trim() === "") {
                        errorSpan.textContent = "This field is required.";
                    } else if (!nameRegex.test(nameInput.value)) {
                        errorSpan.textContent = "Only letters are allowed.";
                    } else {
                        errorSpan.textContent = ""; // Clear error if valid
                    }
                }
                
                // Form submission validation
                document.getElementById("regForm").addEventListener("submit", function(event) {
                    let isValid = true;
                    
                    // Trigger validation for all fields
                    document.getElementById("uname").dispatchEvent(new Event('input'));
                    document.getElementById("pass1").dispatchEvent(new Event('input'));
                    document.getElementById("pass2").dispatchEvent(new Event('input'));
                    document.getElementById("secQue").dispatchEvent(new Event('change'));
                    document.getElementById("secAns").dispatchEvent(new Event('input'));
                    validateName('fn', 'fname-error');
                    validateName('mn', 'mname-error');
                    validateName('ln', 'lname-error');
                    document.getElementById("dob").dispatchEvent(new Event('change'));
                    document.getElementById("email").dispatchEvent(new Event('input'));
                    document.getElementById("phno").dispatchEvent(new Event('input'));
                    
                    // Check gender
                    let gender = document.querySelector('input[name="gender"]:checked');
                    if (!gender) {
                        document.getElementById("er_gender").textContent = "Please select your gender.";
                        isValid = false;
                    }
                    
                    // Check if any error exists before submitting
                    let errors = document.querySelectorAll('.error');
                    for (let error of errors) {
                        if (error.textContent !== "") {
                            isValid = false;
                            break;
                        }
                    }
                    
                    if (!isValid) {
                        event.preventDefault(); // Prevent form submission if validation fails
                    }
                });
            });
        </script>
	
</body>
</html>

