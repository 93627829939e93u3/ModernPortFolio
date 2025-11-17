# ✅ Setup Checklist

## Step 1: Database Setup

1. **Start XAMPP:**
   - Start Apache
   - Start MySQL

2. **Create Database:**
   - Open: `http://localhost/phpmyadmin`
   - Click "New" to create database
   - Name: `portfolio_db`
   - Collation: `utf8mb4_general_ci`
   - Click "Create"

3. **Import Schema:**
   - Select `portfolio_db` database
   - Click "Import" tab
   - Choose file: `database/schema.sql`
   - Click "Go"
   - ✅ Should see: "Import has been successfully finished"

## Step 2: Fix Admin Login

**Run the setup script:**
```
http://localhost/ModernPortFolio/setup_admin.php
```

This will:
- Create/reset admin account
- Generate correct password hash
- Verify login works

**After success:**
- ✅ Delete `setup_admin.php` file for security

## Step 3: Login to Admin Panel

```
URL: http://localhost/ModernPortFolio/admin/
Email: admin@portfolio.com
Password: admin123
```

**⚠️ IMPORTANT:** Change password immediately after first login!
- Go to: Settings → Change Password

## Step 4: Configure System

### 4.1 Update About Information
- Admin → About Manager
- Add your name, photo, resume, social links

### 4.2 Configure Email (Optional)
- Admin → Settings → Email Settings
- Add Gmail SMTP credentials
- Enable email notifications

### 4.3 Add GitHub Token (Optional)
- Admin → Settings → GitHub Integration
- Add Personal Access Token
- Enable auto-deploy

### 4.4 Add AI API Key (Optional)
- Admin → Settings → AI Integration
- Add OpenAI API key
- Enable AI features

## Step 5: Add Content

1. **Skills:**
   - Admin → Skills Manager
   - Create categories (Frontend, Backend, etc.)
   - Add skills with proficiency levels

2. **Services:**
   - Admin → Services Manager
   - Add services you offer
   - Set pricing and duration

3. **Projects:**
   - Admin → Projects Manager
   - Upload project images
   - Add GitHub/Live URLs
   - Mark featured projects

4. **Certificates:**
   - Admin → Certificates Manager
   - Upload certificate images
   - Add verification links

## Step 6: Test User Pages

Visit these URLs to see your portfolio:

- **Homepage:** `http://localhost/ModernPortFolio/`
- **Skills:** `http://localhost/ModernPortFolio/skills.php`
- **Services:** `http://localhost/ModernPortFolio/services.php`
- **Projects:** `http://localhost/ModernPortFolio/projects.php`
- **Contact:** `http://localhost/ModernPortFolio/contact.php`

## Optional: Install Composer (For Full Features)

**Without Composer (Current):**
- ✅ Login works
- ✅ All CRUD operations work
- ✅ Contact form works
- ❌ No 2FA
- ❌ No email notifications
- ❌ No AI features
- ❌ No GitHub integration

**With Composer:**
- ✅ Everything above PLUS:
- ✅ 2FA with QR codes
- ✅ Email notifications
- ✅ AI-powered summaries
- ✅ GitHub auto-deploy

**To install Composer:**
1. Download: https://getcomposer.org/download/
2. Run: `composer install` in project folder
3. All features will be enabled

## Troubleshooting

### Login not working?
→ Run `setup_admin.php` again

### Database connection error?
→ Check `config/database.php` credentials

### Blank page?
→ Check Apache error logs: `C:\xampp\apache\logs\error.log`

### Need help?
→ Read `TROUBLESHOOTING.md` for detailed solutions

## Security Checklist

Before going live:

- [ ] Changed admin password from default
- [ ] Deleted `setup_admin.php`
- [ ] Deleted `test_login.php` (if created)
- [ ] Updated database credentials
- [ ] Enabled 2FA (if Composer installed)
- [ ] Set strong passwords
- [ ] Configured HTTPS (for production)
- [ ] Backed up database

## Current Status

**System Progress: 75% Complete**

✅ **Working:**
- Authentication & Login
- Admin Dashboard
- All CRUD Managers
- User Pages (Home, Skills, Services, Projects, Contact)
- Security Features
- Database Schema

⏳ **Optional/Advanced:**
- Appointments booking
- Chatbot widget
- SEO optimization
- Multi-language support

**The system is production-ready for core portfolio functionality!**
