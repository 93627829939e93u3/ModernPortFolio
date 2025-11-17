<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Auth.php';

// Check if user is in 2FA verification state
if (!isset($_SESSION['temp_user_id'])) {
    redirect(ADMIN_URL . 'login.php');
}

$error = '';
$success = '';
$locked = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request';
    } else {
        $auth = new Auth();
        $code = sanitize($_POST['totp_code']);
        $result = $auth->verifyTOTP($code);
        
        if ($result['success']) {
            redirect(ADMIN_URL . 'index.php');
        } else {
            $error = $result['message'];
            $locked = $result['locked'] ?? false;
        }
    }
}

// Get user info for display
$database = new Database();
$db = $database->getConnection();
$stmt = $db->prepare("SELECT email FROM users WHERE id = ?");
$stmt->execute([$_SESSION['temp_user_id']]);
$user_data = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en" class="h-full bg-gray-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify 2FA - Portfolio System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="h-full">
    <div class="min-h-full flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <div>
                <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">
                    <i class="fas fa-shield-alt text-blue-600"></i>
                    Two-Factor Authentication
                </h2>
                <p class="mt-2 text-center text-sm text-gray-600">
                    Verify your identity with Google Authenticator
                </p>
            </div>
            
            <?php if ($error): ?>
                <div class="rounded-md bg-red-50 p-4">
                    <div class="flex">
                        <i class="fas fa-exclamation-circle text-red-400 mt-0.5"></i>
                        <div class="ml-3">
                            <p class="text-sm text-red-800"><?= htmlspecialchars($error) ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="rounded-md bg-green-50 p-4">
                    <div class="flex">
                        <i class="fas fa-check-circle text-green-400 mt-0.5"></i>
                        <div class="ml-3">
                            <p class="text-sm text-green-800"><?= htmlspecialchars($success) ?></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="bg-blue-50 border border-blue-200 rounded-md p-4">
                <p class="text-sm text-gray-700">
                    <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                    Enter the 6-digit code from your authenticator app
                </p>
            </div>
            
            <?php if (!$locked): ?>
                <form method="POST" class="mt-8 space-y-6">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    
                    <div>
                        <label for="totp_code" class="block text-sm font-medium text-gray-700">
                            Authenticator Code
                        </label>
                        <input id="totp_code" name="totp_code" type="text" autocomplete="off" required
                               maxlength="6" placeholder="000000"
                               class="mt-1 appearance-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500 focus:z-10 text-center text-2xl tracking-widest font-mono"
                               pattern="[0-9]{6}"
                               inputmode="numeric">
                        <p class="text-xs text-gray-500 mt-2">Enter only numbers</p>
                    </div>
                    
                    <button type="submit" class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        <i class="fas fa-check-circle mr-2"></i>
                        Verify Code
                    </button>
                </form>
                
                <div class="text-center">
                    <a href="<?= ADMIN_URL ?>login.php" class="text-sm text-blue-600 hover:text-blue-500">
                        <i class="fas fa-arrow-left mr-1"></i> Back to Login
                    </a>
                </div>
            <?php else: ?>
                <div class="rounded-md bg-red-50 border border-red-200 p-4">
                    <div class="flex items-start">
                        <i class="fas fa-lock text-red-600 text-2xl mt-1"></i>
                        <div class="ml-4">
                            <h3 class="text-sm font-medium text-red-800 mb-2">
                                Account Locked
                            </h3>
                            <p class="text-sm text-red-700 mb-3">
                                You have entered too many incorrect codes. Your account is locked for security purposes.
                            </p>
                            <p class="text-sm text-red-700">
                                <strong>Please try again in 6 hours.</strong>
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="text-center pt-4">
                    <a href="<?= ADMIN_URL ?>login.php" class="text-sm text-blue-600 hover:text-blue-500">
                        <i class="fas fa-arrow-left mr-1"></i> Back to Login
                    </a>
                </div>
            <?php endif; ?>
            
            <div class="text-center text-xs text-gray-500 pt-6 border-t">
                <p>Portfolio Management System</p>
                <p>&copy; <?= date('Y') ?> All rights reserved</p>
            </div>
        </div>
    </div>
</body>
</html>
