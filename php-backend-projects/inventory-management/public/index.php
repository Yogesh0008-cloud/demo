<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/database.php';
header('Content-Type: text/html; charset=utf-8');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$message = '';
try {
    $pdo = database();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = (string)($_POST['csrf_token'] ?? '');
        if (!hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            throw new RuntimeException('Invalid form token. Refresh the page and try again.');
        }
        $sku = strtoupper(trim((string)($_POST['sku'] ?? '')));
        $name = trim((string)($_POST['product_name'] ?? ''));
        $price = filter_var($_POST['unit_price'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($sku === '' || mb_strlen($sku) > 64 || $name === '' || mb_strlen($name) > 160 || $price === false || $price < 0) {
            http_response_code(422);
            $message = 'Enter a SKU, product name, and non-negative price.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO products (sku, product_name, unit_price) VALUES (?, ?, ?)');
            $stmt->execute([$sku, $name, $price]);
            header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'), true, 303);
            exit;
        }
    }
    $products = $pdo->query('SELECT sku, product_name, quantity, reorder_level, unit_price FROM products ORDER BY id DESC')->fetchAll();
} catch (Throwable $error) {
    error_log($error->getMessage());
    if ($error instanceof RuntimeException && http_response_code() === 403) {
        $message = $error->getMessage();
    } else {
        http_response_code(500);
        $message = 'Application error. Check server configuration and database setup.';
    }
    $products = [];
}
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Inventory Management</title></head><body>
<h1>Inventory Management System</h1><p><?= e($message) ?></p>
<form method="post"><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><label>SKU <input name="sku" maxlength="64" required></label><label>Product <input name="product_name" maxlength="160" required></label><label>Unit price <input type="number" name="unit_price" min="0" step="0.01" required></label><button>Add product</button></form>
<h2>Products</h2><table border="1"><tr><th>SKU</th><th>Product</th><th>Quantity</th><th>Reorder level</th><th>Price</th></tr>
<?php foreach ($products as $p): ?><tr><td><?= e($p['sku']) ?></td><td><?= e($p['product_name']) ?></td><td><?= (int)$p['quantity'] ?></td><td><?= (int)$p['reorder_level'] ?></td><td><?= e((string)$p['unit_price']) ?></td></tr><?php endforeach; ?>
</table></body></html>
