# Service Image Generation - Quick Reference

## Quick Start

### 1. Database Setup (One-time)
```sql
ALTER TABLE services ADD COLUMN image VARCHAR(255) AFTER icon;
ALTER TABLE services ADD COLUMN image_prompt TEXT AFTER image;
ALTER TABLE services ADD COLUMN image_generated_at DATETIME AFTER image_prompt;
CREATE INDEX idx_image ON services(image);
```

### 2. Check GD Library
```bash
php -m | grep gd
```

If not installed, enable in `php.ini`:
```ini
extension=gd
```

### 3. Create Upload Directory
```bash
mkdir -p uploads/services/
chmod 755 uploads/services/
```

## Admin Usage

### Generate Poster for Service
1. Admin Panel → Services Manager
2. Click **"AI Image"** button on service card
3. Confirm dialog
4. Page auto-refreshes with new poster

### Upload Custom Image
1. Admin Panel → Services Manager
2. Click **"Edit"** on service card
3. Select image file under "Service Image"
4. Click **"Save Changes"**

### Add Service with Image
1. Admin Panel → Services Manager
2. Click **"Add Service"**
3. Fill in Title, Summary, Price, Duration
4. (Optional) Select image file
5. Click **"Add Service (AI-Enhanced)"**

## Poster Specifications

| Property | Value |
|----------|-------|
| **Dimensions** | 1200x600px |
| **Aspect Ratio** | 2:1 (landscape) |
| **Format** | JPEG |
| **Quality** | 90% |
| **Background** | Blue gradient |
| **Accents** | Purple decorative elements |
| **Content** | Title + Summary text |

## File Locations

| File | Purpose |
|------|---------|
| `/admin/api/generate_service_image.php` | Poster generation endpoint |
| `/admin/services.php` | Admin services manager |
| `/services.php` | Frontend services display |
| `/uploads/services/` | Generated poster storage |
| `/database/add_service_image.sql` | Database migration |

## Troubleshooting

| Issue | Solution |
|-------|----------|
| GD not found | Enable in php.ini, restart server |
| Upload fails | Check directory permissions (755) |
| Poster not showing | Clear cache, verify file exists |
| Generation error | Check error logs, verify GD enabled |

## Database Fields

```sql
-- New columns added to services table
image VARCHAR(255)              -- Path to generated/uploaded image
image_prompt TEXT               -- Description used for generation
image_generated_at DATETIME     -- When poster was generated
```

## API Response

### Success
```json
{
  "success": true,
  "message": "Service poster generated successfully",
  "image_path": "uploads/services/service_1_1234567890.jpg",
  "prompt_used": "Professional service poster for 'Web Design': ..."
}
```

### Error
```json
{
  "error": "Service not found"
}
```

## Frontend Display

Services are displayed with:
- **Landscape poster** (if image exists)
- **Gradient background** (if no image)
- **2:1 aspect ratio** maintained
- **Responsive** on all devices

## Performance

- **Generation Time**: ~1-2 seconds per poster
- **Image Size**: ~50-100KB per poster
- **No API calls**: Uses server-side GD library
- **No external dependencies**: Works offline

## Security

- Admin authentication required
- CSRF token validation
- File type validation on upload
- File size limits (5MB max)
- Stored outside web root when possible

## Tips

1. **Better Titles**: Use clear, descriptive service titles
2. **Summaries**: Keep summaries concise (120 chars max)
3. **Consistency**: Generate posters for all services
4. **Backup**: Regularly backup `uploads/services/`
5. **Testing**: Test with different service types

## Common Commands

```bash
# Check GD status
php -r "echo extension_loaded('gd') ? 'GD Enabled' : 'GD Disabled';"

# Create upload directory
mkdir -p uploads/services/ && chmod 755 uploads/services/

# List generated posters
ls -lah uploads/services/

# Remove all posters (careful!)
rm uploads/services/service_*.jpg

# Check file permissions
stat uploads/services/
```

## Support

For issues:
1. Check troubleshooting section above
2. Verify GD library is enabled
3. Check directory permissions
4. Review server error logs
5. Ensure database migration was applied
