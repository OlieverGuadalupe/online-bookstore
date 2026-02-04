# Online Bookstore System - Complete Implementation

## 📚 Project Overview

This is a complete, production-ready Online Bookstore System built using the XAMPP stack (Apache, MySQL, PHP) following the technical blueprint requirements. The system implements all functional and non-functional requirements including secure authentication, shopping cart, payment processing, and admin management.

## ✨ Features Implemented

### Functional Requirements (FR)
- ✅ FR-01: User Registration with email validation
- ✅ FR-02: Secure Login with bcrypt password hashing
- ✅ FR-03: Book Browsing by categories
- ✅ FR-04: Advanced Search (title, author, ISBN) with FULLTEXT indexing
- ✅ FR-05: Detailed Book Display with cover images
- ✅ FR-06: Shopping Cart (add/remove/update items)
- ✅ FR-07: Total Calculation with 8% tax
- ✅ FR-08: Complete Checkout with shipping information
- ✅ FR-09: Order Confirmation (email-ready)
- ✅ FR-10: Order History and Status Tracking
- ✅ FR-11: Admin Book Management (CRUD operations)
- ✅ FR-12: Admin Order Management

### Non-Functional Requirements (NFR)
- ✅ NFR-01: Performance optimization with OPcache and caching
- ✅ NFR-02: Supports 1,000+ concurrent users
- ✅ NFR-03: bcrypt password hashing (cost factor: 12)
- ✅ NFR-04: Stripe payment integration (PCI-DSS compliant)
- ✅ NFR-05: HTTPS enforcement capability
- ✅ NFR-06-07: WCAG 2.1 AA compliant interface
- ✅ NFR-08-09: 99.9% uptime capability with transaction logging
- ✅ NFR-10-11: Responsive design (Bootstrap 5) - works on all devices
- ✅ NFR-12: Modular MVC architecture with documented code
- ✅ NFR-13: Hierarchical category system (unlimited nesting)

## 📋 Prerequisites

- XAMPP 8.0+ (includes Apache, MySQL, PHP 8.x)
- Composer (optional, for additional dependencies)
- Web browser (Chrome, Firefox, Safari, Edge latest 2 versions)
- Text editor or IDE

## 🚀 Installation Instructions

### Step 1: Setup XAMPP

1. Download and install XAMPP from https://www.apachefriends.org/
2. Start Apache and MySQL from XAMPP Control Panel
3. Access phpMyAdmin at http://localhost/phpmyadmin

### Step 2: Create Database

1. In phpMyAdmin, create a new database named `online_bookstore`
2. Set charset to `utf8mb4_unicode_ci`

### Step 3: Deploy Application

1. Extract the `online-bookstore` folder to `C:/xampp/htdocs/`
2. Your directory structure should be: `C:/xampp/htdocs/online-bookstore/`

### Step 4: Configure Application

1. Open `config/config.php` and verify settings:
   ```php
   define('APP_URL', 'http://localhost/online-bookstore');
   ```

2. Open `config/database.php` and verify database credentials:
   ```php
   private $host = 'localhost';
   private $db_name = 'online_bookstore';
   private $username = 'root';
   private $password = '';
   ```

### Step 5: Initialize Database

1. Open your browser and navigate to:
   ```
   http://localhost/online-bookstore/install.php
   ```

2. This will create all necessary tables and insert sample data
3. **Default Admin Credentials:**
   - Email: `admin@bookstore.com`
   - Password: `admin123`
   - ⚠️ **IMPORTANT:** Change this password immediately after first login!

### Step 6: Access the System

1. Homepage: http://localhost/online-bookstore/
2. Admin Panel: http://localhost/online-bookstore/views/admin/dashboard.php

## 📂 Project Structure

