# Service Image Generation with Gemini AI - Setup Guide

## Overview
This feature allows admins to add professional images to services using Gemini AI image generation. Admins can either upload images manually or use AI to generate them automatically.

## Features
- **Manual Image Upload**: Upload custom service images during service creation or editing
- **AI Poster Generation**: Generate professional landscape posters (1200x600px) with service title and summary
- **Professional Design**: Posters include gradient backgrounds, decorative elements, and readable typography
- **Automatic Fallback**: If no image is available, displays service icon in a gradient background
- **Responsive Display**: Images are displayed beautifully on the frontend services page with 2:1 aspect ratio

## Prerequisites
1. **GD Library**: PHP GD extension must be enabled (usually enabled by default)
2. **Database Migration**: The services table must have the new image columns
3. **Upload Directory**: Ensure `uploads/services/` directory exists with write permissions
4. **No External API Required**: Uses server-side image generation with GD library

## Setup Instructions

### Step 1: Run Database Migration
Execute the migration script to add image columns to the services table:

```bash
# Using MySQL CLI
mysql -u root -p portfolio_db < database/add_service_image.sql

# Or manually run these queries in phpMyAdmin:
ALTER TABLE services ADD COLUMN image VARCHAR(255) AFTER icon;
ALTER TABLE services ADD COLUMN image_prompt TEXT AFTER image;
ALTER TABLE services ADD COLUMN image_generated_at DATETIME AFTER image_prompt;
CREATE INDEX idx_image ON services(image);
```

### Step 2: Verify GD Library Installation
Check if GD library is enabled in your PHP installation:

```php
<?php
if (extension_loaded('gd')) {
    echo "GD Library is installed!";
} else {
    echo "GD Library is NOT installed!";
}
?>
```

If not enabled, enable it in `php.ini`:
- Uncomment `extension=gd` (or `extension=php_gd2.dll` on Windows)
- Restart Apache/PHP server

### Step 3: Verify Upload Directory
Ensure the upload directory exists and has proper permissions:

```bash
# Create directory if it doesn't exist
mkdir -p uploads/services/
chmod 755 uploads/services/
```

## Usage

### For Admins

#### Adding a Service with Image
1. Go to Admin Panel → Services Manager
2. Click "Add Service" button
3. Fill in service details (Title, Summary, Price, Duration)
4. **Option A - Manual Upload**: 
   - Click "Choose File" under "Service Image"
   - Select an image from your computer
5. **Option B - AI Generation**:
   - Create the service first without an image
   - Click the "AI Image" button on the service card
   - The system will generate an image based on the service title and summary
6. Click "Add Service (AI-Enhanced)"

#### Editing a Service with Image
1. Go to Admin Panel → Services Manager
2. Click "Edit" on the service card
3. Update service details as needed
4. To change the image:
   - Click "Choose File" and select a new image
   - Or leave blank to keep the current image
5. Click "Save Changes"

#### Generating AI Posters
1. Go to Admin Panel → Services Manager
2. Click the "AI Image" button on any service card
3. Confirm the action in the dialog
4. Wait for the poster to be generated (usually 1-2 seconds)
5. Page will auto-refresh to show the new landscape poster

**Poster Features**:
- **Size**: 1200x600px (landscape/2:1 aspect ratio)
- **Design**: Professional gradient background with decorative elements
- **Content**: Service title and summary text
- **Colors**: Blue gradient with purple accents
- **Typography**: Clear, readable fonts optimized for web

### For Users
- Visit the Services page to see all services with their images
- Images are displayed at the top of each service card
- If no image is available, a gradient background with the service icon is shown

## File Structure

### New/Modified Files
```
/admin/
  /api/
    generate_service_image.php    # New: Gemini AI image generation endpoint
  services.php                     # Modified: Added image upload and AI generation UI

/database/
  add_service_image.sql           # New: Database migration script

/services.php                      # Modified: Display service images on frontend

/uploads/
  /services/                       # New: Directory for storing service images
```

## API Endpoint Details

### Generate Service Poster
**Endpoint**: `/admin/api/generate_service_image.php`
**Method**: POST
**Authentication**: Admin login required

**Parameters**:
- `service_id` (int): ID of the service
- `service_title` (string): Title of the service
- `service_summary` (string): Summary/description of the service

