<?php 
    session_start();
    include('DBConnection.php');

    // Handle user login
    if(isset($_POST['user_login'])) {
        $uname = $_POST['username'];
        $pass = $_POST['password'];

        $stmt = $conn->prepare("SELECT * FROM user WHERE username = ?");
        $stmt->bind_param("s", $uname);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows > 0){
            $user = $result->fetch_assoc();
            
            // Check if password is hashed (starts with $2y$ for bcrypt) or plain text
            if(password_needs_rehash($user['password'], PASSWORD_BCRYPT) || !str_starts_with($user['password'], '$2y$')) {
                // Plain text password (existing users)
                if($pass === $user['password']) {
                    $_SESSION["uname"] = $uname;
                    
                    // Update the password to hashed version for security
                    $hashed_pass = password_hash($pass, PASSWORD_BCRYPT);
                    $update_stmt = $conn->prepare("UPDATE user SET password = ? WHERE username = ?");
                    $update_stmt->bind_param("ss", $hashed_pass, $uname);
                    $update_stmt->execute();
                    
                    header("location: index.php?success=1");
                    exit;
                } else {
                    $user_error = "Invalid username or password";
                }
            } else {
                // Hashed password (new users)
                if(password_verify($pass, $user['password'])) {
                    $_SESSION["uname"] = $uname;
                    header("location: index.php?success=1");
                    exit;
                } else {
                    $user_error = "Invalid username or password";
                }
            }
        } else {
            $user_error = "Invalid username or password";
        }
    }

    // Handle admin login
    if(isset($_POST['admin_login'])) {
        $uname = $_POST['admin_username'];
        $pass = $_POST['admin_password'];

        $stmt = $conn->prepare("SELECT * FROM admin WHERE username = ?");
        $stmt->bind_param("s", $uname);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows > 0){
            $admin = $result->fetch_assoc();
            
            // Check if password is hashed or plain text
            if(str_starts_with($admin['password'], '$2y$')) {
                // Hashed password
                if(password_verify($pass, $admin['password'])) {
                    $_SESSION["adminuname"] = $uname;
                    header("location: admin_home.php");
                    exit;
                } else {
                    $admin_error = "Invalid username or password";
                }
            } else {
                // Plain text password (for backward compatibility)
                if($pass === $admin['password']) {
                    $_SESSION["adminuname"] = $uname;
                    
                    // Update to hashed password for security
                    $hashed_pass = password_hash($pass, PASSWORD_BCRYPT);
                    $update_stmt = $conn->prepare("UPDATE admin SET password = ? WHERE username = ?");
                    $update_stmt->bind_param("ss", $hashed_pass, $uname);
                    $update_stmt->execute();
                    
                    header("location: admin_home.php");
                    exit;
                } else {
                    $admin_error = "Invalid username or password";
                }
            }
        } else {
            $admin_error = "Invalid username or password";
        }
    }
 ?>

<!doctype html>
<html lang="en">
<head>
    <title>Indian Railways - Login Portal</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link rel="icon" type="icon/png" href="asset/img/logo/rail_icon.png">
    <link rel="stylesheet" href="asset/css/bootstrap.min.css">
    <link rel="stylesheet" href="asset/font-awesome/css/all.min.css">
    <link rel="stylesheet" href="asset/css/animate.css">
    <link rel="stylesheet" href="asset/css/hover-min.css">
    <link rel="stylesheet" type="text/css" href="asset/css/custom.css">
    <script src="asset/js/jquery-3.4.1.slim.min.js"></script>
    <script src="asset/js/popper.min.js"></script>
    <script src="asset/js/bootstrap.min.js"></script>
    <script src="asset/js/validation.js"></script>
    
    <style>
        .bg-img{
            background-image: url('asset/img/7.jpg');
            background-size: cover;
            min-height: 100vh;
        }
        .login-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 10px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.18);
        }
        .nav-tabs .nav-link {
            color: #333;
            font-weight: 600;
        }
        .nav-tabs .nav-link.active {
            background-color: #007bff;
            color: white;
            border-color: #007bff;
        }
        .btn-primary {
            background-color: #007bff;
            border-color: #007bff;
        }
        .main-title {
            font-family: Arial Rounded MT Bold;
            font-size: 3rem;
            color: white;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        }
    </style>
</head>
<body class="bg-img">
    <div class="container-fluid py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center mb-4">
                <h1 class="main-title">INDIAN RAILWAYS</h1>
                <p class="lead text-white">Welcome to the Official Railway Portal</p>
            </div>
        </div>
        
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="login-card p-4">
                    <ul class="nav nav-tabs mb-4" id="loginTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="user-tab" data-bs-toggle="tab" data-bs-target="#user" type="button" role="tab">
                                <i class="fas fa-user"></i> User Login
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="admin-tab" data-bs-toggle="tab" data-bs-target="#admin" type="button" role="tab">
                                <i class="fas fa-user-shield"></i> Admin Login
                            </button>
                        </li>
                    </ul>
                    
                    <div class="tab-content" id="loginTabContent">
                        <!-- User Login Tab -->
                        <div class="tab-pane fade show active" id="user" role="tabpanel">
                            <h4 class="text-center mb-4">User Login</h4>
                            <form action="<?php echo $_SERVER["PHP_SELF"]; ?>" method="post">
                                <?php if (isset($user_error)): ?>
                                    <div class="alert alert-danger"><?php echo $user_error; ?></div>
                                <?php endif; ?>
                                
                                <div class="mb-3">
                                    <label for="username" class="form-label">Username</label>
                                    <input type="text" class="form-control" name="username" id="username" 
                                           placeholder="Enter username" required>
                                    <small class="text-muted">Must contain alphabets with at least one number or special character</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password</label>
                                    <input type="password" class="form-control" name="password" id="password" 
                                           placeholder="Enter password" required>
                                    <small class="text-muted">Minimum 8 characters with uppercase, lowercase, number & special character</small>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" name="user_login" class="btn btn-primary">
                                        <i class="fas fa-sign-in-alt"></i> Login as User
                                    </button>
                                </div>
                                
                                <div class="text-center mt-3">
                                    <a href="register.php" class="btn btn-link">New User? Register Here</a>
                                </div>
                            </form>
                        </div>
                        
                        <!-- Admin Login Tab -->
                        <div class="tab-pane fade" id="admin" role="tabpanel">
                            <h4 class="text-center mb-4">Admin Login</h4>
                            <form action="<?php echo $_SERVER["PHP_SELF"]; ?>" method="post">
                                <?php if (isset($admin_error)): ?>
                                    <div class="alert alert-danger"><?php echo $admin_error; ?></div>
                                <?php endif; ?>
                                
                                <div class="mb-3">
                                    <label for="admin_username" class="form-label">Admin Username</label>
                                    <input type="text" class="form-control" name="admin_username" id="admin_username" 
                                           placeholder="Enter admin username" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="admin_password" class="form-label">Admin Password</label>
                                    <input type="password" class="form-control" name="admin_password" id="admin_password" 
                                           placeholder="Enter admin password" required>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" name="admin_login" class="btn btn-danger">
                                        <i class="fas fa-user-shield"></i> Login as Admin
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Initialize Bootstrap tabs
        var triggerTabList = [].slice.call(document.querySelectorAll('#loginTab button'))
        triggerTabList.forEach(function (triggerEl) {
            new bootstrap.Tab(triggerEl)
        });
    </script>
</body>
</html>
