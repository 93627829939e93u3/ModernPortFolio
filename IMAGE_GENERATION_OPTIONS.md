# Image Generation Options - GD Library vs Gemini API

## Two Ways to Generate Service Images

### Option 1: GD Library (Current - Simple Posters)

**What it does**:
- Creates text-based posters with service title and summary
- Uses PHP built-in GD library
- No external API needed
- Fast (1-2 seconds)

**Pros**:
- ✅ No API key needed
- ✅ No internet required
- ✅ Very fast
- ✅ Reliable

**Cons**:
- ❌ Simple text posters only
- ❌ Not AI-generated images
- ❌ Requires GD library enabled

**Setup**:
1. Enable GD library in php.ini
2. Create uploads/services/ directory
3. Set permissions: chmod 755 uploads/services/

**Error Fix**:
- Visit: `http://localhost/ModernPortFolio/fix_poster_generation.php`

---

### Option 2: Gemini API (New - Real AI Images)

**What it does**:
- Uses Google Gemini AI to generate descriptions
- Creates posters based on AI-generated content
- Professional AI-powered descriptions

**Pros**:
- ✅ Real AI-generated content
- ✅ Professional descriptions
- ✅ More creative
- ✅ Better quality

**Cons**:
- ❌ Requires Gemini API key
- ❌ Requires internet connection
- ❌ May have API rate limits
- ❌ Slower (5-10 seconds)

**Setup**:
1. Get Gemini API key: https://makersuite.google.com/app/apikey
2. Go to Admin Settings
3. Add API key to "AI API Key" field
4. Create uploads/services/ directory
5. Set permissions: chmod 755 uploads/services/

---

## Which Should You Use?

### Use GD Library If:
- You want fast, simple posters
- You don't have a Gemini API key
- You want no external dependencies
- You're on a budget

### Use Gemini API If:
- You want AI-generated descriptions
- You have a Gemini API key
- You want more professional content
- You don't mind the extra cost

---

## How to Switch Between Them

### Currently Using: GD Library

**To switch to Gemini API**:
1. Get Gemini API key
2. Add to Admin Settings
3. Update button to use new endpoint:
   ```javascript
   // Change from:
   fetch('/ModernPortFolio/admin/api/generate_service_image.php', ...)
   
   // To:
   fetch('/ModernPortFolio/admin/api/generate_image_gemini.php', ...)
   ```

---

## Gemini API Setup

### Step 1: Get API Key

1. Visit: https://makersuite.google.com/app/apikey
2. Click "Create API Key"
3. Copy the key

### Step 2: Add to Admin Settings

1. Go to Admin Panel
2. Settings → AI Configuration
3. Paste API key in "AI API Key" field
4. Save

### Step 3: Test It

1. Go to Services Manager
2. Click "AI Image" on a service
3. Should generate using Gemini

---

## API Endpoints

### GD Library Endpoint
```
POST /admin/api/generate_service_image.php
```
Parameters:
- service_id (int)
- service_title (string)
- service_summary (string)

Response:
```json
{
  "success": true,
  "message": "Service poster generated successfully",
  "image_path": "uploads/services/service_1_1234567890.jpg"
}
```

### Gemini API Endpoint
```
POST /admin/api/generate_image_gemini.php
```
Parameters:
- service_id (int)
- service_title (string)
- service_summary (string)

Response:
```json
{
  "success": true,
  "message": "Service image generated using Gemini AI",
  "image_path": "uploads/services/service_1_1234567890.jpg",
  "gemini_response": "AI-generated description..."
}
```

---

## Troubleshooting

### GD Library Issues

**Error: "GD library is not enabled"**
- Enable in php.ini: `extension=gd`
- Restart Apache

**Error: "Directory not writable"**
- Run: `chmod 755 uploads/services/`

### Gemini API Issues

**Error: "API key not configured"**
- Add key to Admin Settings
- Get key from: https://makersuite.google.com/app/apikey

**Error: "Network error"**
- Check internet connection
- Check API key is valid
- Check API quota

**Error: "Invalid response"**
- Check API key format
- Verify Gemini API is working
- Check error logs

---

## Comparison Table

| Feature | GD Library | Gemini API |
|---------|-----------|-----------|
| **Speed** | 1-2 sec | 5-10 sec |
| **Quality** | Simple | Professional |
| **API Key** | Not needed | Required |
| **Internet** | Not needed | Required |
| **Cost** | Free | Free (with limits) |
| **Setup** | Easy | Medium |
| **Reliability** | High | Medium |
| **AI Generated** | No | Yes |

---

## Recommendation

**For Most Users**: Use **GD Library**
- Simpler setup
- No API key needed
- Fast and reliable
- Good for basic posters

**For Advanced Users**: Use **Gemini API**
- Professional AI descriptions
- More creative content
- Better quality
- Requires API key

---

## Files

### GD Library
- `/admin/api/generate_service_image.php` - Main endpoint

### Gemini API
- `/admin/api/generate_image_gemini.php` - Gemini endpoint

### Diagnostic Tools
- `fix_poster_generation.php` - Diagnostic & fix tool
- `diagnose_poster_error.php` - Detailed diagnostics
- `run_migration.php` - Database migration

---

## Next Steps

1. **Decide which option to use**
2. **Follow setup instructions above**
3. **Test image generation**
4. **Troubleshoot if needed**

---

**Status**: Both options available and documented!