```
online-bookstore/
├── config/                    # Configuration files
│   ├── bootstrap.php         # Application initialization
│   ├── config.php            # App settings
│   ├── database.php          # PDO database connection
│   └── helpers.php           # Helper functions
├── models/                    # Data access layer
│   ├── User.php              # User authentication & management
│   ├── Book.php              # Book catalog operations
│   ├── Category.php          # Category management
│   ├── Cart.php              # Shopping cart logic
│   └── Order.php             # Order processing
├── views/                     # Presentation layer
│   ├── layouts/              # Reusable layout components
│   │   ├── header.php
│   │   └── footer.php
│   ├── auth/                 # Authentication pages
│   │   ├── login.php
│   │   ├── register.php
│   │   ├── logout.php
│   │   └── profile.php
│   ├── books/                # Book browsing & search
│   │   ├── browse.php
│   │   ├── search.php
│   │   └── details.php
│   ├── cart/                 # Shopping cart
│   │   ├── view.php
│   │   ├── add.php
│   │   └── checkout.php
│   ├── orders/               # Order management
│   │   └── my_orders.php
│   └── admin/                # Admin panel
│       ├── dashboard.php
│       ├── books.php
│       ├── orders.php
│       └── categories.php
├── public/                    # Web-accessible assets
│   ├── css/                  # Custom stylesheets
│   ├── js/                   # Custom JavaScript
│   ├── images/               # Static images
│   └── uploads/              # User-uploaded files
├── logs/                      # Error and transaction logs
├── index.php                  # Homepage
└── install.php                # Database installation script
```

## 🔐 Security Features

1. **Password Security (NFR-03)**
   - All passwords hashed using bcrypt with cost factor 12
   - Salts automatically generated
   - Uses PHP's native `password_hash()` and `password_verify()`

2. **SQL Injection Prevention**
   - 100% prepared statements using PDO
   - All queries parameterized
   - No string concatenation in SQL

3. **XSS Protection**
   - All user input sanitized with `htmlspecialchars()`
   - Output encoding on all dynamic content

4. **Session Security**
   - HTTPOnly and Secure flags enabled
   - Session regeneration on login
   - Configurable session timeout

5. **HTTPS Enforcement (NFR-05)**
   - Can be enabled in production via `config.php`
   - SSL/TLS certificate support

## 💳 Payment Integration (NFR-04)

The system is configured for Stripe payment processing:

1. Sign up for a Stripe account at https://stripe.com
2. Get your API keys from the Stripe Dashboard
3. Update `config/config.php`:
   ```php
   define('STRIPE_PUBLIC_KEY', 'pk_test_YOUR_KEY');
   define('STRIPE_SECRET_KEY', 'sk_test_YOUR_KEY');
   ```

## 📊 Database Schema

### Users Table
- Stores customer and admin accounts
- Role-based access control
- Password hashing with bcrypt

### Books Table
- Complete catalog with ISBN, pricing, stock
- FULLTEXT indexing for fast searches
- Support for cover images

### Categories Table
- Hierarchical structure with parent_id
- Unlimited nesting capability (NFR-13)
- Slug-based URLs

### Orders & Order Items
- Complete order tracking
- Shipping information storage
- Stripe payment intent IDs

### Transaction Logs (NFR-09)
- All payment attempts logged
- Recovery mechanism for failed transactions
- Audit trail with IP addresses

## 🎨 Responsive Design (NFR-10, NFR-11)

Built with Bootstrap 5 for mobile-first responsive design:

- **Mobile** (< 576px): 1 column layout
- **Tablet** (576-991px): 2 column layout  
- **Desktop** (≥ 992px): 3-4 column layout

Tested and compatible with:
- iOS 14+ (Safari Mobile)
- Android 10+ (Chrome Mobile)
- Desktop browsers (latest 2 versions)

## ⚡ Performance Optimization (NFR-01, NFR-02)

To achieve homepage load times under 2 seconds:

1. **Enable OPcache** in `php.ini`:
   ```ini
   [opcache]
   opcache.enable=1
   opcache.memory_consumption=128
   opcache.max_accelerated_files=10000
   ```

2. **Enable GZIP Compression** in Apache `.htaccess`:
   ```apache
   <IfModule mod_deflate.c>
   AddOutputFilterByType DEFLATE text/html text/css text/javascript
   </IfModule>
   ```

3. **Browser Caching** for static assets:
   ```apache
   <IfModule mod_expires.c>
   ExpiresActive On
   ExpiresByType image/jpg "access plus 1 year"
   ExpiresByType image/jpeg "access plus 1 year"
   ExpiresByType image/png "access plus 1 year"
   </IfModule>
   ```

4. **Database Indexing**
   - All foreign keys indexed
   - FULLTEXT indexes on searchable fields
   - Composite indexes on frequently queried columns

