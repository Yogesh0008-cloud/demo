<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/database.php';
header('Content-Type: text/html; charset=utf-8');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function redirectHome(): never {
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'), true, 303);
    exit;
}

$message = '';
$products = [];
try {
    $pdo = database();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            throw new RuntimeException('Invalid form token. Refresh the page and try again.');
        }
        $action = (string)($_POST['action'] ?? 'create');
        if ($action === 'delete') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id || $id < 1) {
                throw new InvalidArgumentException('Invalid product ID.');
            }
            $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
            $stmt->execute([$id]);
            redirectHome();
        }
        if ($action === 'stock') {
            $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
            $type = (string)($_POST['movement_type'] ?? '');
            $note = trim((string)($_POST['note'] ?? ''));
            if (!$productId || $productId < 1 || !$quantity || $quantity < 1 || $quantity > 1000000
                || !in_array($type, ['IN', 'OUT'], true) || mb_strlen($note) > 255) {
                throw new InvalidArgumentException('Choose a product, movement type, and a quantity between 1 and 1,000,000.');
            }
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT quantity FROM products WHERE id = ? FOR UPDATE');
            $stmt->execute([$productId]);
            $product = $stmt->fetch();
            if (!$product) {
                throw new InvalidArgumentException('Selected product was not found.');
            }
            $current = (int)$product['quantity'];
            if ($type === 'OUT' && $quantity > $current) {
                throw new InvalidArgumentException('Insufficient stock. Current quantity: ' . $current . '.');
            }
            $newQuantity = $type === 'IN' ? $current + $quantity : $current - $quantity;
            $update = $pdo->prepare('UPDATE products SET quantity = ? WHERE id = ?');
            $update->execute([$newQuantity, $productId]);
            $movement = $pdo->prepare('INSERT INTO stock_movements (product_id, movement_type, quantity, note) VALUES (?, ?, ?, ?)');
            $movement->execute([$productId, $type, $quantity, $note !== '' ? $note : null]);
            $pdo->commit();
            redirectHome();
        }

        $sku = strtoupper(trim((string)($_POST['sku'] ?? '')));
        $name = trim((string)($_POST['product_name'] ?? ''));
        $price = filter_var($_POST['unit_price'] ?? null, FILTER_VALIDATE_FLOAT);
        $reorder = filter_var($_POST['reorder_level'] ?? 5, FILTER_VALIDATE_INT);
        if ($sku === '' || mb_strlen($sku) > 64 || $name === '' || mb_strlen($name) > 160
            || $price === false || $price < 0 || $reorder === false || $reorder < 0) {
            throw new InvalidArgumentException('Enter a valid SKU, product name, non-negative price, and reorder level.');
        }
        if ($action === 'update') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id || $id < 1) {
                throw new InvalidArgumentException('Invalid product ID.');
            }
            $stmt = $pdo->prepare('UPDATE products SET sku = ?, product_name = ?, unit_price = ?, reorder_level = ? WHERE id = ?');
            $stmt->execute([$sku, $name, $price, $reorder, $id]);
        } elseif ($action === 'create') {
            $stmt = $pdo->prepare('INSERT INTO products (sku, product_name, unit_price, reorder_level) VALUES (?, ?, ?, ?)');
            $stmt->execute([$sku, $name, $price, $reorder]);
        } else {
            throw new InvalidArgumentException('Unknown form action.');
        }
        redirectHome();
    }

    $products = $pdo->query('SELECT id, sku, product_name, quantity, reorder_level, unit_price FROM products ORDER BY id DESC')->fetchAll();
    $movements = $pdo->query(
        'SELECT sm.id, sm.movement_type, sm.quantity, sm.note, sm.created_at, p.sku, p.product_name
         FROM stock_movements sm JOIN products p ON p.id = sm.product_id
         ORDER BY sm.id DESC LIMIT 20'
    )->fetchAll();
} catch (InvalidArgumentException | RuntimeException $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $message = $error->getMessage();
    if (http_response_code() === 200) {
        http_response_code(422);
    }
} catch (PDOException $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($error->getMessage());
    $message = $error->getCode() === '23000'
        ? 'That SKU already exists or this product has stock movement records and cannot be deleted.'
        : 'Database error. Check the database configuration and try again.';
    http_response_code(422);
} catch (Throwable $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($error->getMessage());
    $message = 'Application error. Check server configuration and database setup.';
    http_response_code(500);
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Inventory Management System</title>
<style>
body{font:16px system-ui,sans-serif;max-width:1100px;margin:32px auto;padding:0 16px;color:#202938}
section{margin:26px 0;padding:16px;border:1px solid #dce1e8;border-radius:10px}
form{display:flex;gap:10px;flex-wrap:wrap;margin:12px 0}label{display:grid;gap:4px}
input,select{padding:9px;border:1px solid #aab4c2;border-radius:6px}button,.link{padding:9px 13px;border:0;border-radius:6px;background:#185abd;color:white;text-decoration:none;cursor:pointer}
table{width:100%;border-collapse:collapse;margin-top:12px}th,td{text-align:left;padding:9px;border-bottom:1px solid #dce1e8}
.notice{padding:10px;background:#fff1d6;border-radius:6px}.actions{display:flex;gap:8px;align-items:center}.inline{display:inline}
.low{font-weight:bold}
</style>
</head>
<body>
<h1>Inventory Management System</h1>
<p>Manage products and record stock movements using Core PHP, PDO, and MySQL.</p>
<?php if ($message !== ''): ?><p class="notice"><?= e($message) ?></p><?php endif; ?>
<section><h2>Add product</h2>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="create">
<label>SKU<input name="sku" maxlength="64" required></label>
<label>Product name<input name="product_name" maxlength="160" required></label>
<label>Unit price<input type="number" name="unit_price" min="0" step="0.01" required></label>
<label>Reorder level<input type="number" name="reorder_level" min="0" value="5" required></label>
<button type="submit">Add product</button></form></section>
<section><h2>Record stock movement</h2>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="stock">
<label>Product<select name="product_id" required><option value="">Select product</option>
<?php foreach ($products as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e($p['sku'] . ' — ' . $p['product_name']) ?> (stock: <?= (int)$p['quantity'] ?>)</option><?php endforeach; ?>
</select></label>
<label>Movement<select name="movement_type" required><option value="IN">Stock in</option><option value="OUT">Stock out</option></select></label>
<label>Quantity<input type="number" name="quantity" min="1" max="1000000" required></label>
<label>Note<input name="note" maxlength="255"></label><button type="submit">Save movement</button>
</form></section>
<section><h2>Products (<?= count($products) ?>)</h2>
<table><thead><tr><th>SKU</th><th>Product</th><th>Stock</th><th>Reorder level</th><th>Price</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($products as $p): ?>
<tr><td><?= e((string)$p['sku']) ?></td><td><?= e((string)$p['product_name']) ?></td>
<td class="<?= (int)$p['quantity'] <= (int)$p['reorder_level'] ? 'low' : '' ?>"><?= (int)$p['quantity'] ?><?= (int)$p['quantity'] <= (int)$p['reorder_level'] ? ' — Low stock' : '' ?></td>
<td><?= (int)$p['reorder_level'] ?></td><td><?= e((string)$p['unit_price']) ?></td>
<td><div class="actions"><a class="link" href="?edit=<?= (int)$p['id'] ?>">Edit</a>
<form class="inline" method="post" onsubmit="return confirm('Delete this product? Products with movement history cannot be deleted.')">
<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button type="submit">Delete</button></form></div></td></tr>
<?php endforeach; ?>
<?php if (!$products): ?><tr><td colspan="6">No products have been added yet.</td></tr><?php endif; ?>
</tbody></table>
<?php if (isset($_GET['edit'])):
$editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
$editProduct = null;
if ($editId && $editId > 0) {
    $find = $pdo->prepare('SELECT id, sku, product_name, unit_price, reorder_level FROM products WHERE id = ?');
    $find->execute([$editId]);
    $editProduct = $find->fetch() ?: null;
}
?>
<?php if ($editProduct): ?><h3>Edit product</h3>
<form method="post"><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int)$editProduct['id'] ?>">
<label>SKU<input name="sku" maxlength="64" required value="<?= e((string)$editProduct['sku']) ?>"></label>
<label>Product name<input name="product_name" maxlength="160" required value="<?= e((string)$editProduct['product_name']) ?>"></label>
<label>Unit price<input type="number" name="unit_price" min="0" step="0.01" required value="<?= e((string)$editProduct['unit_price']) ?>"></label>
<label>Reorder level<input type="number" name="reorder_level" min="0" required value="<?= (int)$editProduct['reorder_level'] ?>"></label>
<button type="submit">Save changes</button><a class="link" href="<?= e(strtok($_SERVER['REQUEST_URI'], '?')) ?>">Cancel</a></form>
<?php endif; endif; ?>
</section>
<section><h2>Recent stock movements</h2>
<table><thead><tr><th>Date</th><th>SKU</th><th>Product</th><th>Type</th><th>Quantity</th><th>Note</th></tr></thead><tbody>
<?php foreach (($movements ?? []) as $m): ?><tr><td><?= e((string)$m['created_at']) ?></td><td><?= e((string)$m['sku']) ?></td><td><?= e((string)$m['product_name']) ?></td><td><?= e((string)$m['movement_type']) ?></td><td><?= (int)$m['quantity'] ?></td><td><?= e((string)($m['note'] ?? '')) ?></td></tr><?php endforeach; ?>
<?php if (empty($movements)): ?><tr><td colspan="6">No stock movements recorded yet.</td></tr><?php endif; ?>
</tbody></table></section>
</body></html>
