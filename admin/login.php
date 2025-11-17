<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect(ADMIN_URL . 'index.php');
}

$error = '';
$success = '';
$show2FA = false;
$showEmailOTP = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request';
    } else {
        $auth = new Auth();
        
        // Handle 2FA verification
        if (isset($_POST['verify_2fa'])) {
            $code = sanitize($_POST['totp_code']);
            $result = $auth->verifyTOTP($code);
            
            if ($result['success']) {
                redirect(ADMIN_URL . 'index.php');
            } else {
                $error = $result['message'];
                $show2FA = true;
            }
        }
        // Handle email OTP verification
        elseif (isset($_POST['verify_email_otp'])) {
            $otp = sanitize($_POST['email_otp']);
            $email = sanitize($_POST['email']);
            $result = $auth->verifyEmailOTP($email, $otp);
            
            if ($result['success']) {
                redirect(ADMIN_URL . 'index.php');
            } else {
                $error = $result['message'];
                $showEmailOTP = true;
            }
        }
        // Handle login
        else {
            $email = sanitize($_POST['email']);
            $password = $_POST['password'];
            
            $result = $auth->login($email, $password);
            
            if ($result['success']) {
                if ($result['requires_2fa']) {
                    redirect(ADMIN_URL . 'verify-2fa.php');
                } else {
                    redirect(ADMIN_URL . 'index.php');
                }
            } else {
                $error = $result['message'];
            }
        }
    }
}

// Handle send email OTP
if (isset($_GET['send_otp'])) {
    $auth = new Auth();
    $email = $_SESSION['temp_user_email'] ?? '';
    if ($email) {
        $auth->sendEmailOTP($email);
        $showEmailOTP = true;
        $success = 'OTP sent to your email';
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-gray-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Portfolio System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="h-full">
    <div class="min-h-full flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <div>
                <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">
                    <i class="fas fa-user-shield text-blue-600"></i>
                    Admin Panel
                </h2>
                <p class="mt-2 text-center text-sm text-gray-600">
                    Portfolio Management System
                </p>
            </div>
            
            <?php if ($error): ?>
                <div class="rounded-md bg-red-50 p-4">
                    <div class="flex">
                        <i class="fas fa-exclamation-circle text-red-400"></i>
                        <div class="ml-3">
                            <p class="text-sm text-red-800"><?= htmlspecialchars($error) ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="rounded-md bg-green-50 p-4">
                    <div class="flex">
                        <i class="fas fa-check-circle text-green-400"></i>
                        <div class="ml-3">
                            <p class="text-sm text-green-800"><?= htmlspecialchars($success) ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if ($show2FA): ?>
                <!-- 2FA Form -->
                <form class="mt-8 space-y-6" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <input type="hidden" name="verify_2fa" value="1">
                    
                    <div class="rounded-md shadow-sm -space-y-px">
                        <div>
                            <label for="totp_code" class="sr-only">Authentication Code</label>
                            <input id="totp_code" name="totp_code" type="text" required 
                                   class="appearance-none rounded relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm" 
                                   placeholder="Enter 6-digit code">
                        </div>
                    </div>
                    
                    <div>
                        <button type="submit" class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            <i class="fas fa-shield-alt mr-2"></i>
                            Verify Code
                        </button>
                    </div>
                    
                    <div class="text-center">
                        <a href="?send_otp=1" class="text-sm text-blue-600 hover:text-blue-500">
                            Use Email OTP instead
                        </a>
                    </div>
                </form>
            <?php elseif ($showEmailOTP): ?>
                <!-- Email OTP Form -->
                <form class="mt-8 space-y-6" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <input type="hidden" name="verify_email_otp" value="1">
                    <input type="hidden" name="email" value="<?= htmlspecialchars($_SESSION['temp_user_email'] ?? '') ?>">
                    
                    <div class="rounded-md shadow-sm -space-y-px">
                        <div>
                            <label for="email_otp" class="sr-only">Email OTP</label>
                            <input id="email_otp" name="email_otp" type="text" required 
                                   class="appearance-none rounded relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm" 
                                   placeholder="Enter OTP from email">
                        </div>
                    </div>
                    
                    <div>
                        <button type="submit" class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            <i class="fas fa-envelope mr-2"></i>
                            Verify OTP
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <!-- Login Form -->
                <form class="mt-8 space-y-6" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <div class="rounded-md shadow-sm -space-y-px">
                        <div>
                            <label for="email" class="sr-only">Email address</label>
                            <input id="email" name="email" type="email" required 
                                   class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-t-md focus:outline-none focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm" 
                                   placeholder="Email address">
                        </div>
                        <div>
                            <label for="password" class="sr-only">Password</label>
                            <input id="password" name="password" type="password" required 
                                   class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-b-md focus:outline-none focus:ring-blue-500 focus:border-blue-500 focus:z-10 sm:text-sm" 
                                   placeholder="Password">
                        </div>
                    </div>
                    
                    <div>
                        <button type="submit" class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                            <i class="fas fa-sign-in-alt mr-2"></i>
                            Sign in
                        </button>
                    </div>
                </form>
            <?php endif; ?>
            
            <div class="text-center text-sm text-gray-600">
                <p>Default credentials: admin@portfolio.com / admin123</p>
                <p class="text-red-600 mt-1">Change password after first login!</p>
            </div>
        </div>
    </div>
</body>
</html>
