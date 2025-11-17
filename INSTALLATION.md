# 📦 Installation Guide - Portfolio Management System

## Prerequisites

- **PHP 7.4+** with extensions: PDO, MySQL, GD, Zip, cURL
- **MySQL 8.0+** or MariaDB 10.3+
- **Composer** (PHP package manager)
- **Node.js & NPM** (for Tailwind CSS)
- **XAMPP/WAMP/LAMP** or similar local server

## Step-by-Step Installation

### 1. Database Setup

**Option A: Using phpMyAdmin**
1. Open http://localhost/phpmyadmin
2. Create new database: `portfolio_db`
3. Click "Import" tab
4. Select `database/schema.sql`
5. Click "Go"

**Option B: Using MySQL Command Line**
```bash
mysql -u root -p
CREATE DATABASE portfolio_db;
USE portfolio_db;
SOURCE c:/xampp/htdocs/ModernPortFolio/database/schema.sql;
EXIT;
```

### 2. Install PHP Dependencies

```bash
cd c:\xampp\htdocs\ModernPortFolio
composer install
```

This installs:
- PHPMailer (email)
- OTPHP (2FA)
- Endroid QR Code (2FA QR codes)
- Guzzle (HTTP client for GitHub/AI APIs)
- Intervention Image (image processing)
- PhpSpreadsheet (Excel export)

### 3. Install Node Dependencies & Build CSS

```bash
npm install
npm run build
```

This compiles Tailwind CSS for the frontend.

### 4. Configure Base URL

Edit `config/config.php` and update:
```php
define('BASE_URL', 'http://localhost/ModernPortFolio/');
```

### 5. Set Directory Permissions

Make upload directories writable:
```bash
chmod -R 755 uploads/
```

Or on Windows, right-click folders → Properties → Security → Edit → Allow "Full Control"

### 6. Access the System

**Admin Panel:** http://localhost/ModernPortFolio/admin/

**Default Credentials:**
- Email: `admin@portfolio.com`
- Password: `admin123`

**⚠️ CRITICAL: Change password immediately after first login!**

**User Site:** http://localhost/ModernPortFolio/

## Post-Installation Configuration

### 1. Configure Email (SMTP)

Admin Panel → Settings → Email Settings

**For Gmail:**
- SMTP Host: `smtp.gmail.com`
- SMTP Port: `587`
- Username: your-email@gmail.com
- Password: [App Password](https://support.google.com/accounts/answer/185833)

### 2. Enable 2FA (Recommended)

Admin Panel → Settings → Security → Enable 2FA
- Scan QR code with Google Authenticator
- Enter 6-digit code to verify

### 3. Configure GitHub Integration

Admin Panel → Settings → GitHub Integration

1. Generate [Personal Access Token](https://github.com/settings/tokens)
   - Scopes needed: `repo`, `delete_repo`
2. Add token and username in settings

### 4. Configure AI Features (Optional)

Admin Panel → Settings → AI Integration

**For OpenAI:**
- API URL: `https://api.openai.com/v1/chat/completions`
- API Key: Your OpenAI API key

**For other providers:** Update URL accordingly

## Features Configuration

### Appointment Booking
1. Admin Panel → Services → Add Service
2. Users can book appointments via Services page
3. Manage bookings in Admin Panel → Appointments

### Chatbot
1. Configure AI API in Settings
2. Admin Panel → Chatbot Manager
3. Select database tables for context
4. Define personality
5. Enable chatbot

### Analytics
- Automatically tracks visits
- View in Admin Panel → Dashboard
- Charts show visitor trends

## Troubleshooting

### Database Connection Error
- Check MySQL is running
- Verify credentials in `config/database.php`
- Ensure database `portfolio_db` exists

### Email Not Sending
- Verify SMTP settings
- For Gmail, use App Password, not regular password
- Check firewall/antivirus blocking port 587

### 2FA QR Code Not Showing
- Ensure GD extension is enabled in PHP
- Check `composer install` ran successfully

### Upload Errors
- Check directory permissions (755 or 777)
- Verify `upload_max_filesize` in php.ini (10MB+)
- Check `post_max_size` in php.ini (12MB+)

### GitHub Integration Not Working
- Verify token has correct scopes
- Check token hasn't expired
- Ensure username is correct

## Security Checklist

- [ ] Changed default admin password
- [ ] Enabled 2FA
- [ ] Configured SMTP with secure credentials
- [ ] Set proper file permissions
- [ ] Disabled error display in production (`config/config.php`)
- [ ] Enabled HTTPS in production
- [ ] Regular database backups

## Production Deployment

### Before Going Live:

1. **Disable Debug Mode**
   ```php
   // In config/config.php
   error_reporting(0);
   ini_set('display_errors', 0);
   ```

2. **Update Base URL**
   ```php
   define('BASE_URL', 'https://yourdomain.com/');
   ```

3. **Enable HTTPS**
   - Get SSL certificate (Let's Encrypt free)
   - Update .htaccess to force HTTPS

4. **Secure Database**
   - Change MySQL root password
   - Create dedicated database user with limited privileges

5. **Backup Strategy**
   - Automated daily database backups
   - Weekly file system backups

## Support

For issues or questions:
- Check documentation in README.md
- Review code comments
- Check error logs in PHP error_log

## Updates

To update dependencies:
```bash
composer update
npm update
npm run build
```

## License

This system is provided as-is for portfolio management purposes.
