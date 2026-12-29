<?php

require_once __DIR__ . '/../src/auth.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Введіть логін і пароль.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT u.user_id, u.username, u.full_name, u.password_hash, u.role_id, r.role_name
             FROM UserAccount u
             JOIN Role r ON r.role_id = u.role_id
             WHERE u.username = :username
             LIMIT 1'
        );
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'user_id' => (int) $user['user_id'],
                'username' => $user['username'],
                'full_name' => $user['full_name'],
                'role_id' => (int) $user['role_id'],
                'role_name' => $user['role_name'],
            ];
            header('Location: index.php');
            exit;
        }

        $error = 'Невірний логін або пароль.';
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Фотоцентр — Вхід</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php require __DIR__ . '/../src/nav.php'; ?>
<main class="auth-main">
    <h2>Вхід у систему</h2>

    <?php if ($error !== ''): ?>
        <div class="errors"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="login.php" class="client-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <label for="username">Логін</label>
        <input id="username" name="username" type="text" required value="<?= e($username) ?>">

        <label for="password">Пароль</label>
        <input id="password" name="password" type="password" required>

        <div class="toolbar">
            <button type="submit">Увійти</button>
            <a class="cancel-btn" href="register.php">Реєстрація</a>
        </div>
    </form>

    <div class="auth-hint">
        <strong>Тестові облікові записи:</strong>
        <ul>
            <li><code>admin</code> / <code>admin123</code> — Адміністратор</li>
            <li><code>manager</code> / <code>manager123</code> — Менеджер</li>
            <li><code>staff</code> / <code>staff123</code> — Працівник (перегляд)</li>
        </ul>
    </div>
</main>
</body>
</html>
