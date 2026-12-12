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
        $name = trim((string)($_POST['full_name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190 || mb_strlen($phone) > 30) {
            http_response_code(422);
            $message = 'Enter a valid name, email address, and phone number.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO students (full_name, email, phone) VALUES (?, ?, ?)');
            $stmt->execute([$name, $email, $phone ?: null]);
            header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'), true, 303);
            exit;
        }
    }
    $students = $pdo->query('SELECT id, full_name, email, phone FROM students ORDER BY id DESC')->fetchAll();
} catch (Throwable $error) {
    error_log($error->getMessage());
    if ($error instanceof RuntimeException && http_response_code() === 403) {
        $message = $error->getMessage();
    } else {
        http_response_code(500);
        $message = 'Application error. Check server configuration and database setup.';
    }
    $students = [];
}
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Student Management</title></head><body>
<h1>Student Management System</h1><p><?= e($message) ?></p>
<form method="post"><input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>"><label>Name <input name="full_name" maxlength="120" required></label><label>Email <input type="email" name="email" maxlength="190" required></label><label>Phone <input name="phone" maxlength="30"></label><button>Add student</button></form>
<h2>Students</h2><table border="1"><tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th></tr>
<?php foreach ($students as $s): ?><tr><td><?= (int)$s['id'] ?></td><td><?= e($s['full_name']) ?></td><td><?= e($s['email']) ?></td><td><?= e((string)($s['phone'] ?? '')) ?></td></tr><?php endforeach; ?>
</table></body></html>
