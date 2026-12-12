<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
header('Content-Type: text/html; charset=utf-8');
$message = '';
try {
    $pdo = database();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $sku = strtoupper(trim((string)($_POST['sku'] ?? '')));
        $name = trim((string)($_POST['product_name'] ?? ''));
        $price = filter_var($_POST['unit_price'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($sku === '' || mb_strlen($sku) > 64 || $name === '' || mb_strlen($name) > 160 || $price === false || $price < 0) {
            http_response_code(422);
            $message = 'Enter a SKU, product name, and non-negative price.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO products (sku, product_name, unit_price) VALUES (?, ?, ?)');
            $stmt->execute([$sku, $name, $price]);
            header('Location: /');
            exit;
        }
    }
    $products = $pdo->query('SELECT sku, product_name, quantity, reorder_level, unit_price FROM products ORDER BY id DESC')->fetchAll();
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(500);
    $message = 'Application error. Check server configuration and database setup.';
    $products = [];
}
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Inventory Management</title></head><body>
<h1>Inventory Management System</h1><p><?= e($message) ?></p>
<form method="post"><label>SKU <input name="sku" maxlength="64" required></label><label>Product <input name="product_name" maxlength="160" required></label><label>Unit price <input type="number" name="unit_price" min="0" step="0.01" required></label><button>Add product</button></form>
<h2>Products</h2><table border="1"><tr><th>SKU</th><th>Product</th><th>Quantity</th><th>Reorder level</th><th>Price</th></tr>
<?php foreach ($products as $p): ?><tr><td><?= e($p['sku']) ?></td><td><?= e($p['product_name']) ?></td><td><?= (int)$p['quantity'] ?></td><td><?= (int)$p['reorder_level'] ?></td><td><?= e((string)$p['unit_price']) ?></td></tr><?php endforeach; ?>
</table></body></html>
