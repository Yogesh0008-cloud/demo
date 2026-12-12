# Student Management System

Core PHP + MySQL starter.

Implemented:
- Student and course schema.
- PDO connection using environment variables.
- Student listing and creation form.
- Prepared SQL statements and escaped HTML output.
- Session-based CSRF token validation on the student creation form.
- Basic input validation and redirect-after-post handling.

Planned: admin authentication, update/delete, course enrolment, attendance, search, pagination, and automated tests.

Requirements: PHP 8.1+ with PDO MySQL and mbstring extensions, MySQL 8+, and Apache or another PHP web server.

Setup: create a MySQL database, import schema.sql, set DB_HOST, DB_NAME, DB_USER, and DB_PASS, then serve the public directory as the web root. Use fictional student data only.
