# Service Image Generation - Troubleshooting Guide

## Common Issues & Solutions

### Issue 1: "Please enter Service Title first" appears when trying to generate summary

**Problem**: The "Generate with AI" button shows an alert even after entering the title.

**Solutions**:

1. **Make sure title field is not empty**
   - Click in the title input field
   - Type the service title
   - Wait a moment before clicking "Generate with AI"

2. **Clear the field and try again**
   - Delete all text in the title field
   - Type the title again
   - Click "Generate with AI"

3. **Check browser console for errors**
   - Press F12 to open Developer Tools
   - Go to Console tab
   - Look for any red error messages
   - Report the error if you see one

4. **Try a different browser**
   - Chrome, Firefox, Safari, or Edge
   - Clear browser cache first (Ctrl+Shift+Delete)

### Issue 2: "Generate with AI" button doesn't work

**Problem**: Clicking the button does nothing or shows an error.

**Solutions**:

1. **Verify API endpoint exists**
   - Check if `/admin/api/generate_stream.php` file exists
   - If not, the AI description generation won't work
   - This is separate from image generation

2. **Check browser console**
   - Press F12
   - Go to Console tab
   - Look for error messages
   - Check Network tab to see API calls

3. **Verify AI API is configured**
   - Go to Admin Settings
   - Check if AI API key is set
   - If not, AI features won't work

### Issue 3: "Generate Image" button doesn't work

**Problem**: Clicking "AI Image" button shows error or nothing happens.

**Solutions**:

1. **Verify GD library is enabled**
   ```bash
   php -m | grep gd
   ```
   If no output, enable in php.ini:
   ```ini
   extension=gd
   ```
   Then restart Apache

2. **Check uploads/services/ directory exists**
   ```bash
   ls -la uploads/services/
   ```
   If not, create it:
   ```bash
   mkdir -p uploads/services/
   chmod 755 uploads/services/
   ```

3. **Verify directory permissions**
   ```bash
   chmod 755 uploads/services/
   ```

4. **Check error logs**
   ```bash
   tail -f /var/log/apache2/error.log
   ```
   Look for PHP errors related to image generation

5. **Check browser console**
   - Press F12
   - Go to Console tab
   - Look for error messages
   - Check Network tab for failed requests

### Issue 4: Image generates but doesn't display

**Problem**: Poster is generated but doesn't show on the page.

**Solutions**:

1. **Clear browser cache**
   - Press Ctrl+Shift+Delete
   - Select "All time"
   - Clear cache
   - Refresh page

2. **Verify image file exists**
   ```bash
   ls -la uploads/services/
   ```
   Should show generated image files

3. **Check image file permissions**
   ```bash
   chmod 644 uploads/services/*.jpg
   ```

4. **Verify database was updated**
   ```sql
   SELECT id, title, image FROM services WHERE id = [service_id];
   ```
   Should show image path like: `uploads/services/service_1_1234567890.jpg`

5. **Check BASE_URL configuration**
   - Open `/config/config.php`
   - Verify `BASE_URL` is correct
   - Should be: `http://localhost/ModernPortFolio/`

### Issue 5: "Undefined array key 'image'" warning

**Problem**: PHP warning appears on services page.

**Solutions**:

1. **Run database migration**
   ```bash
   mysql -u root -p portfolio_db < database/add_service_image.sql
   ```

2. **Verify columns were added**
   ```sql
   DESCRIBE services;
   ```
   Should show: image, image_prompt, image_generated_at

3. **Clear PHP opcache**
   - Restart Apache: `sudo systemctl restart apache2`
   - Or restart XAMPP Apache

### Issue 6: Image generation is slow

**Problem**: Poster takes more than 5 seconds to generate.

**Solutions**:

1. **Check server resources**
   ```bash
   top
   ```
   Look for CPU and memory usage

2. **Check disk space**
   ```bash
   df -h
   ```
   Ensure enough free space

3. **Verify GD library is working efficiently**
   - Try generating a simple test image
   - Check if issue is specific to certain services

4. **Check for other processes**
   - Look for background jobs that might be running
   - Check if database is slow

### Issue 7: File upload fails

**Problem**: Uploading a custom image doesn't work.

**Solutions**:

1. **Check file size**
   - Maximum: 5MB
   - Reduce image size if needed

2. **Check file format**
   - Supported: JPEG, PNG, GIF, WebP
   - Convert if using different format

3. **Verify upload directory permissions**
   ```bash
   chmod 755 uploads/services/
   ```

4. **Check PHP upload limits**
   - Open `php.ini`
   - Check: `upload_max_filesize = 10M`
   - Check: `post_max_size = 10M`
   - Restart Apache if changed

