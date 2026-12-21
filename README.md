# LifeLink Campus (Web Technologies Lab Project)

A database-driven web application for a real campus problem: **urgent blood donor coordination** and a **Lost & Found board**.

**Stack (as required):** HTML5, CSS3, JavaScript, jQuery (AJAX and validation), PHP 8.1+, MySQL 8 / MariaDB 10.5+.

## Roles and dashboards

| Role    | Can do |
|---------|--------|
| Student | Register, post and manage own Lost & Found items (with photo), register as a donor and toggle availability, search donors, post blood requests, accept requests that match their blood group |
| Admin   | Everything a student can do, plus: moderate every item, close any request, change roles, disable or delete users (cannot change own account) |

## Requirement coverage

| # | Requirement | Where it is implemented |
|---|---|---|
| 1 | Registration and login | `register.php`, `login.php`, `logout.php` |
| 2 | Two roles with distinct permissions | `users.role` (`student`, `admin`); `require_role()` in `includes/helpers.php`; ownership checks in `api/items.php`, `api/requests.php` |
| 3 | Role-based dashboards | `dashboard.php` (student and admin views with different statistics) |
| 4 | Session authentication and access control | PHP sessions with strict mode, `session_regenerate_id()` on login, `require_login()`, active-account check on every request |
| 5 | At least 5 interconnected pages | `index`, `register`, `login`, `dashboard`, `items`, `item_edit`, `donors`, `requests`, `manage_users` |
| 6 | MySQL connectivity with PHP | `includes/db.php` (PDO, exceptions, prepared statements) |
| 7 | INSERT, SELECT, UPDATE, DELETE | Items (create, read, edit, delete); donors (insert or update); requests (create, read, accept, close); users (update role and status, delete) |
| 8 | Validation in JavaScript and jQuery | `assets/js/app.js` (`data-rules`, `data-image`), mirrored on the server |
| 9 | AJAX with jQuery, PHP and MySQL | Item search, filter, pagination, status change and delete (`api/items.php`); donor search and availability (`api/donors.php`); request list, accept and close (`api/requests.php`) |
| 10 | Search and filtering | Search by title or location, filter by type, category, status, owner; donor search by blood group and city; request filters; user search and role filter |
| 11 | CSS3 styling and layout | `assets/css/style.css`: custom properties, Grid, Flexbox, media queries, responsive tables |
| 12 | Error handling and messages | Flash messages, inline field errors, JSON errors with correct HTTP codes, generic error pages, errors logged to `logs/error.log` |
| 13 | File upload | Item photos (`includes/upload.php`): MIME checked from file content, size limit, random filenames, PHP execution blocked in `uploads/` |
| 14 | Dynamic data only | No seeded records. The first admin is created with `bin/create_admin.php`. All lists come from the database |

## Security measures

- **SQL injection:** prepared statements only. LIKE wildcards are escaped in search.
- **XSS:** every server value is escaped with `e()`. The browser inserts data with jQuery `.text()`. A Content-Security-Policy blocks inline scripts.
- **CSRF:** a token in every form and in an `X-CSRF-Token` header for AJAX. Requests without a valid token are rejected.
- **Passwords:** `password_hash()` (bcrypt). Minimum 8 characters with a letter and a number.
- **Brute force:** account locks for 15 minutes after 5 failed logins.
- **Sessions:** HttpOnly, SameSite=Lax cookies, strict mode, regenerated on login.
- **Secrets:** database credentials come from `config/.env`, which is git-ignored. Nothing is hardcoded.
- **Privacy:** donor phone numbers never appear in public search. A requester sees a donor's phone only after that donor accepts their request and has opted in.
- **Concurrency:** accepting a request is one conditional `UPDATE`, so two donors cannot both win. The donor profile uses `INSERT ... ON DUPLICATE KEY UPDATE`.

## Setup

### Requirements
- PHP 8.1+ with extensions `pdo_mysql`, `mbstring`, `fileinfo`
- MySQL 8 or MariaDB 10.5+
- Apache with `mod_rewrite` optional (the `.htaccess` files need `AllowOverride` on), or PHP's built-in server for testing

### Steps
1. **Import the database** (creates the `lifelink` database and four tables; no sample data):
   ```bash
   mysql -u root -p < database/schema.sql
   ```
2. **Create a limited database user** (do not use root in the app):
   ```sql
   CREATE USER 'lifelink_app'@'localhost' IDENTIFIED BY 'a-strong-password';
   GRANT SELECT, INSERT, UPDATE, DELETE ON lifelink.* TO 'lifelink_app'@'localhost';
   ```
3. **Configure:** copy `config/.env.example` to `config/.env` and fill in the database values.
4. **Permissions:** make `uploads/` and `logs/` writable by the web server user.
5. **Create the admin account** (CLI only):
   ```bash
   php bin/create_admin.php "Your Name" admin@example.com
   ```
6. **Run:**
   - XAMPP / WAMP / Apache: place the folder in `htdocs` or `www` and open `http://localhost/LifeLink-Lab/`.
   - Quick test: `php -S localhost:8000` inside the project folder, then open `http://localhost:8000`.

jQuery 3.7.1 is included in `assets/js/vendor/`, so the site works offline (useful for a viva).

## Testing checklist (for your viva or demo)

1. Register a student, then try a weak password and a duplicate email (both should show messages).
2. Log in as the student, post a Lost & Found item with and without a photo, and try a text file renamed to `.png` (it should be rejected).
3. Search and filter the board. Mark the item returned and reopen it, without the page reloading.
4. Register a second student, set up a donor profile (blood group, city, phone, consent), toggle availability, and search donors. The phone number must not appear in the public results.
5. Post a blood request as the first student. As the second student, accept it. Accepting again should show a conflict message.
6. Log in as admin. Check the admin dashboard, change a user's role, disable an account, and confirm that you cannot change your own account.
7. Enter a wrong password five times. The account should lock.

## Known limits and next steps

- Apache `.htaccess` rules were not tested on a live Apache server. Check that `uploads/` cannot run PHP on your server.
- Session-based CSRF tokens are per session, not per form. This is standard for a lab project.
- Email verification and password reset are not included. Adding them would use PHPMailer.
- For production: serve over HTTPS (the session cookie then becomes `Secure` automatically), enable a rate limit at the web server, and back up the database.
