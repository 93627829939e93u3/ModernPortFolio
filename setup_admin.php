<?php
/**
 * Admin Setup Script
 * Run this once to create/reset admin account
 */

require_once __DIR__ . '/config/database.php';

$database = new Database();
$db = $database->getConnection();

// Admin credentials
$email = 'admin@portfolio.com';
$password = 'admin123';
$name = 'Admin User';

// Generate password hash
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

echo "<h2>Admin Setup Script</h2>";
echo "<p>Setting up admin account...</p>";

try {
    // Check if admin exists
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Update existing admin
        $stmt = $db->prepare("UPDATE users SET password = ?, name = ? WHERE email = ?");
        $stmt->execute([$passwordHash, $name, $email]);
        echo "<p style='color: green;'>✓ Admin account updated successfully!</p>";
    } else {
        // Create new admin
        $stmt = $db->prepare("INSERT INTO users (email, password, name, totp_enabled) VALUES (?, ?, ?, 0)");
        $stmt->execute([$email, $passwordHash, $name]);
        echo "<p style='color: green;'>✓ Admin account created successfully!</p>";
    }
    
    echo "<hr>";
    echo "<h3>Login Credentials:</h3>";
    echo "<p><strong>Email:</strong> $email</p>";
    echo "<p><strong>Password:</strong> $password</p>";
    echo "<p><strong>Login URL:</strong> <a href='admin/login.php'>admin/login.php</a></p>";
    
    echo "<hr>";
    echo "<p style='color: orange;'><strong>Important:</strong> Delete this file (setup_admin.php) after setup for security!</p>";
    
    // Verify the password works
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (password_verify($password, $user['password'])) {
        echo "<p style='color: green;'>✓ Password verification successful!</p>";
    } else {
        echo "<p style='color: red;'>✗ Password verification failed!</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
    echo "<p>Make sure you have:</p>";
    echo "<ol>";
    echo "<li>Created the database 'portfolio_db'</li>";
    echo "<li>Imported the schema.sql file</li>";
    echo "<li>Updated database credentials in config/database.php</li>";
    echo "</ol>";
}
?>
