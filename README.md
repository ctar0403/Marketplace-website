# Marketplace - Local Classifieds Platform

A lightweight, custom-coded classifieds-style website modeled after Kijiji's core functionality. Built with PHP, MySQL, JavaScript, HTML, and CSS.

## Features

- 🌙 **Dark Mode Design** - Eye-comfortable dark theme with sunset orange accents
- 📱 **Mobile-First** - Fully responsive on all devices
- 🔐 **User Authentication** - Email-based registration with verification
- 📝 **Listings Management** - Create, edit, and manage classified ads
- 💬 **Messaging System** - Non-live, email-connected messaging between users
- ⭐ **Reviews & Ratings** - 5-star rating system for users
- 🛡️ **Content Moderation** - Report and flag inappropriate content
- 👨‍💼 **Admin Panel** - Full administrative control

## Tech Stack

- **Backend:** PHP 8.0+
- **Database:** MySQL 8.0+ / MariaDB 10.4+
- **Frontend:** Vanilla JavaScript, HTML5, CSS3
- **Server:** Apache with mod_rewrite

## Installation

### Requirements

- PHP 8.0 or higher
- MySQL 8.0+ or MariaDB 10.4+
- Apache web server with mod_rewrite enabled
- PHP Extensions: PDO, PDO_MySQL, mbstring, gd

### Setup Steps

1. **Clone or extract the project** to your web server directory:
   ```bash
   cd /var/www/html  # or your web root
   git clone <repository-url> marketplace
   cd marketplace
   ```

2. **Create the database:**
   ```bash
   mysql -u root -p
   ```
   ```sql
   CREATE DATABASE marketplace_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

3. **Import the database schema:**
   ```bash
   mysql -u root -p marketplace_db < Backend/database/schema.sql
   ```

4. **Configure database connection:**
   
   Edit `Backend/config/database.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'marketplace_db');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   ```

5. **Configure site settings:**
   
   Edit `Backend/config/config.php`:
   ```php
   define('SITE_URL', 'http://your-domain.com/Marketplace');
   define('SITE_EMAIL', 'noreply@your-domain.com');
   
   // If installed in subdirectory (like /Marketplace), set:
   define('BASE_PATH', '/Marketplace');
   
   // If installed at document root, set:
   // define('BASE_PATH', '');
   ```

6. **Set file permissions:**
   ```bash
   chmod 755 uploads/
   chmod 755 uploads/listings/
   chmod 755 uploads/profiles/
   ```

7. **Configure Apache (if not using .htaccess):**
   
   Ensure your virtual host has:
   ```apache
   <Directory /var/www/html/marketplace>
       AllowOverride All
       Require all granted
   </Directory>
   ```

8. **Enable Apache modules:**
   ```bash
   sudo a2enmod rewrite headers expires deflate
   sudo systemctl restart apache2
   ```

### Default Admin Credentials

After importing the database:
- **Username:** admin
- **Password:** admin123

⚠️ **IMPORTANT:** Change the admin password immediately after first login!

## Directory Structure

```
marketplace/
├── Backend/
│   ├── classes/          # PHP classes (Auth, AdminAuth, Helpers)
│   ├── config/           # Configuration files
│   ├── database/         # Database schema
│   └── models/           # Data models (future)
├── Frontend/
│   ├── assets/           # Images, logos, icons
│   │   ├── favicon.svg   # Site favicon
│   │   ├── logo.svg      # Main logo (dark version)
│   │   └── logo-light.svg # Logo for light/orange backgrounds
│   ├── css/              # Stylesheets
│   │   ├── main.css      # Main entry point (imports all modules)
│   │   ├── variables.css # CSS custom properties
│   │   ├── base.css      # Reset and foundational styles
│   │   ├── components.css # UI components
│   │   ├── layout.css    # Page layouts
│   │   └── landing.css   # Landing page styles
│   ├── js/               # JavaScript files
│   │   └── main.js       # Core functionality
│   └── templates/        # Header, footer templates
│       ├── header.php    # Site header with navigation
│       └── footer.php    # Site footer
├── uploads/
│   ├── listings/         # Listing images
│   └── profiles/         # Profile pictures
├── index.php             # Landing page (sunset orange)
├── browse.php            # Main browse/search page
├── categories.php        # Category listing page
├── login.php             # User login
├── register.php          # User registration
├── logout.php            # Logout handler
├── verify.php            # Email verification
├── forgot-password.php   # Password reset request
├── reset-password.php    # Password reset form
├── resend-verification.php # Resend verification email
├── error.php             # Error page handler
├── .htaccess             # Apache configuration
└── README.md             # This file
```

## Configuration

### Environment

In `Backend/config/config.php`:
- Set `ENVIRONMENT` to `'production'` for live deployment
- Configure SMTP settings for email functionality

### Email Configuration

For production email sending, configure SMTP settings:
```php
define('SMTP_HOST', 'smtp.your-provider.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@domain.com');
define('SMTP_PASS', 'your-smtp-password');
```

In development mode, emails are logged instead of sent.

## Color Scheme

The site uses a dark mode theme with sunset orange accents:

| Color | CSS Variable | Hex Value |
|-------|-------------|-----------|
| Background Primary | `--bg-primary` | `#0D0D0D` |
| Background Secondary | `--bg-secondary` | `#161616` |
| Accent (Sunset Orange) | `--color-accent` | `#E07850` |
| Text Primary | `--text-primary` | `#F0F0F0` |
| Text Secondary | `--text-secondary` | `#A8A8A8` |

## Development Milestones

- [x] **Milestone 1:** Foundation & Setup ✅
  - Project structure
  - Database schema
  - User authentication
  - Dark mode styling
  - Logo and branding

- [ ] **Milestone 2:** Core UI & Navigation
  - Landing page
  - Category and search pages
  - Listing detail pages
  - Mobile responsiveness

- [ ] **Milestone 3:** User Accounts & Listings
  - Profile creation and editing
  - Listing management
  - Image upload

- [ ] **Milestone 4:** Messaging & Reviews
  - Conversation system
  - Email notifications
  - 5-star reviews

- [ ] **Milestone 5:** Admin Panel & Moderation
  - Admin dashboard
  - Content moderation
  - Report handling

- [ ] **Milestone 6:** Testing & Refinement
  - Cross-device testing
  - Performance optimization
  - Final polish

## Security Features

- CSRF protection on all forms
- Password hashing with bcrypt
- Email verification required
- SQL injection prevention via prepared statements
- XSS protection via output escaping
- Security headers configured

## Browser Support

- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)
- Mobile browsers (iOS Safari, Chrome for Android)

## License

Proprietary - All rights reserved.

## Support

For issues or questions, please contact the development team.

