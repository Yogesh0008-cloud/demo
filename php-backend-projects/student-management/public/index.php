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
$editing = null;
$students = [];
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
                throw new InvalidArgumentException('Invalid student ID.');
            }
            $stmt = $pdo->prepare('DELETE FROM students WHERE id = ?');
            $stmt->execute([$id]);
            redirectHome();
        }

        $name = trim((string)($_POST['full_name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || mb_strlen($email) > 190 || mb_strlen($phone) > 30) {
            throw new InvalidArgumentException('Enter a valid name, email address, and phone number (maximum 30 characters).');
        }

        if ($action === 'update') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id || $id < 1) {
                throw new InvalidArgumentException('Invalid student ID.');
            }
            $stmt = $pdo->prepare('UPDATE students SET full_name = ?, email = ?, phone = ? WHERE id = ?');
            $stmt->execute([$name, $email, $phone !== '' ? $phone : null, $id]);
        } elseif ($action === 'create') {
            $stmt = $pdo->prepare('INSERT INTO students (full_name, email, phone) VALUES (?, ?, ?)');
            $stmt->execute([$name, $email, $phone !== '' ? $phone : null]);
        } else {
            throw new InvalidArgumentException('Unknown form action.');
        }
        redirectHome();
    }

    if (isset($_GET['edit'])) {
        $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
        if ($id && $id > 0) {
            $stmt = $pdo->prepare('SELECT id, full_name, email, phone FROM students WHERE id = ?');
            $stmt->execute([$id]);
            $editing = $stmt->fetch() ?: null;
        }
    }
    $students = $pdo->query('SELECT id, full_name, email, phone, created_at FROM students ORDER BY id DESC')->fetchAll();
} catch (InvalidArgumentException | RuntimeException $error) {
    $message = $error->getMessage();
    if (http_response_code() === 200) {
        http_response_code(422);
    }
} catch (PDOException $error) {
    error_log($error->getMessage());
    $message = $error->getCode() === '23000'
        ? 'That email address is already registered.'
        : 'Database error. Check the database configuration and try again.';
    http_response_code(422);
} catch (Throwable $error) {
    error_log($error->getMessage());
    $message = 'Application error. Check server configuration and database setup.';
    http_response_code(500);
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Student Management System</title>
<style>
body{font:16px system-ui,sans-serif;max-width:1050px;margin:32px auto;padding:0 16px;color:#202938}
form{display:flex;gap:10px;flex-wrap:wrap;margin:14px 0}label{display:grid;gap:4px}
input{padding:9px;border:1px solid #aab4c2;border-radius:6px}button,.link{padding:9px 13px;border:0;border-radius:6px;background:#185abd;color:white;text-decoration:none;cursor:pointer}
table{width:100%;border-collapse:collapse;margin-top:18px}th,td{text-align:left;padding:10px;border-bottom:1px solid #dce1e8}
.notice{padding:10px;background:#fff1d6;border-radius:6px}.actions{display:flex;gap:8px;align-items:center}.inline{display:inline}
</style>
</head>
<body>
<h1>Student Management System</h1>
<p>Manage student records using Core PHP, PDO, and MySQL.</p>
<?php if ($message !== ''): ?><p class="notice"><?= e($message) ?></p><?php endif; ?>
<h2><?= $editing ? 'Edit student' : 'Add student' ?></h2>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
<input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
<?php if ($editing): ?><input type="hidden" name="id" value="<?= (int)$editing['id'] ?>"><?php endif; ?>
<label>Full name<input name="full_name" maxlength="120" required value="<?= e((string)($editing['full_name'] ?? '')) ?>"></label>
<label>Email<input type="email" name="email" maxlength="190" required value="<?= e((string)($editing['email'] ?? '')) ?>"></label>
<label>Phone<input name="phone" maxlength="30" value="<?= e((string)($editing['phone'] ?? '')) ?>"></label>
<button type="submit"><?= $editing ? 'Save changes' : 'Add student' ?></button>
<?php if ($editing): ?><a class="link" href="<?= e(strtok($_SERVER['REQUEST_URI'], '?')) ?>">Cancel</a><?php endif; ?>
</form>
<h2>Student records (<?= count($students) ?>)</h2>
<table><thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($students as $row): ?>
<tr><td><?= (int)$row['id'] ?></td><td><?= e((string)$row['full_name']) ?></td><td><?= e((string)$row['email']) ?></td><td><?= e((string)($row['phone'] ?? '')) ?></td>
<td><div class="actions"><a class="link" href="?edit=<?= (int)$row['id'] ?>">Edit</a>
<form class="inline" method="post" onsubmit="return confirm('Delete this student record?')">
<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button type="submit">Delete</button>
</form></div></td></tr>
<?php endforeach; ?>
<?php if (!$students): ?><tr><td colspan="5">No students have been added yet.</td></tr><?php endif; ?>
</tbody></table>
</body></html>
