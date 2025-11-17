<?php
/**
 * Email Test Script
 * Tests if PHPMailer and SMTP configuration are working correctly
 * Access: http://localhost/ModernPortFolio/test_email.php
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/Email.php';

// Enable error reporting for testing
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>
<html>
<head>
    <title>Email Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .container { max-width: 800px; margin: 0 auto; }
        .status { padding: 15px; margin: 10px 0; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .info { background: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        h1 { color: #333; }
        code { background: #f4f4f4; padding: 2px 5px; border-radius: 3px; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>📧 Email System Test</h1>";

// Check 1: Verify vendor autoload exists
echo "<div class='status info'>";
echo "<strong>Check 1: Composer Installation</strong><br>";
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    echo "✅ Composer vendor directory found<br>";
    echo "✅ Autoload file exists<br>";
} else {
    echo "❌ Vendor directory not found. Run: composer install<br>";
}
echo "</div>";

// Check 2: Verify PHPMailer is available
echo "<div class='status info'>";
echo "<strong>Check 2: PHPMailer Availability</strong><br>";
if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    echo "✅ PHPMailer class is available<br>";
    if (defined('PHPMailer\PHPMailer\PHPMailer::PHPMAILER_VERSION')) {
        echo "✅ PHPMailer version: " . \PHPMailer\PHPMailer\PHPMailer::PHPMAILER_VERSION . "<br>";
    } else {
        echo "✅ PHPMailer is installed<br>";
    }
} else {
    echo "❌ PHPMailer class not found<br>";
}
echo "</div>";

// Check 3: Verify SMTP Settings
echo "<div class='status info'>";
echo "<strong>Check 3: SMTP Settings</strong><br>";
$database = new Database();
$db = $database->getConnection();
$stmt = $db->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'smtp_%' ORDER BY setting_key");
$stmt->execute();
$settings = $stmt->fetchAll();

if (!empty($settings)) {
    echo "✅ SMTP settings found in database:<br>";
    foreach ($settings as $setting) {
        $key = $setting['setting_key'];
        $value = ($key === 'smtp_password') ? '***HIDDEN***' : htmlspecialchars($setting['setting_value']);
        echo "• <code>$key</code>: $value<br>";
    }
} else {
    echo "❌ No SMTP settings found. Configure in Admin Panel → Settings<br>";
}
echo "</div>";

// Check 4: Test Email Constructor
echo "<div class='status info'>";
echo "<strong>Check 4: Email Service Initialization</strong><br>";
try {
    $emailService = new Email();
    echo "✅ Email service initialized successfully<br>";
    echo "✅ PHPMailer configured with database settings<br>";
} catch (Exception $e) {
    echo "❌ Error initializing Email service: " . htmlspecialchars($e->getMessage()) . "<br>";
}
echo "</div>";

// Check 5: Test Email Sending (Optional - only if admin email exists)
echo "<div class='status info'>";
echo "<strong>Check 5: Admin Email Verification</strong><br>";
$stmt = $db->prepare("SELECT email FROM users LIMIT 1");
$stmt->execute();
$admin = $stmt->fetch();
if ($admin && !empty($admin['email'])) {
    echo "✅ Admin email found: " . htmlspecialchars($admin['email']) . "<br>";
    echo "<form method='POST' style='margin-top: 10px;'>
        <input type='hidden' name='action' value='test_email'>
        <input type='email' name='test_email' placeholder='Enter test email address' required>
        <button type='submit'>Send Test Email</button>
    </form>";
} else {
    echo "❌ No admin user found. Create admin account first.<br>";
}
echo "</div>";

// Handle test email sending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'test_email') {
    $testEmail = sanitize($_POST['test_email'] ?? '');
    
    echo "<div class='status'>";
    echo "<strong>Test Email Sending Result</strong><br>";
    
    try {
        $emailService = new Email();
        $result = $emailService->send(
            $testEmail,
            'Test Email from Portfolio System',
            '<h2>Test Email</h2><p>If you received this email, your email system is working correctly!</p><p>Sent at: ' . date('Y-m-d H:i:s') . '</p>'
        );
        
        if ($result) {
            echo "<div class='status success'>";
            echo "✅ <strong>Email sent successfully!</strong><br>";
            echo "Check your inbox at: " . htmlspecialchars($testEmail) . "<br>";
            echo "</div>";
        } else {
            echo "<div class='status error'>";
            echo "❌ Email failed to send. Check PHP error logs.<br>";
            echo "</div>";
        }
    } catch (Exception $e) {
        echo "<div class='status error'>";
        echo "❌ Error: " . htmlspecialchars($e->getMessage()) . "<br>";
        echo "</div>";
    }
    echo "</div>";
}

echo "
    </div>
</body>
</html>";
?>