5. **Check browser console for errors**
   - Press F12
   - Go to Console tab
   - Look for error messages

### Issue 8: Database migration fails

**Problem**: Running migration script shows error.

**Solutions**:

1. **Verify database connection**
   ```bash
   mysql -u root -p -e "USE portfolio_db; SHOW TABLES;"
   ```

2. **Check if columns already exist**
   ```sql
   DESCRIBE services;
   ```
   If columns exist, migration already ran

3. **Run migration manually**
   ```sql
   ALTER TABLE services ADD COLUMN image VARCHAR(255) AFTER icon;
   ALTER TABLE services ADD COLUMN image_prompt TEXT AFTER image;
   ALTER TABLE services ADD COLUMN image_generated_at DATETIME AFTER image_prompt;
   CREATE INDEX idx_image ON services(image);
   ```

4. **Check for syntax errors**
   - Verify SQL file is not corrupted
   - Try running queries one by one

### Issue 9: Admin can't see "AI Image" button

**Problem**: The "AI Image" button doesn't appear on service cards.

**Solutions**:

1. **Verify admin is logged in**
   - Check if you're in the admin panel
   - Login if needed

2. **Refresh the page**
   - Press F5 or Ctrl+R
   - Clear cache (Ctrl+Shift+Delete)

3. **Check if services exist**
   - Go to Services Manager
   - Verify services are listed
   - If no services, create one first

4. **Check browser console**
   - Press F12
   - Look for JavaScript errors
   - Check if page loaded correctly

### Issue 10: Poster text is cut off or overlapping

**Problem**: Service title or summary text doesn't display correctly on poster.

**Solutions**:

1. **Use shorter titles**
   - Titles longer than 40 characters may wrap
   - Keep titles concise

2. **Use shorter summaries**
   - Summaries are limited to 120 characters
   - Keep summaries brief

3. **Regenerate the poster**
   - Click "AI Image" button again
   - New poster will be generated with better text wrapping

4. **Check image file**
   - Open generated image in image viewer
   - Verify text is visible
   - If not, report issue

## Quick Diagnostic Checklist

```
[ ] GD library enabled: php -m | grep gd
[ ] uploads/services/ exists: ls -la uploads/services/
[ ] Directory writable: touch uploads/services/.test
[ ] Database columns exist: DESCRIBE services;
[ ] Service has title: Check admin panel
[ ] Service has summary: Check admin panel
[ ] Browser cache cleared: Ctrl+Shift+Delete
[ ] Page refreshed: F5
[ ] Console checked for errors: F12
[ ] Error logs checked: tail -f /var/log/apache2/error.log
```

## Getting Help

If you're still having issues:

1. **Check the logs**
   ```bash
   tail -f /var/log/apache2/error.log
   tail -f /var/log/apache2/access.log
   ```

2. **Check browser console**
   - Press F12
   - Go to Console tab
   - Copy any error messages

3. **Check database**
   ```sql
   SELECT * FROM services LIMIT 1;
   ```

4. **Review documentation**
   - SERVICE_IMAGE_GENERATION_GUIDE.md
   - SERVICE_IMAGE_QUICK_REFERENCE.md
   - SERVICE_IMAGE_EXAMPLES.md

5. **Contact support**
   - Provide error messages
   - Provide steps to reproduce
   - Provide browser/OS information

## Common Error Messages

| Error | Cause | Solution |
|-------|-------|----------|
| "Call to undefined function imagecreatetruecolor()" | GD not enabled | Enable GD in php.ini |
| "Permission denied" | Directory not writable | chmod 755 uploads/services/ |
| "File not found" | Image file missing | Regenerate poster |
| "HTTP error, status = 404" | Endpoint not found | Check file exists |
| "HTTP error, status = 500" | Server error | Check error logs |
| "Undefined array key 'image'" | Column missing | Run database migration |

## Performance Tips

1. **Generate posters in batches**
   - Generate for multiple services at once
   - Avoid generating during peak hours

2. **Monitor disk space**
   ```bash
   du -sh uploads/services/
   ```

3. **Clean up old images**
   ```bash
   find uploads/services/ -mtime +30 -delete
   ```

4. **Optimize images**
   - Use JPEG format (already done)
   - Keep quality at 90% (already set)

## Prevention Tips

1. **Regular backups**
   ```bash
   mysqldump -u root -p portfolio_db > backup.sql
   cp -r uploads uploads_backup
   ```

2. **Monitor error logs**
   - Check logs daily
   - Set up alerts for errors

3. **Test after updates**
   - Test image generation
   - Test image display
   - Test upload functionality

4. **Keep documentation updated**
   - Document any customizations
   - Keep setup notes
   - Record any issues and solutions
