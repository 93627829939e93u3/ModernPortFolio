# Service Image Generation - Deployment Checklist

## Pre-Deployment

- [ ] Backup current database
  ```bash
  mysqldump -u root -p portfolio_db > backup_$(date +%Y%m%d_%H%M%S).sql
  ```

- [ ] Backup uploads directory
  ```bash
  cp -r uploads uploads_backup_$(date +%Y%m%d_%H%M%S)
  ```

- [ ] Review all modified files
  - [ ] /admin/services.php
  - [ ] /services.php

- [ ] Review all new files
  - [ ] /admin/api/generate_service_image.php
  - [ ] /database/add_service_image.sql

## Database Migration

- [ ] Run migration script
  ```bash
  mysql -u root -p portfolio_db < database/add_service_image.sql
  ```

- [ ] Verify columns added
  ```sql
  DESCRIBE services;
  ```
  Should show: image, image_prompt, image_generated_at

- [ ] Verify index created
  ```sql
  SHOW INDEX FROM services;
  ```
  Should show index on image column

## Server Configuration

- [ ] Verify PHP GD library is enabled
  ```bash
  php -m | grep gd
  ```
  
- [ ] If not enabled, edit php.ini
  ```ini
  extension=gd
  # or on Windows:
  extension=php_gd2.dll
  ```

- [ ] Restart Apache/PHP server
  ```bash
  # On Linux
  sudo systemctl restart apache2
  # or
  sudo service apache2 restart
  
  # On Windows (XAMPP)
  # Use XAMPP Control Panel to restart Apache
  ```

## Directory Setup

- [ ] Create uploads/services directory
  ```bash
  mkdir -p uploads/services/
  ```

- [ ] Set correct permissions
  ```bash
  chmod 755 uploads/services/
  ```

- [ ] Verify directory is writable
  ```bash
  touch uploads/services/.test
  rm uploads/services/.test
  ```

## Code Deployment

- [ ] Copy new files to server
  - [ ] /admin/api/generate_service_image.php
  - [ ] /database/add_service_image.sql
  - [ ] Documentation files (optional)

- [ ] Update existing files
  - [ ] /admin/services.php
  - [ ] /services.php

- [ ] Clear PHP opcache (if enabled)
  ```bash
  # Restart PHP-FPM or Apache
  sudo systemctl restart php-fpm
  ```

- [ ] Clear browser cache
  - [ ] Ctrl+Shift+Delete (or Cmd+Shift+Delete on Mac)
  - [ ] Select "All time"
  - [ ] Clear cache

## Testing

### Admin Panel Tests
- [ ] Login to admin panel
- [ ] Go to Services Manager
- [ ] Verify existing services display correctly
- [ ] Click "AI Image" button on a service
  - [ ] Confirm dialog appears
  - [ ] Poster generates successfully
  - [ ] Page refreshes with new image
  - [ ] Image displays correctly

- [ ] Test manual image upload
  - [ ] Click "Edit" on a service
  - [ ] Upload an image file
  - [ ] Click "Save Changes"
  - [ ] Verify image displays

- [ ] Test adding new service with image
  - [ ] Click "Add Service"
  - [ ] Fill in title, summary, price, duration
  - [ ] Upload an image
  - [ ] Click "Add Service (AI-Enhanced)"
  - [ ] Verify service created with image

### Frontend Tests
- [ ] Visit /services.php
- [ ] Verify all services display
- [ ] Verify images display correctly
- [ ] Verify fallback gradient shows when no image
- [ ] Test responsive design on mobile
- [ ] Test responsive design on tablet
- [ ] Test responsive design on desktop

### Error Handling Tests
- [ ] Try uploading non-image file (should fail)
- [ ] Try uploading file > 5MB (should fail)
- [ ] Try generating image without GD library (should show error)
- [ ] Check error logs for any warnings

### Database Tests
- [ ] Query services with images
  ```sql
  SELECT id, title, image FROM services WHERE image IS NOT NULL;
  ```

- [ ] Query services without images
  ```sql
  SELECT id, title FROM services WHERE image IS NULL;
  ```

- [ ] Verify image paths are correct
- [ ] Verify timestamps are set correctly

## Performance Testing

- [ ] Measure poster generation time (should be 1-2 seconds)
- [ ] Check image file sizes (should be 50-100KB)
- [ ] Monitor server CPU during generation
- [ ] Monitor server memory usage
- [ ] Check database query performance

## Security Testing

- [ ] Verify non-admin users cannot access generation endpoint
- [ ] Verify CSRF token is required
- [ ] Verify file type validation works
- [ ] Verify file size validation works
- [ ] Check for any PHP warnings or errors
- [ ] Review error logs for security issues

## Browser Compatibility Testing

- [ ] Chrome (latest)
- [ ] Firefox (latest)
- [ ] Safari (latest)
- [ ] Edge (latest)
- [ ] Mobile Chrome
- [ ] Mobile Safari

## Post-Deployment

- [ ] Monitor error logs for 24 hours
  ```bash
  tail -f /var/log/apache2/error.log
  ```

- [ ] Check disk space usage
  ```bash
  df -h
  du -sh uploads/services/
  ```

- [ ] Verify backups are in place
  ```bash
  ls -lah backup*.sql
  ls -lah uploads_backup_*
  ```

- [ ] Document any issues encountered
- [ ] Update team on deployment status
- [ ] Create rollback plan if needed

## Rollback Plan

If issues occur:

1. **Restore Database**
   ```bash
   mysql -u root -p portfolio_db < backup_YYYYMMDD_HHMMSS.sql
   ```

2. **Restore Files**
   ```bash
   # Restore admin/services.php
   git checkout admin/services.php
   
   # Restore services.php
   git checkout services.php
   
   # Remove new files
   rm admin/api/generate_service_image.php
   ```

3. **Restore Uploads**
   ```bash
   rm -rf uploads/services/
   cp -r uploads_backup_YYYYMMDD_HHMMSS uploads/services/
   ```

4. **Clear Cache**
   - Clear browser cache
   - Restart Apache/PHP

## Documentation

- [ ] Update team wiki/documentation
- [ ] Add feature to changelog
- [ ] Update user guide
- [ ] Create support ticket template for issues
- [ ] Document any customizations made

## Monitoring

- [ ] Set up monitoring for:
  - [ ] Disk space (uploads/services/)
  - [ ] Database size
  - [ ] Error logs
  - [ ] Performance metrics

- [ ] Create alerts for:
  - [ ] Disk space > 80%
  - [ ] Database errors
  - [ ] PHP warnings
  - [ ] Generation failures

## Sign-Off

- [ ] Developer: _________________ Date: _______
- [ ] QA Tester: ________________ Date: _______
- [ ] Project Manager: __________ Date: _______
- [ ] Deployment Approved: YES / NO

## Notes

```
[Space for deployment notes]




```

## Support Contact

For issues during deployment:
- Check SERVICE_IMAGE_GENERATION_GUIDE.md
- Check SERVICE_IMAGE_QUICK_REFERENCE.md
- Review error logs
- Contact development team

---

**Deployment Date**: _______________
**Deployed By**: ___________________
**Version**: 1.0
**Status**: [ ] Successful [ ] Partial [ ] Failed
