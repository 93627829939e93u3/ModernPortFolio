# 📦 How to Install Composer on Windows

## Option 1: Download Composer Installer (Recommended)

1. **Download Composer:**
   - Visit: https://getcomposer.org/download/
   - Click "Composer-Setup.exe" for Windows

2. **Run the Installer:**
   - Double-click the downloaded file
   - Follow the installation wizard
   - It will automatically detect your PHP installation

3. **Verify Installation:**
   ```bash
   composer --version
   ```

## Option 2: Manual Installation

1. **Download composer.phar:**
   - Visit: https://getcomposer.org/download/
   - Download `composer.phar`
   - Place it in: `C:\xampp\htdocs\ModernPortFolio\`

2. **Use it directly:**
   ```bash
   php composer.phar install
   ```

## After Installing Composer

### Install Project Dependencies

```bash
cd c:\xampp\htdocs\ModernPortFolio
composer install
```

This will install:
- **PHPMailer** - Email sending
- **OTPHP** - 2FA authentication
- **Endroid QR Code** - QR code generation
- **Guzzle** - HTTP client for APIs
- **Intervention Image** - Image processing
- **PhpSpreadsheet** - Excel export

### Expected Output

```
Loading composer repositories with package information
Installing dependencies from lock file
Package operations: 15 installs, 0 updates, 0 removals
  - Installing phpmailer/phpmailer (v6.8.0)
  - Installing spomky-labs/otphp (v10.0.0)
  - Installing endroid/qr-code (v4.8.0)
  - Installing guzzlehttp/guzzle (v7.5.0)
  ...
Generating autoload files
```

## System Works Without Composer (Limited)

The system has been configured to work WITHOUT Composer, but with limited features:

✅ **Works:**
- Login (without 2FA)
- Dashboard
- About Manager
- Skills Manager
- Services Manager
- Messages Manager
- Contact Form

❌ **Requires Composer:**
- 2FA (TOTP)
- Email notifications
- GitHub integration
- AI features

## Quick Test

After installing Composer and running `composer install`, refresh your browser:

**Admin Panel:** http://localhost/ModernPortFolio/admin/

You should now be able to login without errors!

## Troubleshooting

### "composer: command not found"
- Restart your terminal/command prompt
- Or use full path: `C:\ProgramData\ComposerSetup\bin\composer.bat install`

### "Your requirements could not be resolved"
- Update Composer: `composer self-update`
- Clear cache: `composer clear-cache`
- Try again: `composer install`

### PHP Extension Missing
If you see errors about missing extensions, enable them in `php.ini`:
- `extension=gd`
- `extension=zip`
- `extension=curl`
- `extension=mbstring`

Restart Apache after editing `php.ini`.
