<?php 
include('DBConnection.php'); 
session_start();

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

    $field_errors = [];

    if ($pass1 !== $pass2) {
        $field_errors['password2'] = "Passwords do not match.";
    }

    if (empty($field_errors)) {

        $stmt = $conn->prepare("SELECT * FROM user WHERE username = ?");
        $stmt->bind_param("s", $uname);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $field_errors['username'] = "Username already exists.";
        } else {

            $hashed_pass = password_hash($pass1, PASSWORD_BCRYPT);
            $hashed_secans = password_hash($secans, PASSWORD_BCRYPT);

            $stmt = $conn->prepare("INSERT INTO user 
                (username,password,first_name,middle_name,last_name,gender,date_of_birth,email,mobile_number,security_question,security_answare)
                VALUES (?,?,?,?,?,?,?,?,?,?,?)");

            $stmt->bind_param("sssssssssss",$uname,$hashed_pass,$fname,$mname,$lname,$gender,$dob,$email,$phno,$secque,$hashed_secans);

            if ($stmt->execute()) {
                $success_message = "Registration successful! You can now login.";
            } else {
                $field_errors['general'] = "Registration failed.";
            }
        }
    }
}
?>

<!doctype html>
<html lang="en">
<head>
<title>Indian Railways - Register</title>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<link rel="stylesheet" href="asset/css/bootstrap.min.css">
<link rel="stylesheet" href="asset/font-awesome/css/all.min.css">

<style>
body{
    background-color:#000;
}

.bg-img{
    background: linear-gradient(rgba(0,0,0,0.8), rgba(0,0,0,0.8)),
    url('asset/img/7.jpg');
    background-size: cover;
    background-position: center;
    min-height: 100vh;
    padding:50px 0;
}

.register-card{
    background:#fff;
    padding:40px;
    border-radius:12px;
    box-shadow:0px 15px 40px rgba(0,0,0,0.6);
}

.title{
    font-size:28px;
    font-weight:bold;
    color:#003366;
}

.btn-main{
    background:#003366;
    color:#fff;
    font-weight:bold;
}

.btn-main:hover{
    background:#001f3f;
}

.error{
    color:red;
    font-size:13px;
}

.success{
    color:green;
    font-weight:bold;
}
</style>
</head>

<body>

<?php include('navbar1.html'); ?>

<div class="container-fluid bg-img">
<div class="row justify-content-center">
<div class="col-md-8">

<div class="register-card">

<div class="text-center mb-4">
<img src="asset/img/logo/rail_icon.png" width="60"><br><br>
<span class="title">User Registration</span>
</div>

<?php if(isset($success_message)){ ?>
<div class="success text-center mb-3"><?php echo $success_message; ?></div>
<?php } ?>

<?php if(isset($field_errors['general'])){ ?>
<div class="error text-center mb-3"><?php echo $field_errors['general']; ?></div>
<?php } ?>

<form method="post">

<div class="row">

<div class="col-md-6 mb-3">
<input type="text" name="username" class="form-control" placeholder="Username" required>
<span class="error"><?php echo $field_errors['username'] ?? ''; ?></span>
</div>

<div class="col-md-6 mb-3">
<input type="email" name="email" class="form-control" placeholder="Email" required>
</div>

<div class="col-md-6 mb-3">
<input type="password" name="password1" class="form-control" placeholder="Password" required>
</div>

<div class="col-md-6 mb-3">
<input type="password" name="password2" class="form-control" placeholder="Confirm Password" required>
<span class="error"><?php echo $field_errors['password2'] ?? ''; ?></span>
</div>

<div class="col-md-4 mb-3">
<input type="text" name="fname" class="form-control" placeholder="First Name" required>
</div>

<div class="col-md-4 mb-3">
<input type="text" name="mname" class="form-control" placeholder="Middle Name">
</div>

<div class="col-md-4 mb-3">
<input type="text" name="lname" class="form-control" placeholder="Last Name" required>
</div>

<div class="col-md-4 mb-3">
<select name="gender" class="form-control" required>
<option value="">Select Gender</option>
<option value="M">Male</option>
<option value="F">Female</option>
<option value="O">Other</option>
</select>
</div>

<div class="col-md-4 mb-3">
<input type="date" name="dob" class="form-control" required>
</div>

<div class="col-md-4 mb-3">
<input type="text" name="phno" class="form-control" placeholder="Mobile Number" required>
</div>

<div class="col-md-6 mb-3">
<select name="secque" class="form-control" required>
<option value="">Security Question</option>
<option value="1">First Mobile Number</option>
<option value="2">Pet Name</option>
<option value="3">Nick Name</option>
<option value="4">Favourite Teacher</option>
</select>
</div>

<div class="col-md-6 mb-3">
<input type="text" name="secans" class="form-control" placeholder="Security Answer" required>
</div>

<div class="col-12 text-center mt-3">
<button type="submit" name="register" class="btn btn-main px-5">Register</button>
<a href="login.php" class="btn btn-secondary px-4">Login</a>
</div>

</div>
</form>

</div>
</div>
</div>
</div>

<?php include('footer.html'); ?>

</body>
</html>