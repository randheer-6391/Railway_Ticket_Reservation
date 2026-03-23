<?php 
session_start();
include('DBConnection.php');

if(isset($_POST['logbtn'])) {

    $uname = $_POST['username'];
    $pass  = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM user WHERE username = ?");
    $stmt->bind_param("s", $uname);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result->num_rows > 0){
        $user = $result->fetch_assoc();

        if(password_verify($pass, $user['password'])) {
            $_SESSION["uname"] = $uname;
            header("location: index.php?success=1");
            exit;
        } else {
            $er_invalid = "Invalid username or password";
        }
    } else {
        $er_invalid = "Invalid username or password";
    }
}
?>

<!doctype html>
<html lang="en">
<head>
    <title>Indian Railways - Login</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="icon" type="image/png" href="asset/img/logo/rail_icon.png">

    <!-- Bootstrap -->
    <link rel="stylesheet" href="asset/css/bootstrap.min.css">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="asset/font-awesome/css/all.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="asset/css/custom.css">

    <script src="asset/js/jquery-3.4.1.slim.min.js"></script>
    <script src="asset/js/popper.min.js"></script>
    <script src="asset/js/bootstrap.min.js"></script>

    <style>

        body{
            background-color: #000;
        }

        .bg-img{
            background: linear-gradient(rgba(0,0,0,0.75), rgba(0,0,0,0.75)), 
                        url('asset/img/7.jpg');
            background-size: cover;
            background-position: center;
            min-height: 650px;
        }

        .login-box{
            background: #ffffff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0px 15px 40px rgba(0,0,0,0.6);
        }

        .login-title{
            font-size: 28px;
            font-weight: bold;
            color: #003366;
        }

        .form-control{
            border-radius: 6px;
        }

        .btn-login{
            background-color: #003366;
            color: #fff;
            font-weight: bold;
            border-radius: 6px;
        }

        .btn-login:hover{
            background-color: #001f3f;
        }

        .main-title{
            font-size: 60px;
            font-weight: bold;
            color: #ffffff;
            margin-top: 180px;
            letter-spacing: 3px;
        }

        .error-text{
            color: red;
            font-size: 14px;
        }

        @media(max-width:768px){
            .main-title{
                font-size: 35px;
                margin-top: 50px;
                text-align:center;
            }
        }

    </style>
</head>

<body>

<?php include('navbar1.html'); ?>

<div class="container-fluid bg-img">
    <div class="row align-items-center">

        <!-- Login Column -->
        <div class="col-md-4 offset-md-1 mt-5">
            <div class="login-box">

                <div class="text-center mb-4">
                    <img src="asset/img/logo/rail_icon.png" width="60"><br><br>
                    <span class="login-title">User Login</span>
                </div>

                <form method="post">

                    <?php if (isset($er_invalid)) { ?>
                        <div class="error-text text-center mb-3">
                            <?php echo $er_invalid; ?>
                        </div>
                    <?php } ?>

                    <div class="form-group mb-3">
                        <input type="text" 
                               name="username" 
                               class="form-control text-center" 
                               placeholder="Enter Username" 
                               required>
                    </div>

                    <div class="form-group mb-3">
                        <input type="password" 
                               name="password" 
                               class="form-control text-center" 
                               placeholder="Enter Password" 
                               required>
                    </div>

                    <div class="form-group">
                        <input type="submit" 
                               name="logbtn" 
                               class="btn btn-login btn-block" 
                               value="Login">
                    </div>

                    <div class="text-center mt-3">
                        <a href="forget_password.php" class="text-dark">
                            Forgot Password?
                        </a>
                    </div>

                </form>

            </div>
        </div>

        <!-- Title Column -->
        <div class="col-md-6 text-center">
            <div class="main-title">
                INDIAN RAILWAYS
            </div>
        </div>

    </div>
</div>

<!-- Footer -->
<div class="row">
    <div class="col-12 text-light text-center bg-black p-3">
        Copyright &copy; 2026 | All rights reserved <br>
        Developed by Randheer Vishwakarma
    </div>
</div>

</body>
</html>