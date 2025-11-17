# 🔧 Troubleshooting Guide

## Issue: Admin Login Not Working - "Invalid Credentials"

### Quick Fix (Recommended)

1. **Run the setup script:**
   - Open browser: `http://localhost/ModernPortFolio/setup_admin.php`
   - This will create/reset the admin account
   - **Delete `setup_admin.php` after setup for security**

2. **Login with:**
   - Email: `admin@portfolio.com`
   - Password: `admin123`
   - URL: `http://localhost/ModernPortFolio/admin/`

### Manual Fix

If the setup script doesn't work, follow these steps:

#### Step 1: Verify Database Setup

1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Check if database `portfolio_db` exists
3. Check if `users` table exists with data

#### Step 2: Check Database Connection

1. Open: `config/database.php`
2. Verify credentials:
   ```php
   private $host = "localhost";
   private $db_name = "portfolio_db";
   private $username = "root";
   private $password = "";  // Usually empty for XAMPP
   ```

#### Step 3: Reset Admin Password Manually

Run this SQL in phpMyAdmin:

```sql
-- Delete existing admin
DELETE FROM users WHERE email = 'admin@portfolio.com';

-- Create new admin (password: admin123)
INSERT INTO users (email, password, name, totp_enabled) 
VALUES ('admin@portfolio.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin User', 0);
```

**Note:** The password hash above might not work due to PHP version differences. Use `setup_admin.php` instead.

## Other Common Issues

### 1. "Failed to open stream: No such file or directory"

**Solution:** Install Composer dependencies
```bash
# Download Composer from: https://getcomposer.org/download/
composer install
```

Or the system will work with limited features (no 2FA, email, AI).

### 2. "Access denied for user 'root'@'localhost'"

**Solution:** Update database credentials in `config/database.php`

### 3. "Table 'portfolio_db.users' doesn't exist"

**Solution:** Import the database schema
1. Open phpMyAdmin
2. Create database: `portfolio_db`
3. Import: `database/schema.sql`

### 4. "Call to undefined function password_hash()"

**Solution:** Your PHP version is too old. Requires PHP 7.4+
- Check version: `php -v`
- Update XAMPP to latest version

### 5. Blank page or white screen

**Solution:** Enable error reporting
1. Edit `php.ini` (in XAMPP: `C:\xampp\php\php.ini`)
2. Set:
   ```ini
   display_errors = On
   error_reporting = E_ALL
   ```
3. Restart Apache

### 6. "Headers already sent" error

**Solution:** Check for whitespace before `<?php` tags in files

## Verification Checklist

- [ ] XAMPP Apache and MySQL are running
- [ ] Database `portfolio_db` exists
- [ ] All tables created (13 tables)
- [ ] Admin user exists in `users` table
- [ ] Can access: `http://localhost/ModernPortFolio/`
- [ ] Can access: `http://localhost/ModernPortFolio/admin/`
- [ ] Ran `setup_admin.php` successfully

## Still Not Working?

### Debug Login Issue

Create `test_login.php` in root folder:

```php
<?php
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

$email = 'admin@portfolio.com';
$password = 'admin123';

echo "<h2>Login Debug</h2>";

// Check if user exists
$stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    echo "<p>✓ User found in database</p>";
    echo "<p>Email: " . $user['email'] . "</p>";
    echo "<p>Name: " . $user['name'] . "</p>";
    
    // Test password
    if (password_verify($password, $user['password'])) {
        echo "<p style='color: green;'>✓ Password is CORRECT!</p>";
        echo "<p>You should be able to login now.</p>";
    } else {
        echo "<p style='color: red;'>✗ Password is INCORRECT!</p>";
        echo "<p>Run setup_admin.php to reset password.</p>";
    }
} else {
    echo "<p style='color: red;'>✗ User not found in database!</p>";
    echo "<p>Run setup_admin.php to create admin account.</p>";
}
?>
```

Run: `http://localhost/ModernPortFolio/test_login.php`

## Need More Help?

Check these files for errors:
- `C:\xampp\apache\logs\error.log` - Apache errors
- `C:\xampp\mysql\data\*.err` - MySQL errors
- Browser Console (F12) - JavaScript errors
