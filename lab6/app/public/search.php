<?php require __DIR__ . '/../src/db.php'; page_start('Пошук студентів');
$q = trim((string)($_GET['q'] ?? ''));
?>
<form method="get"><input name="q" value="<?= e($q) ?>"> <button>Шукати</button></form>
<?php
if ($q !== '') {
    echo '<p>Результати для: ' . e($q) . '</p>';
    $stmt =$pdo->prepare('SELECT id, full_name, group_name, email FROM students WHERE full_name LIKE ?');
    $stmt->execute(['%' .$q . '%']);
    $rows =$stmt->fetchAll();
    echo '<table border="1"><tr><th>ID</th><th>ПІБ</th><th>Група</th><th>Email</th></tr>';
    foreach ($rows as$r) {
        echo '<tr><td>' . e((string)$r['id']) . '</td><td>' . e($r['full_name'])
           . '</td><td>' . e($r['group_name']) . '</td><td>' . e($r['email']) . '</td></tr>';
    }
    echo '</table>';
}
page_end();
