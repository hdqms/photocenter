<?php require __DIR__ . '/../src/db.php'; page_start('Гостьова книга');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $author = trim((string)($_POST['author'] ?? ''));
    $body   = trim((string)($_POST['body'] ?? ''));
    if ($author !== '' && $body !== '' && mb_strlen($author) <= 100 && mb_strlen($body) <= 2000) {$st = $pdo->prepare('INSERT INTO messages (author, body) VALUES (?, ?)');$st->execute([$author,$body]);
    }
}
?>
<form method="post">
  <?= csrf_field() ?>
  Ім'я: <input name="author"><br><textarea name="body" rows="3" cols="40"></textarea><br><button>Надіслати</button>
</form><hr>
<?php
foreach ($pdo->query('SELECT author, body, created_at FROM messages ORDER BY id DESC') as$m) {
    echo '<p><b>' . e($m['author']) . '</b> (' . e((string)$m['created_at']) . '):<br>' . nl2br(e($m['body'])) . '</p>';
}
page_end();
