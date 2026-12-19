<?php require __DIR__ . '/../src/db.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim((string)($_POST['login'] ?? ''));
    $pass  = (string)($_POST['password'] ?? '');
    $stmt  = $pdo->prepare('SELECT id, login, password_md5 FROM users WHERE login = ? LIMIT 1');
    $stmt->execute([$login]);
    $row = $stmt->fetch();
    $ok  = $row && (
        password_verify($pass, $row['password_md5'])
        || hash_equals((string)$row['password_md5'], md5($pass))
    );
    if ($ok) {
        session_regenerate_id(true);
        $_SESSION['uid']   = (int)$row['id'];
        $_SESSION['login'] = $row['login'];
        $msg = 'Вітаю, ' . e($row['login']) . '!';
    } else {
        $msg = 'Невірний логін або пароль';
    }
}
page_start('Вхід');
if ($msg !== '') { echo "<p>$msg</p>"; }
?>
<form method="post">

cat <<'EOF' > app/public/login.php
<?php require __DIR__ . '/../src/db.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare('SELECT id, login, password_md5 FROM users WHERE login = ? LIMIT 1');
    $stmt->execute([trim((string)($_POST['login'] ?? ''))]);
    $row = $stmt->fetch();
    $pass = (string)($_POST['password'] ?? '');
    if ($row && (password_verify($pass, $row['password_md5']) || hash_equals((string)$row['password_md5'], md5($pass)))) {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$row['id']; $_SESSION['login'] = $row['login'];
        $msg = 'Вітаю, ' . e($row['login']) . '!';
    } else { $msg = 'Невірний логін або пароль'; }
}
page_start('Вхід');
if ($msg !== '') echo "<p>$msg</p>";
?>
<form method="post"><?= csrf_field() ?> Логін: <input name="login"> Пароль: <input name="password" type="password"> <button>Увійти</button></form>
<?php page_end();
