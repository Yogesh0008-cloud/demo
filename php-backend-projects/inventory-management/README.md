# Inventory Management System

A Core PHP and MySQL application for managing products and recording stock movements.

## Implemented features

- Create, list, edit, and delete products.
- Validate SKU, product name, unit price, reorder level, and stock movement inputs.
- Enforce unique SKUs through the database constraint.
- Record stock-in and stock-out movements with an optional note.
- Update product quantity and insert the movement record in one database transaction.
- Lock the selected product row during stock updates and prevent stock-out below zero.
- Display low-stock warnings using the configured reorder level.
- Show the latest 20 stock movements.
- Use PDO prepared statements, escaped HTML output, and session-based CSRF tokens.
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

Products with stock movement history cannot be deleted because the schema preserves that history. This learning project does not yet include user authentication, roles, suppliers, categories, pagination, or automated integration tests. Do not use it as a production inventory system without adding those controls and testing.
