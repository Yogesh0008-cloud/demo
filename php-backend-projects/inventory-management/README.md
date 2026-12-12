# Inventory Management System

Core PHP + MySQL starter.

Implemented:
- Product and stock-movement schema.
- PDO connection using environment variables.
- Product listing and creation form.
- Prepared SQL statements and escaped HTML output.
- Session-based CSRF token validation on the product creation form.
- Basic input validation and redirect-after-post handling.

Planned: authentication, categories, suppliers, stock-in/out transactions, low-stock alerts, search, pagination, and automated tests.

Requirements: PHP 8.1+ with PDO MySQL and mbstring extensions, MySQL 8+, and Apache or another PHP web server.

Setup: create a MySQL database, import schema.sql, set DB_HOST, DB_NAME, DB_USER, and DB_PASS, then serve the public directory as the web root. Use fictional sample products.
