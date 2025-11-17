# Gemini AI Image Generation - Complete Setup Guide

## What This Does

Uses **Google Gemini AI** to generate professional AI-powered descriptions and creates beautiful landscape posters for your services.

**Features**:
- ✅ AI-generated service descriptions
- ✅ Professional landscape posters (1200x600px)
- ✅ Automatic image generation
- ✅ Beautiful gradient backgrounds
- ✅ Decorative elements and typography

---

## Prerequisites

1. **Gemini API Key** (Free)
2. **GD Library** enabled in PHP
3. **uploads/services/** directory with write permissions
4. **Database migration** completed

---

## Step 1: Get Gemini API Key

### Option A: Free Gemini API (Recommended)

1. Visit: https://makersuite.google.com/app/apikey
2. Click **"Create API Key"**
3. Select your project (or create new)
4. Click **"Create API Key in existing project"**
5. Copy the API key
6. Keep it safe!

**Free Tier Limits**:
- 60 requests per minute
- 1500 requests per day
- Completely free

### Option B: Google Cloud Console

1. Go to: https://console.cloud.google.com
2. Create new project
3. Enable Generative AI API
4. Create API key
5. Copy the key

---

## Step 2: Add API Key to Admin Settings

1. Go to **Admin Panel**
2. Click **Settings**
3. Find **"AI Configuration"** section
4. Paste your API key in **"AI API Key"** field
5. Click **Save**

**Verify it's saved**:
- Check database: `SELECT * FROM settings WHERE setting_key = 'ai_api_key';`

---

## Step 3: Enable GD Library

### Windows (XAMPP)

1. Open: `C:\xampp\php\php.ini`
2. Find: `;extension=gd`
3. Remove semicolon: `extension=gd`
4. Save file
5. Restart Apache

### Linux

```bash
sudo phpenmod gd
sudo systemctl restart apache2
```

### Verify

```bash
php -m | grep gd
```

Should output: `gd`

---

## Step 4: Create Upload Directory

```bash
mkdir -p uploads/services/
chmod 755 uploads/services/
```

**Verify**:
```bash
ls -la uploads/services/
```

---

## Step 5: Run Database Migration

If you haven't already:

```bash
mysql -u root -p portfolio_db < database/add_service_image.sql
```

Or visit: `http://localhost/ModernPortFolio/run_migration.php`

---

## Step 6: Test It!

1. Go to **Admin Panel → Services Manager**
2. Click **"AI Image"** on any service
3. Confirm dialog
4. Wait for generation (5-10 seconds)
5. Page refreshes with new image
6. Done! ✓

---

## How It Works

### Flow Diagram

```
Admin clicks "AI Image"
    ↓
Sends service title & summary to Gemini API
    ↓
Gemini generates professional description
    ↓
Creates beautiful poster with GD library
    ↓
Saves image to uploads/services/
    ↓
Updates database
    ↓
Page refreshes with new image
```

### What Gets Generated

1. **AI Description**: Gemini creates professional service description
2. **Poster Image**: 1200x600px landscape with:
   - Gradient blue background
   - Service title
   - AI-generated description
   - Decorative elements
   - Professional typography

---

## API Endpoints

### Gemini Image Generation
```
POST /admin/api/generate_image_with_gemini.php
```

**Parameters**:
```json
{
  "service_id": 1,
  "service_title": "Web Development",
  "service_summary": "Professional web development services"
}
```

**Response**:
```json
{
  "success": true,
  "message": "Service image generated using Gemini AI",
  "image_path": "uploads/services/service_1_1234567890.jpg",
  "ai_description": "Professional web development..."
}
```

---

## Troubleshooting

### Error: "API key not configured"

**Solution**:
1. Go to Admin Settings
2. Add Gemini API key
3. Save settings
4. Try again

### Error: "Gemini API error"

**Causes**:
- Invalid API key
- API quota exceeded
- Network error

**Solutions**:
1. Verify API key is correct
2. Check quota: https://makersuite.google.com/app/apikey
3. Check internet connection
4. Wait a few minutes and try again

### Error: "GD library is not enabled"

**Solution**:
1. Enable GD in php.ini
2. Restart Apache
3. Verify: `php -m | grep gd`

### Error: "Directory not writable"

**Solution**:
```bash
chmod 755 uploads/services/
```

### Error: "Cannot create directory"

**Solution**:
```bash
mkdir -p uploads/services/
chmod 755 uploads/services/
```

### Slow Generation (10+ seconds)

**Causes**:
- Gemini API is slow
- Network latency
- Server load

**Solutions**:
- This is normal, Gemini takes 5-10 seconds
- Check internet connection
- Try during off-peak hours

---

## File Structure

```
ModernPortFolio/
├── admin/
│   ├── api/
│   │   ├── generate_service_image.php      ← GD Library (fallback)
│   │   └── generate_image_with_gemini.php  ← Gemini AI (new)
│   └── services.php                         ← Updated to use Gemini
├── uploads/
│   └── services/                            ← Generated images
│       ├── service_1_1234567890.jpg
│       ├── service_2_1234567891.jpg
│       └── ...
└── config/
    └── config.php                           ← API key stored in DB
```

---

## API Key Security

**Best Practices**:
- ✅ Store in database (encrypted if possible)
- ✅ Use environment variables (optional)
- ✅ Restrict API key in Google Console
- ✅ Never commit to git
- ✅ Rotate periodically

**Restrict API Key**:
1. Go to: https://console.cloud.google.com
2. Select your project
3. Go to Credentials
4. Click your API key
5. Set restrictions:
   - API restrictions: Generative Language API
   - HTTP referrers: your-domain.com

---

## Costs

**Gemini API Pricing**:
- Free tier: 60 requests/minute, 1500/day
- Paid tier: $0.075 per 1M input tokens, $0.30 per 1M output tokens

**Typical Cost**:
- 1 image generation: ~0.001 - 0.005 USD
- 100 images: ~$0.10 - $0.50
- 1000 images: ~$1 - $5

---

## Comparison: GD Library vs Gemini

| Feature | GD Library | Gemini API |
|---------|-----------|-----------|
| **Speed** | 1-2 sec | 5-10 sec |
| **Quality** | Simple text | AI-powered |
| **API Key** | Not needed | Required |
| **Cost** | Free | Free (with limits) |
| **Setup** | Easy | Medium |
| **Internet** | Not needed | Required |
| **AI Content** | No | Yes |

---

## Quick Commands

```bash
# Get API key
# Visit: https://makersuite.google.com/app/apikey

# Enable GD (Linux)
sudo phpenmod gd && sudo systemctl restart apache2

# Create upload directory
mkdir -p uploads/services/
chmod 755 uploads/services/

# Check GD
php -m | grep gd

# Run migration
mysql -u root -p portfolio_db < database/add_service_image.sql

# Check API key in database
mysql -u root -p portfolio_db -e "SELECT * FROM settings WHERE setting_key = 'ai_api_key';"
```

---

## Next Steps

1. ✅ Get Gemini API key
2. ✅ Add to Admin Settings
3. ✅ Enable GD library
4. ✅ Create upload directory
5. ✅ Run migration
6. ✅ Test image generation
7. ✅ Enjoy AI-powered images!

---

## Support

**Diagnostic Tools**:
- `fix_poster_generation.php` - Check all settings
- `diagnose_poster_error.php` - Detailed diagnostics
- `run_migration.php` - Database migration

**Documentation**:
- `IMAGE_GENERATION_OPTIONS.md` - GD vs Gemini comparison
- `FINAL_POSTER_FIX.md` - Troubleshooting guide
- `SETUP_SERVICE_IMAGES.md` - General setup

---

## Files

**New Endpoint**:
- `/admin/api/generate_image_with_gemini.php` - Gemini image generation

**Updated**:
- `/admin/services.php` - Now uses Gemini endpoint

---

**Status**: Gemini AI image generation ready! 🚀
