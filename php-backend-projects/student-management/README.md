# Student Management System

A Core PHP and MySQL CRUD application for maintaining student records.

## Implemented features

- Create, list, edit, and delete student records.
- Validate student name, email, and phone input on the server.
- Prevent duplicate email addresses through the database unique constraint and show a useful message.
- Use PDO prepared statements for database operations.
- Escape displayed values to reduce cross-site scripting risk.
- Protect all form submissions with a session-based CSRF token.
- Use POST/Redirect/GET after successful changes.

## Technology

- PHP 8.1+
- MySQL 8+
- PDO MySQL and mbstring extensions
- HTML and CSS

## Setup

1. Create/import the database using `schema.sql`.
2. Configure `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` as environment variables.
3. Ensure PHP has the PDO MySQL and mbstring extensions enabled.
4. Configure Apache or another PHP server so this project's `public/` directory is the web root.
5. Open the local application in your browser.

Use fictional student data only. This learning project does not yet include user authentication, roles, course enrolment screens, attendance, pagination, or automated integration tests. Do not deploy it with real student data until those controls and tests are added.
