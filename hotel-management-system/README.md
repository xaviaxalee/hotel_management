# Keto Hotel Management System

A PHP 8.2+ / MySQL hotel operations MVP built from the supplied Keto Bootstrap hotel template. It includes staff authentication, dashboard, room inventory, guest records, reservations, payment recording, housekeeping task tracking, expenses, basic reports, staff accounts, and a public booking-request page. Original template images, fonts, CSS and JavaScript are retained under `assets/`.

## Requirements
- PHP 8.2+ with PDO MySQL enabled
- MySQL 8.0+ or MariaDB 10.5+
- Apache/Nginx (Apache `.htaccess` can be added by your host)

## Installation (XAMPP / cPanel)
1. Upload/extract this folder into your web root (for example `public_html/hotel-management-system`).
2. Create a MySQL database and user.
3. Import `database.sql` using phpMyAdmin.
4. Edit `config.php` and enter your database host, database name, username and password.
5. Open `https://your-domain/hotel-management-system/login.php`.
6. Sign in with the initial account below and immediately change the password after deployment.

**Initial login:** `admin@ketohotel.com`  
**Initial password:** `password`

The initial password is intentionally provided only for local setup. Replace it immediately. You can generate a secure password hash with `php -r "echo password_hash('YOUR_PASSWORD', PASSWORD_DEFAULT);"` and update the `users.password` value in the database.

## Main routes
- `login.php` — staff login
- `index.php` — staff dashboard
- `index.php?page=rooms` — room inventory
- `index.php?page=guests` — guest directory
- `index.php?page=reservations` — bookings and stay status
- `index.php?page=payments` — payment recording
- `index.php?page=housekeeping` — room cleaning tasks
- `index.php?page=expenses` — expense records
- `index.php?page=reports` — summary reporting
- `public/index.php` — public booking request website

## Notes / MVP boundaries
- Public reservations are created as `pending`; staff must review and confirm them.
- Reservation availability is checked server-side before insertion. For a high-concurrency production deployment, wrap availability checking and reservation creation in a transaction and add an application-level locking strategy to prevent simultaneous booking races.
- Online payment gateway, email/SMS delivery, invoices/PDF, inventory purchasing, advanced permissions, multi-property support, room-category CRUD, refunds and guest self-service are not yet integrated. The PRD identifies these as subsequent implementation phases.
- The supplied template's original public HTML pages are retained in the source archive but the operational public booking page is `public/index.php`.
- Use HTTPS, configure backups, change the initial password, and restrict access to `database.sql` before production use.
