# 📁 Project Structure - Portfolio Management System

## Complete Directory Layout

```
ModernPortFolio/
│
├── admin/                          # Admin Panel
│   ├── includes/
│   │   ├── header.php             # Admin header with navigation
│   │   └── footer.php             # Admin footer
│   ├── index.php                  # Dashboard with analytics
│   ├── login.php                  # Admin login (2FA support)
│   ├── logout.php                 # Logout handler
│   ├── about.php                  # About manager
│   ├── skills.php                 # Skills CRUD
│   ├── services.php               # Services CRUD
│   ├── certificates.php           # Certificates manager
│   ├── projects.php               # Projects manager (GitHub integration)
│   ├── messages.php               # Contact messages
│   ├── appointments.php           # Appointment bookings
│   ├── chatbot.php                # Chatbot configuration
│   └── settings.php               # System settings
│
├── api/                            # REST API Endpoints
│   ├── chatbot.php                # Chatbot API
│   ├── analytics.php              # Analytics API
│   └── subscribe.php              # Newsletter subscription
│
├── assets/                         # Frontend Assets
│   ├── css/
│   │   ├── input.css              # Tailwind source
│   │   └── output.css             # Compiled CSS
│   ├── js/
│   │   ├── main.js                # Main JavaScript
│   │   └── chatbot.js             # Chatbot widget
│   └── images/
│       └── default-avatar.png
│
├── config/                         # Configuration Files
│   ├── config.php                 # Main configuration
│   └── database.php               # Database connection
│
├── database/                       # Database Files
│   └── schema.sql                 # Complete MySQL schema
│
├── includes/                       # PHP Classes & Helpers
│   ├── Auth.php                   # Authentication (login, 2FA, TOTP)
│   ├── Email.php                  # Email service (PHPMailer)
│   ├── GitHub.php                 # GitHub API integration
│   ├── AI.php                     # AI features (OpenAI, etc.)
│   ├── Analytics.php              # Analytics tracking
│   ├── FileUpload.php             # File upload handler
│   └── Security.php               # Security utilities
│
├── uploads/                        # User Uploads
│   ├── profile/                   # Profile photos
│   ├── resume/                    # Resume PDFs
│   ├── certificates/              # Certificate files
│   ├── projects/                  # Project files & ZIPs
│   └── services/                  # Service images
│
├── vendor/                         # Composer Dependencies
│   └── (auto-generated)
│
├── node_modules/                   # NPM Dependencies
│   └── (auto-generated)
│
├── index.php                       # Homepage
├── about.php                       # About page
├── skills.php                      # Skills page
├── services.php                    # Services page
├── projects.php                    # Projects listing
├── project-detail.php              # Project detail viewer
├── certificates.php                # Certificates gallery
├── contact.php                     # Contact form
├── book-appointment.php            # Appointment booking
├── verify-subscription.php         # Newsletter verification
│
├── .htaccess                       # Apache configuration
├── composer.json                   # PHP dependencies
├── package.json                    # Node dependencies
├── tailwind.config.js              # Tailwind configuration
├── README.md                       # Project documentation
├── INSTALLATION.md                 # Installation guide
└── PROJECT_STRUCTURE.md            # This file
```

## Key Files Explained

### Configuration

**config/config.php**
- Global constants (URLs, paths)
- Security settings (CSRF, rate limiting)
- Helper functions
- Session management

**config/database.php**
- PDO database connection
- Connection pooling
- Error handling

### Core Classes

**includes/Auth.php**
- User authentication
- 2FA (TOTP) implementation
- Email OTP
- Password management
- Session handling
- Brute force protection

**includes/Email.php**
- SMTP email sending
- Email templates
- Appointment notifications
- Contact form auto-replies
- Newsletter emails

**includes/GitHub.php**
- Repository creation
- File uploads to GitHub
- Commit management
- Repository deletion
- README generation

**includes/AI.php**
- Text generation (summaries, descriptions)
- Tech stack detection
- Spam detection
- Message categorization
- Chatbot responses
- Code vulnerability scanning

### Admin Panel

**admin/index.php** - Dashboard
- Statistics cards
- Visitor analytics
- Charts (Chart.js)
- Recent activity
- Quick actions

**admin/projects.php** - Project Manager
- Upload ZIP files
- GitHub auto-deploy
- Tech stack detection
- README generation
- Screenshot capture
- Version control

**admin/appointments.php** - Appointments
- View bookings
- Approve/Reject/Reschedule
- Email notifications
- Calendar view
- Export to Excel

