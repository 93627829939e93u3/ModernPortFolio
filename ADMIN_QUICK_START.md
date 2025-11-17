# Admin Operations Quick Reference

## 🎯 Skills & Categories

### SKILL CATEGORIES
```
[+ Add Category] ← Blue button (top right)
│
├─ Category Name [Edit] [+ Add Skill]
│  │
│  ├─ Skill 1 [Edit] [Delete]
│  ├─ Skill 2 [Edit] [Delete]
│  └─ Skill 3 [Edit] [Delete]
│
├─ Category Name [Edit] [+ Add Skill]
│  └─ Skills...
```

**Category Operations:**
- ✅ Create: Click "+ Add Category"
- ✅ Edit: Click "Edit" button next to category name
- ✅ Delete: Via database (edit modal can rename)
- ✅ Add Skills: Click "+ Add Skill" in category

**Skill Operations:**
- ✅ Create: Click "+ Add Skill" in category
- ✅ Edit: Click pencil icon on skill card
- ✅ Delete: Click trash icon on skill card
- ✅ Proficiency: Adjust percentage on edit

---

## 💼 Services

### SERVICE LIST
```
[+ Add Service]

Service Card
├─ Icon (auto-selected)
├─ Title
├─ Price | Duration
├─ Summary
└─ [Edit] [Delete]
```

**Service Operations:**
| Operation | Steps |
|-----------|-------|
| **CREATE** | Click "+ Add Service" → Fill form → Add |
| **EDIT** | Click "Edit" → Modify fields → Save |
| **DELETE** | Click "Delete" → Confirm |
| **NOTIFY** | Automatic email sent to subscribers |

---

## 📁 Projects

### PROJECT LIST
```
[+ Add Project]

Project Card
├─ Thumbnail Image
├─ Title
├─ Tech Stack
├─ Description
├─ [GitHub] [Live Demo]
└─ [Edit] [Delete] [View]
```

**Project Operations:**
| Operation | Steps |
|-----------|-------|
| **CREATE** | Click "+ Add Project" → Fill form → Upload image → Add |
| **EDIT** | Click "Edit" → Modify → Replace image (optional) → Save |
| **DELETE** | Click "Delete" → Confirm → Auto-delete image |
| **NOTIFY** | Automatic email sent to subscribers |

---

## 🏆 Certificates

### CERTIFICATE LIST
```
[+ Add Certificate]

Certificate Card
├─ Certificate Image/Badge
├─ Title
├─ Issuer | Date
├─ Description
└─ [Edit] [Delete]
```

**Certificate Operations:**
| Operation | Steps |
|-----------|-------|
| **CREATE** | Click "+ Add Certificate" → Fill form → Upload image → Add |
| **EDIT** | Click "Edit" → Modify → Replace image (optional) → Save |
| **DELETE** | Click "Delete" → Confirm → Auto-delete image |
| **NOTIFY** | Automatic email sent to subscribers |

---

## 🔘 Button Guide

### Color Meanings
```
🔵 Blue   = Add/Create/Save (Primary action)
🟡 Yellow = Edit (Modify action)
🔴 Red    = Delete (Dangerous action)
🟢 Green  = AI/Special (Secondary action)
⚪ Gray   = Cancel
```

### Button Locations

**Top Right:**
- [+ Add Category/Service/Project/Certificate]

**On Each Item:**
- [Edit] - Yellow pencil icon or button
- [Delete] - Red trash icon or button
- [View] - Eye icon (for projects)

---

## 📝 Form Examples

### Add/Edit Skill Form
```
Skill Name: [JavaScript]
Proficiency: [85%] slider
[AI Summary] [Cancel] [Save]
```

### Add/Edit Service Form
```
Title: [Web Development]
Summary: [Brief description]
Price: [$5000]
Duration: [4 weeks]
[Cancel] [Save]
```

### Add/Edit Project Form
```
Title: [Project Name]
Description: [Full description]
Tech Stack: [PHP, React, MySQL]
Image: [Upload/Change]
GitHub: [URL]
Live Demo: [URL]
Category: [Dropdown]
[Generate Description] [Cancel] [Save]
```

### Add/Edit Certificate Form
```
Title: [Certificate Name]
Issuer: [Organization]
Issue Date: [Date picker]
Description: [Details]
Image: [Upload/Change]
[Cancel] [Save]
```

---