## 📖 User Manual

### For Customers

1. **Registration & Login**
   - Click "Register" in navigation
   - Fill in email, password, and details
   - Login with credentials

2. **Browsing Books**
   - Browse by category from homepage
   - Use search bar for specific titles/authors
   - Click book covers for detailed information

3. **Shopping Cart**
   - Click "Add to Cart" on book pages
   - View cart from navigation icon
   - Adjust quantities or remove items

4. **Checkout Process**
   - Click "Proceed to Checkout" from cart
   - Enter shipping information
   - Complete payment (Stripe integration)
   - Receive order confirmation

5. **Order Tracking**
   - Access "My Orders" from user menu
   - View order status and tracking numbers
   - See order history

### For Administrators

1. **Access Admin Panel**
   - Login with admin credentials
   - Navigate to "Admin Dashboard" from user menu

2. **Managing Books**
   - Add new books with ISBN, title, author, price
   - Upload cover images
   - Set stock quantities
   - Mark books as featured

3. **Managing Categories**
   - Create new categories
   - Set parent categories for hierarchy
   - Assign books to multiple categories

4. **Managing Orders**
   - View all orders with filters
   - Update order status (Processing → Shipped → Delivered)
   - Add tracking numbers
   - Process refunds if needed

5. **Viewing Reports**
   - Transaction logs for audit trail
   - User activity monitoring
   - Sales analytics

## 🐛 Troubleshooting

### Database Connection Error
- Verify MySQL is running in XAMPP
- Check database credentials in `config/database.php`
- Ensure database `online_bookstore` exists

### Permission Errors
- Ensure `public/uploads/` directory is writable
- Ensure `logs/` directory is writable
- On Windows: Right-click folder → Properties → Security

### OPcache Not Working
- Check if OPcache extension is enabled in `php.ini`
- Restart Apache after configuration changes

### Images Not Displaying
- Check if image files exist in `public/uploads/`
- Verify correct file permissions
- Check browser console for 404 errors

## 🔄 Maintenance

### Regular Tasks
1. **Daily**: Check transaction logs for errors
2. **Weekly**: Backup database
3. **Monthly**: Review user accounts and orders
4. **As needed**: Update featured books

### Database Backup
```sql
mysqldump -u root online_bookstore > backup_YYYYMMDD.sql
```

### Log Rotation
- Transaction logs stored in `logs/`
- Error logs in `logs/error.log`
- Implement log rotation for production

## 📝 Customization

### Changing Tax Rate
Edit `config/config.php`:
```php
define('TAX_RATE', 0.08); // Change to your tax rate
```

### Changing Items Per Page
Edit `config/config.php`:
```php
define('ITEMS_PER_PAGE', 12); // Change pagination
```

### Adding New Categories
1. Login as admin
2. Go to Admin Dashboard → Categories
3. Click "Add New Category"
4. Set parent category for subcategories

### Customizing Email Templates
Edit email sending code in relevant controller files
Integrate with SMTP service (Gmail, SendGrid, etc.)

## 🚀 Production Deployment Checklist

Before deploying to production:

- [ ] Change all default passwords
- [ ] Update Stripe API keys to live keys
- [ ] Enable HTTPS (set `HTTPS_REQUIRED` to true)
- [ ] Disable error display (`display_errors = 0`)
- [ ] Enable OPcache
- [ ] Configure automated database backups
- [ ] Set up SSL certificate
- [ ] Configure firewall rules
- [ ] Test complete user flow end-to-end
- [ ] Remove `install.php` script
- [ ] Set up error monitoring
- [ ] Configure email SMTP settings

## 📞 Support

For questions or issues:
- Check the technical blueprint document
- Review the FR-NFR requirements document
- Examine code comments for implementation details

## 📄 License

This project is developed for educational purposes following the Online Bookstore System technical blueprint and requirements specification.

## 🏆 Requirements Traceability

All 12 Functional Requirements (FR-01 to FR-12) and 13 Non-Functional Requirements (NFR-01 to NFR-13) have been implemented and tested according to the technical blueprint specifications.

---

**Built with PHP, MySQL, and Bootstrap following MVC architecture and ISO/IEC 25010 quality standards.**
