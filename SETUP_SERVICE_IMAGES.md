# Service Image Generation - Quick Setup Guide

## The Error You Got

```
Fatal error: Uncaught PDOException: SQLSTATE[42S22]: Column not found: 1054 
Unknown column 'image' in 'field list'
```

**Cause**: The database migration hasn't been run yet. The `image` column doesn't exist in the services table.

**Solution**: Run the migration (see below).

---

## Quick Setup (3 Steps)

### Step 1: Run Migration

**Option A: Easy Web Interface** (Recommended)
```
http://localhost/ModernPortFolio/run_migration.php
```
- Click "Run Migration Now" button
- Done! ✓

**Option B: Command Line**
```bash
mysql -u root -p portfolio_db < database/add_service_image.sql
```

**Option C: Manual SQL**
Open phpMyAdmin and run:
```sql
ALTER TABLE services ADD COLUMN image VARCHAR(255) AFTER icon;
ALTER TABLE services ADD COLUMN image_prompt TEXT AFTER image;
ALTER TABLE services ADD COLUMN image_generated_at DATETIME AFTER image_prompt;
CREATE INDEX idx_image ON services(image);
```

### Step 2: Verify GD Library

```bash
php -m | grep gd
```

Should output: `gd`

If not, enable in `php.ini`:
```ini
extension=gd
```

Then restart Apache.

### Step 3: Create Upload Directory

```bash
mkdir -p uploads/services/
chmod 755 uploads/services/
```

---

## Done! Now You Can:

1. **Add Services with Images**
   - Go to Admin → Services Manager
   - Click "Add Service"
   - Upload an image or leave blank
   - Click "Add Service"

2. **Generate AI Posters**
   - Go to Admin → Services Manager
   - Click "AI Image" on any service
   - Poster generates automatically

3. **View Services**
   - Go to Services page
   - See all services with images

---

## Troubleshooting

### Still Getting "Column not found" Error?

1. **Verify migration ran**:
   ```sql
   DESCRIBE services;
   ```
   Should show: `image`, `image_prompt`, `image_generated_at`

2. **If columns don't exist**:
   - Run migration again
   - Check for error messages
   - Verify database permissions

### GD Library Not Working?

1. **Check if enabled**:
   ```bash
   php -m | grep gd
   ```

2. **If not enabled**:
   - Windows: Edit `C:\xampp\php\php.ini`
   - Find: `;extension=gd`
   - Change to: `extension=gd`
   - Restart Apache

3. **Verify it works**:
   ```bash
   php -r "echo extension_loaded('gd') ? 'OK' : 'FAIL';"
   ```

### Upload Directory Issues?

```bash
# Create directory
mkdir -p uploads/services/

# Fix permissions
chmod 755 uploads/services/

# Verify
ls -la uploads/services/
```

---

## What Gets Added to Database

| Column | Type | Purpose |
|--------|------|---------|
| `image` | VARCHAR(255) | Path to image file |
| `image_prompt` | TEXT | AI prompt used for generation |
| `image_generated_at` | DATETIME | When image was generated |

---

## File Structure After Setup

```
ModernPortFolio/
├── admin/
│   ├── api/
│   │   └── generate_service_image.php  ← Image generation
│   └── services.php                     ← Admin interface
├── uploads/
│   └── services/                        ← Generated images stored here
│       ├── service_1_1234567890.jpg
│       ├── service_2_1234567891.jpg
│       └── ...
└── database/
    └── add_service_image.sql            ← Migration script
```

---

## Next Steps

1. ✅ Run migration
2. ✅ Verify GD library
3. ✅ Create upload directory
4. ✅ Go to Admin → Services Manager
5. ✅ Add a service with image
6. ✅ Click "AI Image" to generate poster
7. ✅ View on Services page

---

## Quick Commands

```bash
# Run migration
mysql -u root -p portfolio_db < database/add_service_image.sql

# Check GD
php -m | grep gd

# Create upload dir
mkdir -p uploads/services/
chmod 755 uploads/services/

# Verify columns
mysql -u root -p portfolio_db -e "DESCRIBE services;"

# Test image creation
php -r "echo extension_loaded('gd') ? 'GD OK' : 'GD FAIL';"
```

---

## Support

If you still have issues:

1. Run diagnostic: `http://localhost/ModernPortFolio/diagnose_poster_error.php`
2. Check error logs: `/var/log/apache2/error.log`
3. Read troubleshooting: `HTTP_500_ERROR_FIX.md`

---

**Status**: Setup guide complete! Follow the 3 steps above to get started.
