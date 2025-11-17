# Windows Setup Guide - Gemini Image Generation

## For Windows Users (XAMPP)

This guide is specifically for Windows with XAMPP.

---

## Step 1: Get Gemini API Key

1. **Open your browser** and go to:
   ```
   https://makersuite.google.com/app/apikey
   ```

2. **Click "Create API Key"**

3. **Select your project** (or create new)

4. **Click "Create API Key in existing project"**

5. **Copy the API key** (long string of characters)

6. **Keep it safe!**

---

## Step 2: Add API Key to Admin Settings

1. **Go to Admin Panel**
   ```
   http://localhost/ModernPortFolio/admin/
   ```

2. **Click Settings** (or go to Admin → Settings)

3. **Find "AI Configuration" section**

4. **Find "AI API Key" field**

5. **Paste your API key** (the long string you copied)

6. **Click Save**

**Verify it saved**:
- Refresh the page
- The field should still have your key

---

## Step 3: Enable GD Library

### Method 1: Edit php.ini (Recommended)

1. **Open File Explorer**

2. **Navigate to**: `C:\xampp\php\`

3. **Find file**: `php.ini`

4. **Right-click** → **Open with** → **Notepad**

5. **Press Ctrl+F** to find

6. **Search for**: `;extension=gd`

7. **Find the line** that says `;extension=gd`

8. **Remove the semicolon** at the start
   - **Before**: `;extension=gd`
   - **After**: `extension=gd`

9. **Press Ctrl+S** to save

10. **Close Notepad**

### Method 2: Restart Apache

1. **Open XAMPP Control Panel**

2. **Find Apache**

3. **Click "Stop"** (if running)

4. **Wait 2 seconds**

5. **Click "Start"**

6. **Wait for it to start** (should turn green)

### Verify GD is Enabled

1. **Open browser**

2. **Go to**: `http://localhost/phpmyadmin/`

3. **Look for "PHP Version" at bottom**

4. **Click on it** (or look for phpinfo)

5. **Search for "gd"** on the page

6. **Should see "GD Support enabled"**

---

## Step 4: Create Upload Directory

The directory should already exist, but let's verify:

1. **Open File Explorer**

2. **Navigate to**: `C:\xampp\htdocs\ModernPortFolio\`

3. **Look for folder**: `uploads`

4. **If it doesn't exist**:
   - Right-click in empty space
   - Select "New" → "Folder"
   - Name it: `uploads`

5. **Open the `uploads` folder**

6. **Look for folder**: `services`

7. **If it doesn't exist**:
   - Right-click in empty space
   - Select "New" → "Folder"
   - Name it: `services`

### Set Permissions (If Needed)

1. **Right-click** `services` folder

2. **Select "Properties"**

3. **Go to "Security" tab**

4. **Click "Edit"**

5. **Select your user**

6. **Check "Full Control"**

7. **Click "Apply"** → **"OK"**

---

## Step 5: Test Everything

1. **Open browser**

2. **Go to**: `http://localhost/ModernPortFolio/test_gemini_setup.php`

3. **Check all items**:
   - ✓ Gemini API Key
   - ✓ GD Library
   - ✓ Upload Directory
   - ✓ Database Columns

4. **If all green**, you're ready!

5. **If any red**, follow the instructions on that page

---

## Step 6: Test Image Generation

1. **Go to Admin Panel**
   ```
   http://localhost/ModernPortFolio/admin/
   ```

2. **Click "Services Manager"**

3. **Find any service**

4. **Click "AI Image" button** (purple button)

5. **Click "OK"** in the confirmation dialog

6. **Wait 5-10 seconds** for generation

7. **Page should refresh** with new image

8. **Done!** ✓

---

## Troubleshooting

### Problem: "API key not configured"

**Solution**:
1. Go to Admin Settings
2. Add your API key
3. Save
4. Try again

### Problem: "GD library is not enabled"

**Solution**:
1. Edit `C:\xampp\php\php.ini`
2. Find `;extension=gd`
3. Remove semicolon: `extension=gd`
4. Save file
5. Restart Apache
6. Try again

### Problem: "Directory not writable"

**Solution**:
1. Right-click `uploads/services/` folder
2. Properties → Security → Edit
3. Select your user
4. Check "Full Control"
5. Apply → OK
6. Try again

### Problem: Still getting 500 error

**Solution**:
1. Run test page: `http://localhost/ModernPortFolio/test_gemini_setup.php`
2. Check which items are red
3. Follow the instructions for that item
4. Refresh test page
5. Try again

---

## Quick Checklist

- [ ] Got Gemini API key from https://makersuite.google.com/app/apikey
- [ ] Added API key to Admin Settings
- [ ] Edited php.ini to enable GD
- [ ] Restarted Apache
- [ ] Created uploads/services/ folder
- [ ] Set folder permissions
- [ ] Ran test page: test_gemini_setup.php
- [ ] All items are green on test page
- [ ] Tried generating image
- [ ] Success! ✓

---

## File Locations

| Item | Location |
|------|----------|
| **php.ini** | `C:\xampp\php\php.ini` |
| **Upload folder** | `C:\xampp\htdocs\ModernPortFolio\uploads\services\` |
| **Admin Panel** | `http://localhost/ModernPortFolio/admin/` |
| **Test Page** | `http://localhost/ModernPortFolio/test_gemini_setup.php` |
| **API Key** | https://makersuite.google.com/app/apikey |

---

## Still Stuck?

1. **Run test page**: `http://localhost/ModernPortFolio/test_gemini_setup.php`
2. **Follow the red instructions**
3. **Refresh test page**
4. **All should be green**
5. **Try generating image**

---

**Status**: Windows setup guide complete! Follow the steps above. 🎉
