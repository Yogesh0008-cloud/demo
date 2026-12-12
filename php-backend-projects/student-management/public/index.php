<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
header('Content-Type: text/html; charset=utf-8');
$message = '';
try {
    $pdo = database();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = trim((string)($_POST['full_name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            http_response_code(422);
            $message = 'Enter a valid name and email address.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO students (full_name, email, phone) VALUES (?, ?, ?)');
            $stmt->execute([$name, $email, $phone ?: null]);
            header('Location: /');
            exit;
        }
    }
    $students = $pdo->query('SELECT id, full_name, email, phone FROM students ORDER BY id DESC')->fetchAll();
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(500);
    $message = 'Application error. Check server configuration and database setup.';
    $students = [];
}
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Student Management</title></head><body>
<h1>Student Management System</h1><p><?= e($message) ?></p>
<form method="post"><label>Name <input name="full_name" maxlength="120" required></label><label>Email <input type="email" name="email" maxlength="190" required></label><label>Phone <input name="phone" maxlength="30"></label><button>Add student</button></form>
<h2>Students</h2><table border="1"><tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th></tr>
<?php foreach ($students as $s): ?><tr><td><?= (int)$s['id'] ?></td><td><?= e($s['full_name']) ?></td><td><?= e($s['email']) ?></td><td><?= e((string)($s['phone'] ?? '')) ?></td></tr><?php endforeach; ?>
</table></body></html>
