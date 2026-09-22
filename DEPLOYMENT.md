# VEYRA - Best Deployment Guide:

## Stack kept intact:
- PHP 8.8
- MySQL
- MySQLi
- Bootstrap 5
- Vanilla JavaScript + jQuery where the original project used it
- Existing database schema and existing role portals

## Local deployment:
1. Put `VEYRA_Online_Shopping` inside XAMPP `htdocs`.
2. Start Apache and MySQL.
3. Create a database named `online_shopping`.
4. Import `online_shopping.sql` in phpMyAdmin. If the database already exists, run `DATABASE_UPGRADE_MYSQLI.sql` once to add the enhancement tables/indexes that are not already present.
5. Confirm `config/db_connect.php` matches the host/user/password on the target server.
6. Open `http://localhost/VEYRA_Online_Shopping/`.

## Main public pages:
- `index.php` — premium home/landing page
- `about.php` — brand/story/architecture
- `contact.php` — feedback/contact form backed by MySQL `feedback`
- `faq.php` — FAQ with database fallback content
- `legal.php?type=privacy` — privacy
- `legal.php?type=terms` — terms
- `legal.php?type=shipping` — shipping/returns
- `login.php` — role-based login
- `register.php` — customer registration

## Customer:
- dashboard
- shop
- product detail
- cart
- checkout
- orders
- profile
- feedback/returns
- wishlist

## Employee:
- dashboard
- order/dispatch management

## Admin:
- dashboard
- product management
- employee management
- order management
- customer management
- records

## Production notes:
The application is designed for a normal PHP/MySQL hosting workflow (such as shared PHP hosting or a VPS). Vercel is not the primary deployment target for this procedural PHP + MySQL application unless a separate PHP-compatible hosting architecture is used. Production credentials, HTTPS, backups, mail delivery, payment-gateway credentials and server permissions must be configured for the real deployment environment. For production PHP applications, keep debug output disabled and optimize/cache the application according to the framework/runtime being used.
