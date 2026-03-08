<?php
require_once '../app/config.php';
require_once '../app/auth.php';

adminLogout();
?>

### `/README.md`
```markdown
# Rajoriya Business Solutions - E-commerce Service Provider

A complete PHP + MySQLi + AJAX application for Rajoriya Business Solutions.

## Features

1. **Frontend Features:**
   - Responsive design (mobile, tablet, desktop, smart watches)
   - Dynamic content loading via AJAX
   - SEO-friendly URLs
   - Clean, modern UI matching resMGMT.html
   - Contact form with email notifications
   - Floating contact buttons
   - Image lazy loading
   - Swiper.js sliders

2. **Admin Features:**
   - Secure login system
   - Dashboard with statistics
   - CRUD operations for all content types
   - Modal-based forms for adding/editing
   - Image upload support
   - SEO management
   - Contact message management
   - Responsive admin panel

3. **SEO Features:**
   - Dynamic meta tags
   - Canonical URLs
   - Sitemap generation
   - Robots.txt
   - Open Graph tags
   - Twitter Cards
   - FAQ Schema
   - Review Schema

## Installation

1. **Database Setup:**
   - Create a MySQL database
   - Import the SQL file from `database/resmgmt_db.sql`
   - Update database credentials in `/app/config.php`

2. **File Setup:**
   - Upload all files to your server
   - Set proper permissions:
     ```
     chmod 755 -R ./
     chmod 777 -R ./assets/uploads/
     ```
   - Update `BASE_URL` in `/app/config.php`

3. **Admin Access:**
   - Default admin login:
     - Username: `admin`
     - Password: `admin123` (change after first login)
   - Access admin panel at: `/admin/login.php`

## Directory Structure
