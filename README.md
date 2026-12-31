# Online Complaint Management System
# Group: Group 5
# Group Members: 
Abdullahi Yasin Abdullahi;

Hamdi Ahmed Mohamed;

Aisha Elmi Nor;

Musab Abdi Hagar;


A PHP/MySQL application for submitting and tracking complaints, with separate user and administrator workflows.

## Requirements

- PHP 8.0+ with MySQLi, Fileinfo, and sessions enabled
- MySQL 5.7+ or MariaDB 10.3+
- A web server configured to serve this directory (Apache/XAMPP, for example)

## Setup

1. Create the database and tables by importing `database.sql` into MySQL:

   ```sh
   mysql -u root -p < database.sql
   ```

   The script creates the database if it does not exist. It does not erase existing data.
2. The copied application uses the separate `complaint_management_system_copy` database by default, leaving the original database untouched. For an existing installation, set the `DB_*` environment variables and run `php migrate_auth_storage.php` once from this folder to update authentication storage.
3. If you already have the older schema with `Users.FullName` and `Users.role`, run `php migrate_legacy_schema.php` after setting the `DB_*` environment variables. This adds the app's required columns, maps existing names and roles, and retains the original columns and data.
4. Set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` in the PHP process environment if your database connection differs from the defaults (`127.0.0.1:3306`, database `complaint_management_system_copy`, user `root`, empty password).
5. Configure the web server document root to this project folder, or serve this folder as a subdirectory. Enable Apache `mod_rewrite` and allow `.htaccess` overrides so page routes can be served through `index.php`. Ensure `uploads/complaints` and `uploads/profiles` are writable by the web-server account.
6. Open `index.php`, register a normal account, then create the first administrator from MySQL (substitute the registered username):

   ```sql
   UPDATE Users SET user_type = 'admin' WHERE username = 'your-username';
   ```

7. To enable password-reset email, configure PHP `mail()` in your local server. Reset tokens expire after one hour and are stored hashed.

## Features

- HTML page templates live in `views/pages/`, browser behavior in `scripts/app.js`, and JSON actions in domain-specific PHP endpoints under `controllers/`
- User, category, and complaint SQL functions live in `models/`; database settings and the connection live in `config/`
- Public database-backed home page, user registration with optional profile photo, sign-in/out, 14-day remember-me sign-in, profile management, and password reset
- Complaint submission with optional image attachment, private complaint history, and administrator responses
- Administrator dashboard, complaint status management, response history, user management, and category management
- CSRF-protected state-changing forms, password hashing, prepared SQL statements, role checks, upload validation, and five-minute session idle timeout

Page requests are routed through the root `index.php`; Apache rewrites the existing `/auth/`, `/admin/`, and `/user/` page URLs there. API requests are sent as `POST` requests to domain-specific endpoints in `controllers/`, with an `action` field. Shared request validation and authorization helpers are in `controllers/api_helpers.php`. The `controllers/session.php` endpoint provides the current session, CSRF token, and queued flash messages. All other state-changing actions require that token. Uploaded images use `FormData`; database access and authorization remain server-side.

Public registration always creates an active regular user. Create or promote administrators only through an existing administrator account or a trusted database administrator.
