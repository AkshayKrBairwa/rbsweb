<?php
require_once '../app/config.php';
require_once '../app/auth.php';
require_once '../modules/settings.php';

if (isLoggedIn()) {
    redirect(ADMIN_URL . '/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = cleanInput($_POST['username']);
    $password = cleanInput($_POST['password']);
    
    if (adminLogin($username, $password)) {
        redirect(ADMIN_URL . '/dashboard.php');
    } else {
        $error = $_SESSION['login_error'] ?? "Invalid username or password";
        unset($_SESSION['login_error']);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Rajoriya Business Solutions</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #f71735;
            --primary-dark: #d6142f;
            --primary-light: rgba(247, 23, 53, 0.1);
        }
        
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
        }
        
        .login-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            position: relative;
            overflow: hidden;
        }
        
        /* Animated background shapes */
        .login-wrapper::before {
            content: '';
            position: absolute;
            width: 500px;
            height: 500px;
            background: linear-gradient(45deg, var(--primary-color), transparent);
            border-radius: 50%;
            top: -150px;
            right: -150px;
            opacity: 0.15;
            animation: float 6s ease-in-out infinite;
        }
        
        .login-wrapper::after {
            content: '';
            position: absolute;
            width: 400px;
            height: 400px;
            background: linear-gradient(45deg, var(--primary-color), transparent);
            border-radius: 50%;
            bottom: -100px;
            left: -100px;
            opacity: 0.1;
            animation: float 8s ease-in-out infinite reverse;
        }
        
        @keyframes float {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            50% { transform: translate(20px, 20px) rotate(10deg); }
        }
        
        .login-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 24px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.25), 
                        0 0 100px rgba(247, 23, 53, 0.1);
            padding: 3rem;
            width: 100%;
            max-width: 420px;
            position: relative;
            z-index: 1;
            backdrop-filter: blur(10px);
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }
        
        .login-logo {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            border-radius: 20px;
            margin-bottom: 1.5rem;
            box-shadow: 0 10px 30px rgba(247, 23, 53, 0.3);
        }
        
        .login-logo i {
            color: white;
            font-size: 2rem;
        }
        
        .login-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: #1a1a2e;
            margin-bottom: 0.5rem;
        }
        
        .login-subtitle {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .form-label {
            font-weight: 500;
            color: #1a1a2e;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }
        
        .input-group-text {
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-left: none;
            color: #6c757d;
        }
        
        .form-control {
            border: 2px solid #e9ecef;
            border-radius: 12px;
            padding: 0.875rem 1rem;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px var(--primary-light);
        }
        
        .form-control::placeholder {
            color: #adb5bd;
        }
        
        .input-group .form-control {
            border-right: none;
            border-radius: 12px 0 0 12px;
        }
        
        .input-group .input-group-text {
            border-radius: 0 12px 12px 0;
        }
        
        .btn-login {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            border: none;
            border-radius: 12px;
            padding: 1rem;
            font-weight: 600;
            font-size: 1rem;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(247, 23, 53, 0.3);
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(247, 23, 53, 0.4);
        }
        
        .btn-login:active {
            transform: translateY(0);
        }
        
        .form-check-input:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .form-check-label {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .back-link {
            color: #6c757d;
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.3s ease;
            display: inline-flex;
            align-items: center;
        }
        
        .back-link:hover {
            color: var(--primary-color);
        }
        
        .back-link i {
            transition: transform 0.3s ease;
        }
        
        .back-link:hover i {
            transform: translateX(-5px);
        }
        
        .divider {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 1.5rem 0;
        }
        
        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid #e9ecef;
        }
        
        .divider span {
            padding: 0 1rem;
            color: #adb5bd;
            font-size: 0.85rem;
        }
        
        .alert {
            border: none;
            border-radius: 12px;
            padding: 1rem;
        }
        
        .alert-danger {
            background: #fee2e2;
            color: #dc2626;
            border-left: 4px solid #dc2626;
        }
        
        /* Animated icon on focus */
        .input-group:focus-within .input-group-text {
            border-color: var(--primary-color);
            color: var(--primary-color);
            background: var(--primary-light);
        }
        
        /* Responsive */
        @media (max-width: 576px) {
            .login-wrapper {
                padding: 1rem;
            }
            
            .login-card {
                padding: 1.5rem;
                margin: 0.5rem;
                border-radius: 16px;
            }
            
            .login-logo {
                width: 60px;
                height: 60px;
                border-radius: 16px;
            }
            
            .login-logo i {
                font-size: 1.5rem;
            }
            
            .login-title {
                font-size: 1.35rem;
            }
            
            .login-subtitle {
                font-size: 0.8rem;
            }
            
            .form-label {
                font-size: 0.85rem;
            }
            
            .form-label i {
                display: none;
            }
            
            .form-control {
                padding: 0.75rem 0.875rem;
                font-size: 0.9rem;
            }
            
            .btn-login {
                padding: 0.875rem;
                font-size: 0.95rem;
            }
            
            .btn-login i {
                display: none;
            }
            
            .back-link {
                font-size: 0.85rem;
            }
            
            .alert {
                padding: 0.75rem;
                font-size: 0.85rem;
            }
            
            .login-logo-img img {
                max-height: 50px !important;
                max-width: 150px !important;
            }
        }
        
        @media (max-width: 400px) {
            .login-card {
                padding: 1.25rem;
            }
            
            .login-title {
                font-size: 1.25rem;
            }
            
            .login-logo {
                width: 50px;
                height: 50px;
            }
        }
        
        @media (min-width: 768px) and (max-width: 991px) {
            .login-card {
                max-width: 450px;
                padding: 2.5rem;
            }
        }
        
        @media (min-width: 992px) {
            .login-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3), 
                            0 0 120px rgba(247, 23, 53, 0.15);
            }
            
            .login-card {
                transition: all 0.3s ease;
            }
        }
        
        /* Extra small devices */
        @media (max-width: 360px) {
            .login-wrapper {
                align-items: flex-start;
                padding-top: 2rem;
            }
            
            .form-check-label {
                font-size: 0.8rem;
            }
        }
        
        /* Shake animation for error */
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
            20%, 40%, 60%, 80% { transform: translateX(5px); }
        }
        
        .shake {
            animation: shake 0.5s ease-in-out;
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="login-card <?php echo isset($error) ? 'shake' : ''; ?>">
            <div class="login-header">
                <?php
                $logo_url = getWebsiteLogoUrl();
                $site_title = getSetting('site_title') ?? 'Rajoriya Business Solutions';
                ?>
                <?php if (!empty($logo_url)): ?>
                    <div class="login-logo-img mb-3">
                        <img src="<?php echo htmlspecialchars($logo_url); ?>" alt="<?php echo htmlspecialchars($site_title); ?>" style="max-height: 70px; max-width: 200px;">
                    </div>
                <?php else: ?>
                    <div class="login-logo">
                        <i class="fas fa-bolt"></i>
                    </div>
                <?php endif; ?>
                <h1 class="login-title">Admin Login</h1>
                <p class="login-subtitle"><?php echo htmlspecialchars($site_title); ?></p>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger d-flex align-items-center" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="login-form">
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="username" name="username" required 
                               placeholder="Enter your username" autocomplete="username">
                        <span class="input-group-text">
                            <i class="fas fa-user"></i>
                        </span>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="password" name="password" required 
                               placeholder="Enter your password" autocomplete="current-password">
                        <span class="input-group-text" style="cursor: pointer;" onclick="togglePassword()">
                            <i class="fas fa-eye" id="toggleIcon"></i>
                        </span>
                    </div>
                </div>
                
                <div class="mb-3 form-check d-flex justify-content-between align-items-center">
                    <div>
                        <input type="checkbox" class="form-check-input" id="remember" name="remember">
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-login w-100">
                    <span class="d-none d-sm-inline"><i class="fas fa-sign-in-alt me-2"></i> Login to Dashboard</span>
                    <span class="d-inline d-sm-none"><i class="fas fa-sign-in-alt me-1"></i> Login</span>
                </button>
            </form>
            
            <div class="text-center mt-4">
                <a href="<?php echo BASE_URL; ?>" class="back-link">
                    <i class="fas fa-arrow-left me-2"></i> Back to Website
                </a>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>
