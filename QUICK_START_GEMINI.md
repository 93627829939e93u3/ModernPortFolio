# Quick Start - Gemini AI Image Generation

## 5-Minute Setup

### Step 1: Get API Key (2 minutes)
```
https://makersuite.google.com/app/apikey
→ Click "Create API Key"
→ Copy the key
```

### Step 2: Add to Admin Settings (1 minute)
1. Admin Panel → Settings
2. Paste API key in "AI API Key" field
3. Save

### Step 3: Enable GD Library (1 minute)

**Windows**:
- Edit: `C:\xampp\php\php.ini`
- Find: `;extension=gd`
- Change to: `extension=gd`
- Restart Apache

**Linux**:
```bash
sudo phpenmod gd && sudo systemctl restart apache2
```

### Step 4: Create Directory (1 minute)
```bash
mkdir -p uploads/services/
chmod 755 uploads/services/
```

### Step 5: Test It!
1. Admin → Services Manager
2. Click "AI Image" on any service
3. Wait 5-10 seconds
4. Done! ✓

---

## That's It!

Your services now have AI-generated images! 🎉

---

## Troubleshooting

**API key error?**
- Check it's in Admin Settings
- Get new key: https://makersuite.google.com/app/apikey

**GD library error?**
- Enable in php.ini
- Restart Apache

**Directory error?**
```bash
mkdir -p uploads/services/
chmod 755 uploads/services/
```

**Still not working?**
- Run: `http://localhost/ModernPortFolio/fix_poster_generation.php`
- Check error logs

---

## What You Get

✅ AI-generated service descriptions
✅ Beautiful landscape posters (1200x600px)
✅ Professional typography
✅ Automatic image generation
✅ Stored in database

---

## Costs

**Free Tier**: 1500 images per day
**Typical Cost**: $0.001 - $0.005 per image

---

**Ready?** Go to Admin → Services Manager and click "AI Image"! 🚀