**Response**:
```json
{
  "success": true,
  "message": "Service poster generated successfully",
  "image_path": "uploads/services/service_123_1234567890.jpg",
  "prompt_used": "Professional service poster for 'Service Title': Service summary..."
}
```

## Poster Generation Process

1. **Image Creation**: Creates a 1200x600px image using GD library
2. **Background**: Renders a gradient background (blue to darker blue)
3. **Decorative Elements**: Adds accent stripe and decorative circles
4. **Text Rendering**: 
   - Adds service title in large white text
   - Adds service summary in smaller gray text
   - Adds decorative line separator
5. **Storage**: Image is saved to `uploads/services/` directory as JPEG (90% quality)
6. **Database Update**: Service record is updated with image path and generation timestamp

## Troubleshooting

### Issue: "GD Library not available"
**Solution**: 
- Check if GD extension is enabled: `php -m | grep gd`
- Enable in `php.ini`: uncomment `extension=gd`
- Restart Apache/PHP server
- Verify with the test script above

### Issue: Image upload fails
**Solution**:
- Check file size (max 5MB)
- Verify file format (JPG, PNG, GIF, WebP)
- Ensure `uploads/services/` directory exists and is writable
- Check file permissions: `chmod 755 uploads/services/`

### Issue: Poster generation fails
**Solution**:
- Verify GD library is installed and enabled
- Check if `uploads/services/` directory is writable
- Check server error logs for detailed error messages
- Ensure service title and summary are not empty
- Try regenerating the poster

### Issue: Images not displaying on frontend
**Solution**:
- Verify image path in database is correct
- Check if image file exists in `uploads/services/`
- Clear browser cache (Ctrl+Shift+Delete)
- Check file permissions: `chmod 644 uploads/services/*.jpg`
- Verify BASE_URL is correctly configured

## Database Schema

### Services Table (Updated)
```sql
CREATE TABLE services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    icon VARCHAR(255),
    image VARCHAR(255),                    -- NEW: Image path
    image_prompt TEXT,                     -- NEW: AI prompt used
    image_generated_at DATETIME,           -- NEW: Generation timestamp
    summary TEXT,
    description TEXT,
    price VARCHAR(100),
    duration VARCHAR(100),
    is_active TINYINT(1) DEFAULT 1,
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_active (is_active),
    INDEX idx_order (display_order),
    INDEX idx_image (image)                -- NEW: Index for faster queries
) ENGINE=InnoDB;
```

## Security Considerations

1. **File Upload Validation**:
   - Only image files are accepted (JPEG, PNG, GIF, WebP)
   - Maximum file size: 5MB
   - Files are stored outside web root when possible

2. **API Security**:
   - Gemini API key is stored in database settings
   - API calls are made server-side only
   - CSRF token validation on all admin actions

3. **Access Control**:
   - Only authenticated admins can upload/generate images
   - Admin login required for all image operations

## Performance Optimization

1. **Image Caching**: Browser caches generated images
2. **Lazy Loading**: Consider implementing lazy loading for service images
3. **Image Optimization**: Generated images are optimized for web (90% JPEG quality)
4. **Database Indexing**: Image column is indexed for faster queries

## Best Practices

1. **Image Naming**: Use descriptive service titles for better AI-generated images
2. **Image Quality**: Ensure uploaded images are high quality (at least 400x300px)
3. **Consistency**: Use similar image styles for all services for a cohesive look
4. **Backup**: Regularly backup the `uploads/services/` directory
5. **Testing**: Test image generation with different service types

## Limitations

1. **GD Library Required**: Requires PHP GD extension to be enabled
2. **Image Size**: Generated posters are 1200x600px (landscape format)
3. **Font Rendering**: Uses built-in GD fonts (limited font options)
4. **No External API**: Doesn't require internet for poster generation
5. **Text Wrapping**: Long service titles/summaries are automatically wrapped

## Future Enhancements

- [ ] Batch image generation for multiple services
- [ ] Image editing/cropping tools
- [ ] Custom image size options
- [ ] Image optimization and compression
- [ ] CDN integration for faster delivery
- [ ] Multiple image support per service
- [ ] Image gallery/carousel on service detail page

## Support

For issues or questions:
1. Check the troubleshooting section above
2. Review error logs in browser console
3. Verify all configuration settings
4. Check database migration was applied correctly

## Version History

- **v1.0** (Current): Initial release with Gemini AI image generation and manual upload
