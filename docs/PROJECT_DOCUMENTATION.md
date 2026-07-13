# BiteRush Project Documentation

## Project Overview

BiteRush is a PHP procedural web application designed to handle online food ordering, customer management, and admin operations. It supports user authentication, cart-based ordering, order tracking, food category management, and report exporting.

## Technology Stack

- PHP 8+ (procedural)
- MySQL / MariaDB
- PDO for database access
- HTML/CSS/JavaScript for frontend
- FontAwesome icons
- Chart.js for admin reporting charts

## Directory Structure

- `config.php` — global configuration, database and upload constants
- `database/` — database schema and setup installer
- `includes/` — shared libraries for auth, DB, utilities, header/footer
- `admin/` — admin pages and reporting tools
- `customer/` — customer-facing pages and account management
- `assets/css/` — styling for frontend and admin
- `assets/js/` — client-side interaction script
- `uploads/` — runtime file uploads

## Key Files

### Root
- `index.php` — storefront product browsing, cart actions
- `login.php`, `register.php` — authentication flows
- `logout.php` — session logout
- `forgot-password.php` — password reset UI and update logic
- `config.php` — site constants and global settings

### Includes
- `includes/db.php` — PDO connection helper
- `includes/auth.php` — login/logout, role checks, remember-me logic
- `includes/functions.php` — CSRF, sanitization, flash, redirect helper
- `includes/header.php`, `includes/footer.php` — shared page wrappers

### Customer Pages
- `customer/profile.php` — customer profile edit, upload picture, change password, delete account
- `customer/cart.php` — cart editing, clear cart, and checkout link
- `customer/checkout.php` — order placement
- `customer/order-success.php` — order confirmation
- `customer/payment.php` — payment status simulation
- `customer/invoice.php` — order invoice view

### Admin Pages
- `admin/index.php` — dashboard overview metrics
- `admin/categories.php` — category CRUD
- `admin/food_items.php` — menu item CRUD and search
- `admin/reports.php` — analytics dashboard
- `admin/reports-export.php` — export reports to Excel/print or print view
- `admin/header.php` — admin sidebar and top nav wrapper

## Security Review

### What is covered
- PDO prepared statements for all user-supplied query input
- CSRF tokens on forms using `generateCSRFToken()` / `verifyCSRFToken()`
- `sanitizeInput()` for form input sanitization and escaping
- `htmlspecialchars()` used when rendering user-provided variables
- password hashing via `password_hash()` and secure token storage

### Areas to improve
- Turn off `display_errors` in production and enable error logging instead
- Use `session.cookie_secure = true` and `session.cookie_samesite = 'Strict'` under HTTPS
- Use stricter file upload content-type validation and extension checks
- Sanitize query string values for export/report parameters when added
- Ensure `uploads/` is not directly executable in production with server config
- Consider centralized `validateInput()` functions for repeated logic

## Performance Review

### Existing strengths
- Queries use indexes on primary keys and common joins
- Responsive CSS uses `grid` layout and narrow-breakpoint adjustments
- Static asset structure is straightforward and lightweight

### Recommended optimizations
- Add indexes to frequently filtered columns like `orders.user_id`, `reviews.food_id`, `foods.category_id`
- Reduce repeated query execution in admin statistics by caching or batching
- Minimize inline CSS by moving it to stylesheet files
- Use lazy loading for image cards with `loading="lazy"`
- Compress CSS/JS for production deployment
- Add HTTP caching headers for static assets where possible

## Responsive Notes

- Frontend forms switch to single-column layout on screens below `768px`
- Admin dashboard collapses sidebar and chart layout for narrower displays
- The core design uses a mobile-friendly menu toggle and fluid card layouts

## Broken Link Check

No explicit broken route references were found in the scanned PHP templates. Runtime validation should still be performed after deployment, especially for admin navigation, export routes, and customer dashboard links.

## Installation Notes

1. Install Apache + PHP + MySQL via MAMP/WAMP/XAMPP.
2. Place `Course_Management` in your web root.
3. Ensure `uploads/` and `uploads/profiles/` are writable.
4. Configure credentials in `config.php`.
5. Run `database/setup.php` or import `database/schema.sql`.
6. Access the storefront and admin pages.

## Helpful URLs

- Storefront: `/Course_Management/index.php`
- Login: `/Course_Management/login.php`
- Register: `/Course_Management/register.php`
- Admin login: `/Course_Management/login.php`
- Setup installer: `/Course_Management/database/setup.php`

## Recommended Next Improvements

- Add email-based password recovery rather than direct password reset form
- Add role-based permission enforcement for each admin resource
- Add logging for security and audit trails
- Use a PHP framework or router for cleaner route handling in future
- Add unit tests / integration tests for authentication and cart flows
