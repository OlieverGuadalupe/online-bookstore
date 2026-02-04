# Quick Start Guide - Online Bookstore System

## ⚡ 5-Minute Setup

### Step 1: Prerequisites Check
- ✅ XAMPP installed with Apache and MySQL running
- ✅ Web browser available

### Step 2: Quick Installation

1. **Extract Files**
   ```
   Extract online-bookstore folder to: C:/xampp/htdocs/
   ```

2. **Create Database**
   - Open: http://localhost/phpmyadmin
   - Create database: `online_bookstore`
   - Charset: `utf8mb4_unicode_ci`

3. **Run Installer**
   ```
   Open in browser: http://localhost/online-bookstore/install.php
   ```
   
   This will:
   - Create all database tables
   - Insert sample categories
   - Create admin account

4. **Login & Start**
   ```
   Homepage: http://localhost/online-bookstore/
   
   Admin Login:
   Email: admin@bookstore.com
   Password: admin123
   ```

### Step 3: Test the System

1. **Customer Flow:**
   - Register new account → Browse books → Add to cart → Checkout

2. **Admin Flow:**
   - Login as admin → Dashboard → Manage books/orders

## 📋 What's Already Configured

✅ Database connection (localhost, root, no password)  
✅ Security settings (bcrypt, prepared statements)  
✅ Session management  
✅ Responsive design (Bootstrap 5)  
✅ MVC architecture  
✅ Error logging  
✅ Sample categories

## 🎯 Next Steps

1. **Add Sample Books** (as admin):
   - Admin Dashboard → Books → Add New Book
   - Upload cover images
   - Set prices and stock

2. **Customize Settings** (optional):
   - `config/config.php` - App URL, tax rate, etc.
   - `config/database.php` - Database credentials

3. **Configure Payment** (when ready):
   - Get Stripe API keys
   - Update in `config/config.php`

## ⚠️ Important Notes

- **Change admin password** immediately after first login
- **Remove install.php** after setup is complete
- For production: Enable HTTPS, configure email SMTP

## 🆘 Common Issues

**"Database connection failed"**
→ Start MySQL in XAMPP Control Panel

**"Table doesn't exist"**
→ Run install.php again

**"Permission denied" for uploads**
→ Create `public/uploads` folder and set permissions

## 📖 Full Documentation

See README.md for complete documentation including:
- Detailed feature list
- Architecture overview
- User manual
- Admin guide
- Production deployment checklist

---

**Need Help?** Check the technical blueprint document or review code comments.
