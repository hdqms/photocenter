<?php require __DIR__ . '/../src/db.php'; page_start('Профіль');
if (!isset($_SESSION['uid'])) { echo 'Спершу увійдіть.'; page_end(); exit; }
$uid = (int)$_SESSION['uid'];
if (isset($_GET['id']) && (int)$_GET['id'] !== $uid) {
    http_response_code(403);
    echo 'Доступ заборонено.';
    page_end();
    exit;
}
$stmt = $pdo->prepare('SELECT login, email, secret_note, balance FROM users WHERE id = ?');
$stmt->execute([$uid]);
$row = $stmt->fetch();
if ($row) {
    echo '<p>Логін: ' . e($row['login'])
       . '<br>Email: ' . e($row['email'])
       . '<br>Баланс: ' . e((string)$row['balance'])
       . '<br>Нотатка: ' . e($row['secret_note']) . '</p>';
} else {
    echo 'Не знайдено';
}
page_end();
