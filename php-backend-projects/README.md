# Core PHP Backend Projects

Two independent portfolio projects built with Core PHP, PDO, and MySQL.

## Projects

1. **Student Management System** — student record CRUD with server-side validation, duplicate-email handling, CSRF protection, prepared statements, and escaped output.
2. **Inventory Management System** — product CRUD, transactional stock-in/stock-out records, low-stock warnings, CSRF protection, prepared statements, and escaped output.

## Requirements

- PHP 8.1+
- MySQL 8+
- PHP PDO MySQL and mbstring extensions
- Apache or another PHP web server

## Configuration

Each project has its own `schema.sql` and `config/database.php`. Configure database access with the environment variables `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS`. Serve each project's `public/` directory as its web root. Do not commit credentials or real personal data.

## Quality check

GitHub Actions runs `php -l` against the PHP source files. This verifies PHP syntax only; it does not replace browser testing, database integration tests, or a security review.

These are portfolio learning projects, not production-ready systems. Authentication, authorization, automated integration tests, and deployment hardening remain future work.