**admin/settings.php** - Settings
- SMTP configuration
- GitHub integration
- AI API setup
- 2FA management
- Password change
- Maintenance mode

### User Pages

**index.php** - Homepage
- Hero section
- Featured projects
- Stats counter
- Call-to-action

**projects.php** - Projects
- Category filtering
- Search functionality
- Grid/List view
- Pagination

**project-detail.php** - Project Viewer
- GitHub-like file explorer
- Syntax highlighting (Prism.js)
- README preview
- Live demo links

**contact.php** - Contact Form
- Form validation
- AI spam detection
- Email notifications
- Auto-reply

**book-appointment.php** - Booking
- Service selection
- Date/time picker
- Contact method choice
- Confirmation email

## Database Tables

### Core Tables
- `users` - Admin users
- `about` - About information
- `skill_categories` - Skill categories
- `skills` - Skills list
- `services` - Services offered
- `certificates` - Certificates
- `projects` - Projects
- `project_files` - Project file structure

### Communication
- `messages` - Contact form messages
- `appointments` - Service bookings
- `subscribers` - Newsletter subscribers

### System
- `visits_analytics` - Visitor tracking
- `chatbot_logs` - Chatbot conversations
- `settings` - System settings
- `admin_logs` - Admin activity logs

## Technology Stack

### Backend
- **PHP 7.4+** - Server-side logic
- **MySQL 8.0+** - Database
- **PDO** - Database abstraction
- **Composer** - Dependency management

### Frontend
- **Tailwind CSS 3.4** - Styling
- **Alpine.js** - Interactivity
- **Chart.js** - Analytics charts
- **Prism.js** - Code highlighting
- **Font Awesome** - Icons
- **SweetAlert2** - Alerts

### Libraries
- **PHPMailer** - Email sending
- **OTPHP** - 2FA implementation
- **Endroid QR Code** - QR code generation
- **Guzzle** - HTTP client
- **Intervention Image** - Image processing
- **PhpSpreadsheet** - Excel export

### APIs
- **GitHub API** - Repository management
- **OpenAI API** - AI features
- **SMTP** - Email delivery

## Security Features

1. **Authentication**
   - Password hashing (bcrypt)
   - 2FA (TOTP + Email OTP)
   - Session management
   - Brute force protection

2. **Input Validation**
   - CSRF tokens
   - XSS protection
   - SQL injection prevention (prepared statements)
   - File upload validation

3. **Access Control**
   - Role-based access
   - IP logging
   - Activity logging

4. **Data Protection**
   - Secure password storage
   - API key encryption
   - HTTPS support

## Performance Optimizations

- **Caching** - Query results, static pages
- **Image Optimization** - Auto-compression
- **Lazy Loading** - Images, content
- **CDN Ready** - Asset delivery
- **Database Indexing** - Optimized queries
- **Minification** - CSS/JS (production)

## Extensibility

### Adding New Features

1. **New Admin Page**
   - Create PHP file in `admin/`
   - Include header/footer
   - Add navigation link in `admin/includes/header.php`

2. **New User Page**
   - Create PHP file in root
   - Follow existing template structure
   - Add to navigation

3. **New API Endpoint**
   - Create file in `api/`
   - Return JSON responses
   - Add authentication if needed

4. **New Database Table**
   - Add to `database/schema.sql`
   - Create corresponding PHP class in `includes/`

## Maintenance

### Regular Tasks
- Database backups (daily)
- Log rotation (weekly)
- Dependency updates (monthly)
- Security audits (quarterly)

### Monitoring
- Error logs (`error_log`)
- Admin activity logs (`admin_logs` table)
- Analytics data (`visits_analytics` table)
- Email delivery status

## Development Workflow

1. **Local Development**
   - XAMPP/WAMP for local server
   - phpMyAdmin for database
   - VS Code/PHPStorm for coding

2. **Testing**
   - Test all CRUD operations
   - Verify email sending
   - Check file uploads
   - Test API integrations

3. **Deployment**
   - Update configuration
   - Run database migrations
   - Build assets (`npm run build`)
   - Set permissions
   - Enable HTTPS

## Support & Documentation

- **README.md** - Overview & quick start
- **INSTALLATION.md** - Detailed setup
- **PROJECT_STRUCTURE.md** - This file
- **Code Comments** - Inline documentation
- **Database Schema** - Table relationships

---

**Version:** 1.0.0  
**Last Updated:** 2025  
**Architecture:** MVC-inspired, modular PHP
