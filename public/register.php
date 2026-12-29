<?php

require_once __DIR__ . '/../src/auth.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$errors = [];
$username = '';
$fullName = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $username = trim($_POST['username'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        $errors[] = 'Логін має містити 3–50 латинських літер, цифр або символ _.';
    }
    if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 100) {
        $errors[] = 'ПІБ має містити від 2 до 100 символів.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Пароль має містити щонайменше 6 символів.';
    }
    if ($password !== $passwordConfirm) {
        $errors[] = 'Паролі не співпадають.';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO UserAccount (username, full_name, password_hash, role_id)
                 VALUES (:username, :full_name, :password_hash, :role_id)'
            );
            $stmt->execute([
                'username' => $username,
                'full_name' => $fullName,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'role_id' => 3,
            ]);

            header('Location: login.php');
            exit;
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) == 1062) {
                $errors[] = 'Користувач із таким логіном уже існує.';
            } else {
                $errors[] = 'Помилка збереження користувача.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Фотоцентр — Реєстрація</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php require __DIR__ . '/../src/nav.php'; ?>
<main class="auth-main">
    <h2>Реєстрація</h2>

    <?php if (!empty($errors)): ?>
        <div class="errors">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="register.php" class="client-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <label for="username">Логін</label>
        <input id="username" name="username" type="text" required value="<?= e($username) ?>">

        <label for="full_name">ПІБ</label>
        <input id="full_name" name="full_name" type="text" required value="<?= e($fullName) ?>">

        <label for="password">Пароль (мін. 6 символів)</label>
        <input id="password" name="password" type="password" required>

        <label for="password_confirm">Підтвердження пароля</label>
        <input id="password_confirm" name="password_confirm" type="password" required>

        <div class="toolbar">
            <button type="submit">Зареєструватися</button>
            <a class="cancel-btn" href="login.php">Вже маю акаунт</a>
        </div>
    </form>
</main>
</body>
</html>
