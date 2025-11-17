# HTTP 500 Error When Generating Poster - Fix Guide

## Quick Diagnosis

**Run this diagnostic tool first**:
```
http://localhost/ModernPortFolio/diagnose_poster_error.php
```

This will identify the exact issue and provide specific solutions.

---

## Common Causes & Solutions

### 1. ✅ GD Library Not Enabled (Most Common)

**Error Message**: 
- "GD library is not enabled"
- HTTP 500 error

**How to Fix**:

**On Windows (XAMPP)**:
1. Open `C:\xampp\php\php.ini`
2. Find the line: `;extension=gd` (with semicolon)
3. Remove the semicolon: `extension=gd`
4. Save the file
5. Restart Apache in XAMPP Control Panel

**On Linux**:
```bash
# Enable GD
sudo phpenmod gd

# Restart Apache
sudo systemctl restart apache2
```

**Verify it's enabled**:
```bash
php -m | grep gd
```

Should output: `gd`

---

### 2. ✅ Upload Directory Not Writable

**Error Message**:
- "uploads/services/ directory is not writable"
- "Failed to save image"

**How to Fix**:

**On Windows**:
1. Right-click `uploads/services/` folder
2. Properties → Security → Edit
3. Select your user → Full Control → Apply
4. Click OK

**On Linux**:
```bash
# Fix permissions
chmod 755 uploads/services/

# Or if that doesn't work
chmod 777 uploads/services/

# Verify
ls -la uploads/services/
```

**Create directory if missing**:
```bash
mkdir -p uploads/services/
chmod 755 uploads/services/
```

---

### 3. ✅ Upload Directory Doesn't Exist

**Error Message**:
- "Cannot create uploads/services/ directory"

**How to Fix**:

```bash
# Create the directory
mkdir -p uploads/services/

# Set permissions
chmod 755 uploads/services/

# Verify
ls -la uploads/
```

---

### 4. ✅ Database Columns Missing

**Error Message**:
- "Column 'image' missing"
- Database update failed

**How to Fix**:

Run the database migration:

```bash
mysql -u root -p portfolio_db < database/add_service_image.sql
```

Or manually run these queries:

```sql
ALTER TABLE services ADD COLUMN image VARCHAR(255) AFTER icon;
ALTER TABLE services ADD COLUMN image_prompt TEXT AFTER image;
ALTER TABLE services ADD COLUMN image_generated_at DATETIME AFTER image_prompt;
CREATE INDEX idx_image ON services(image);
```

**Verify columns exist**:
```sql
DESCRIBE services;
```

Should show: `image`, `image_prompt`, `image_generated_at`

---

### 5. ✅ Insufficient Disk Space

**Error Message**:
- "Check disk space and permissions"

**How to Fix**:

**Check disk space**:
```bash
# Linux/Mac
df -h

# Windows (PowerShell)
Get-Volume
```

**Free up space**:
- Delete old images: `rm uploads/services/service_*.jpg`
- Clear temp files
- Archive old data

**Minimum required**: 100MB free space

---

### 6. ✅ PHP Memory Limit Too Low

**Error Message**:
- Blank error or timeout

**How to Fix**:

Edit `php.ini`:

```ini
memory_limit = 256M
max_execution_time = 300
```

Then restart Apache.

---

### 7. ✅ API Endpoint File Missing

**Error Message**:
- HTTP 404 error
- "File not found"

**How to Fix**:

Verify file exists:
```bash
ls -la admin/api/generate_service_image.php
```

If missing, the file wasn't deployed. Re-upload:
- `/admin/api/generate_service_image.php`

---

## Step-by-Step Troubleshooting

### Step 1: Run Diagnostic
```
Visit: http://localhost/ModernPortFolio/diagnose_poster_error.php
```

### Step 2: Check Error Details
1. Open browser console (F12)
2. Go to Network tab
3. Click "AI Image" button
4. Look for failed request
5. Click on it and check Response tab
6. Read the error message

### Step 3: Check Server Logs
```bash
# Linux/Mac
tail -f /var/log/apache2/error.log

# Windows (XAMPP)
# Check: C:\xampp\apache\logs\error.log
```

### Step 4: Apply Fix
Based on diagnostic results, apply the appropriate fix from above.

### Step 5: Test Again
1. Clear browser cache (Ctrl+Shift+Delete)
2. Refresh page (F5)
3. Try generating poster again

---

## Complete Checklist

- [ ] GD library enabled (`php -m | grep gd`)
- [ ] uploads/services/ directory exists
- [ ] uploads/services/ is writable (755 or 777)
- [ ] Database columns exist (DESCRIBE services)
- [ ] API endpoint file exists
- [ ] Sufficient disk space (100MB+)
- [ ] PHP memory limit >= 128M
- [ ] Browser cache cleared
- [ ] Apache restarted (if php.ini changed)

---

## Test Image Generation

Run this PHP code to test:

```php
<?php
// Test GD Library
if (!extension_loaded('gd')) {
    die("GD not enabled");
}

// Create test image
$img = imagecreatetruecolor(100, 100);
$color = imagecolorallocate($img, 255, 0, 0);
imagefilledrectangle($img, 0, 0, 100, 100, $color);

// Save test image
if (imagejpeg($img, 'test.jpg', 90)) {
    echo "✓ Image created successfully";
    unlink('test.jpg');
} else {
    echo "✗ Failed to create image";
}

imagedestroy($img);
?>
```

---

## Error Messages & Solutions

| Error | Cause | Solution |
|-------|-------|----------|
| "GD library is not enabled" | GD not enabled | Enable in php.ini |
| "directory is not writable" | Wrong permissions | chmod 755 uploads/services/ |
| "Cannot create directory" | Parent dir not writable | Check parent permissions |
| "Image file was not created" | Disk full or permission | Check disk space, permissions |
| "Database update failed" | Missing columns | Run migration |
| "HTTP 500" | Generic server error | Check error logs |
| "HTTP 404" | File not found | Verify API file exists |

---

## Prevention Tips

1. **Regular Backups**
   ```bash
   mysqldump -u root -p portfolio_db > backup.sql
   cp -r uploads uploads_backup
   ```

2. **Monitor Disk Space**
   ```bash
   du -sh uploads/services/
   ```

3. **Check Logs Regularly**
   ```bash
   tail -f /var/log/apache2/error.log
   ```

4. **Test After Changes**
   - After updating php.ini
   - After changing permissions
   - After deploying new code

---

## Still Having Issues?

1. **Run diagnostic**: `diagnose_poster_error.php`
2. **Check error logs**: `/var/log/apache2/error.log`
3. **Check browser console**: F12 → Console tab
4. **Verify all checklist items**: See checklist above
5. **Try test image generation**: See test code above

---

## Contact Support

If still stuck, provide:
1. Diagnostic report output
2. Error log entries
3. Browser console errors
4. PHP version
5. Operating system
6. Steps to reproduce

---

## Quick Commands

```bash
# Enable GD (Linux)
sudo phpenmod gd
sudo systemctl restart apache2

# Fix permissions
chmod 755 uploads/services/

# Create directory
mkdir -p uploads/services/

# Check GD
php -m | grep gd

# Check disk space
df -h

# Run migration
mysql -u root -p portfolio_db < database/add_service_image.sql

# Check error logs
tail -f /var/log/apache2/error.log
```

---

**Status**: Comprehensive troubleshooting guide complete!
