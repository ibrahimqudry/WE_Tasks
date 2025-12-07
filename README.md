# WE Tasks

A simple PHP/MySQL system for recording daily work by employees and behavioral grades by supervisors, with an Admin view and Excel export.

## Folder Structure

- `index.php` — Login and routing
- `dashboard.php` — Employee work entry and Supervisor grading
- `admin.php` — Admin tables and actions
- `users.php` — User list for admins
- `export.php` — Excel export (SpreadsheetML)
- `logout.php` — Session logout
- `src/config.php` — Database connection and helpers
- `assets/style.css` — Shared styles
- `sql/init.sql` — Database schema and seed data

## Requirements

- PHP 7.4+
- MySQL/MariaDB
- Web server (Apache in XAMPP or PHP built‑in server)

## Setup

1. Create the database and seed data:
   - Import `sql/init.sql` into your MySQL server.
2. Configure database connection:
   - Edit `src/config.php` to match your local DB host, name, user, and password.
3. Serve the app:
   - XAMPP: place the folder under `htdocs` and visit `http://localhost/WE_Tasks/`.
   - PHP built‑in server: run `php -S localhost:8000` in the project root and visit `http://localhost:8000/`.

## Usage

- Open `index.php`, log in with your credentials.
- Admin: `admin` / `admin015` (then view tables, export, or wipe data).
- Employee: record tasks for a date from the catalog.
- Supervisor: select an employee from your team and enter grades.
- Export: from Admin, click “Export to Excel” to download `.xls`.

## Notes

- Authentication and grading are simple by design for internal use.
- Consider adding CSRF protection and password hashing for production.
