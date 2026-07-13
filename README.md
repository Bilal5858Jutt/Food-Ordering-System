# BiteRush Food Ordering System

A PHP/MySQL food ordering web application built for customer storefront and admin management.

## Overview

BiteRush is a responsive food delivery and menu management system with:
- customer registration, login, and profile management
- searchable menu catalog with categories
- cart, checkout, orders, payment simulation
- review and rating system
- admin dashboard, food/category management, reports, and exports

## Features

### Customer Side
- Browse categories and food items
- Add to cart, update quantities, remove items
- Checkout flow with delivery address and phone
- Order confirmation and invoice generation
- Profile management with image upload and password update
- Delete account functionality
- Reviews and ratings on food items

### Admin Side
- Admin authentication and dashboard overview
- CRUD management of categories and food items
- Reports for daily/monthly sales, best sellers, top customers
- Export reports to Excel/printable view

## Security Review Summary

### Strengths
- PDO with prepared statements for user-sourced SQL
- CSRF protection on most forms
- Input sanitization via `sanitizeInput()` before output
- Output escaping with `htmlspecialchars()` in rendered templates
- Password hashing using `password_hash()` for user/admin passwords
- Remember-me tokens hashed in the database

### Recommended Improvements
- Disable `display_errors` in production and use logging instead
- Enforce HTTPS and set secure cookie flags for `remember_me`
- Add `SameSite=strict` and `secure` on auth cookies
- Add server-side MIME-type validation for image uploads
- Harden session cookie configuration in `php.ini`
- Implement rate limiting on login and password reset requests
- Use `Appunctions` or centralized query wrapper to reduce duplicated DB code
- Add CAPTCHAs or abuse protections to registration and contact forms

## Responsive Design

The storefront uses responsive CSS media queries at `768px`.
The admin area includes breakpoints at `1200px`, `992px`, and `576px`.
The UI supports mobile menu toggling and single-column form layouts on narrow screens.

## Installation Steps

1. Install MAMP/WAMP/XAMPP and enable Apache + MySQL.
2. Place the `Course_Management` folder inside your web root.
   - Example for MAMP: `F:/MAMP/MAMP/htdocs/Course_Management`
3. Create directories if missing:
   - `uploads/`
   - `uploads/profiles/`
4. Set writable permissions for the upload directories.
5. Configure database in `config.php` if needed:
   - `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`
6. Create the database:
   - Option A: Open `database/setup.php` in the browser and click Install
   - Option B: Import `database/schema.sql` into MySQL manually
7. Open the site in your browser:
   - `http://localhost/Course_Management/`
8. Login credentials:
   - Admin: `admin@foodordering.com` / `admin123`
   - Customer: `john@example.com` / `customer123`

## Screenshots List

1. Home / Storefront with category filters and product cards
2. Food detail modal or expanded item listing
3. Cart page with quantity editing and subtotal
4. Checkout form and order summary
5. Customer profile settings page with image upload
6. Admin dashboard analytics and reports cards
7. Admin food item management page
8. Admin export reports screen

## Project Documentation

See `docs/PROJECT_DOCUMENTATION.md` for architecture details, route mapping, and security/performance notes.