## 🔄 Workflow Examples

### Example 1: Add a New Skill
```
1. Go to /admin/skills.php
2. Click "+ Add Category" → "Backend Development"
3. Under Backend Development, click "+ Add Skill"
4. Enter: PHP, 90%
5. Click "Add Skill"
✅ Skill appears in grid
```

### Example 2: Edit a Project
```
1. Go to /admin/projects.php
2. Find project card
3. Click "Edit"
4. Update title, description, tech stack
5. Upload new image (optional)
6. Click "Save Changes"
✅ Old image deleted, new changes visible
```

### Example 3: Delete a Service
```
1. Go to /admin/services.php
2. Find service card
3. Click "Delete"
4. Confirm: "Are you sure?"
5. Click "Yes, Delete"
✅ Service removed from portfolio
```

---

## 📊 Data Management

### What Gets Stored
- **Skills**: Name, Category, Icon, Proficiency, Summary
- **Services**: Title, Icon, Summary, Description, Price, Duration
- **Projects**: Title, Slug, Description, Summary, Tech Stack, Thumbnail, GitHub URL, Live URL, Category, Views
- **Certificates**: Title, Institute, Issue Date, Description, Thumbnail

### What Gets Auto-Deleted
- ✅ Old project thumbnails when replaced
- ✅ Old certificate images when replaced
- ✅ Project thumbnails when project deleted
- ✅ Certificate images when certificate deleted

### What Gets Auto-Generated
- ✅ Project slugs (from title)
- ✅ Service icons (from title keywords)
- ✅ Skill icons (from skill name)
- ✅ Descriptions (AI-generated)

### What Gets Auto-Notified
- ✅ New project → All verified subscribers
- ✅ New service → All verified subscribers
- ✅ New certificate → All verified subscribers

---

## ⚡ Performance Tips

1. **Upload smaller images** - Reduces storage and load time
2. **Use clear titles** - Better SEO and user experience
3. **Keep tech stacks brief** - Comma-separated, most important first
4. **Write good descriptions** - AI generates from these
5. **Use appropriate categories** - Helps with organization

---

## 🆘 Common Tasks

**Change skill proficiency:**
1. Click pencil icon on skill
2. Modify percentage
3. Click "Update Skill"

**Add new service:**
1. Click "+ Add Service"
2. Fill form completely
3. Click "Add Service"
4. Subscribers notified automatically

**Update project details:**
1. Click "Edit" on project
2. Update any field
3. Upload new image if needed
4. Click "Save Changes"

**Remove old certificate:**
1. Find certificate
2. Click "Delete"
3. Confirm deletion
4. Image auto-deleted

---

## 🎯 Best Practices

1. **Keep content current** - Update regularly
2. **Use quality images** - First impression matters
3. **Write clear descriptions** - SEO-friendly content
4. **Organize with categories** - Better for users
5. **Set realistic proficiencies** - Honest assessment
6. **Update pricing** - Keep services accurate
7. **Add links** - GitHub and demo links valuable
8. **Use AI summaries** - Save time on descriptions

---

## 📱 Mobile Admin Access

All admin operations work on:
- ✅ Desktop browsers
- ✅ Tablets (landscape)
- ✅ Mobile (with responsive forms)

**Mobile Recommendation:**
- Use landscape orientation for tables
- Edit forms work well in portrait
- Modal dialogs responsive

---

## 🔐 Admin Access

**Login:** `/admin/login.php`
**Dashboard:** `/admin/`
**Skills:** `/admin/skills.php`
**Services:** `/admin/services.php`
**Projects:** `/admin/projects.php`
**Certificates:** `/admin/certificates.php`

---

## 📞 Quick Links

- 📋 Skills Manager: `/admin/skills.php`
- 💼 Services: `/admin/services.php`
- 📁 Projects: `/admin/projects.php`
- 🏆 Certificates: `/admin/certificates.php`
- ⚙️ Settings: `/admin/settings.php`
- 📊 Dashboard: `/admin/index.php`

---

## ✅ Verification Checklist

Before going live:
- [ ] Test creating each content type
- [ ] Test editing each content type
- [ ] Test deleting each content type
- [ ] Verify images upload correctly
- [ ] Verify old images deleted on replace
- [ ] Check form validation
- [ ] Test on mobile
- [ ] Verify subscriber notifications
- [ ] Check all success messages
- [ ] Review database entries

