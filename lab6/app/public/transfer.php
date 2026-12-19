<?php require __DIR__ . '/../src/db.php'; page_start('Переказ коштів');
if (!isset($_SESSION['uid'])) { echo 'Спершу увійдіть.'; page_end(); exit; }
$uid = (int)$_SESSION['uid'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        http_response_code(403);
        echo 'Невірний CSRF-токен.';
    } else {
        $to     = filter_input(INPUT_POST, 'to', FILTER_VALIDATE_INT);
        $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
        if (!$to || $to <= 0 || $to === $uid || $amount === false || $amount <= 0 || $amount > 100000) {
            http_response_code(400);
            echo 'Некоректні параметри переказу.';
        } else {
            try {
                $pdo->beginTransaction();
                $s = $pdo->prepare('SELECT balance FROM users WHERE id = ? FOR UPDATE');
                $s->execute([$uid]);
                $bal = $s->fetchColumn();

                $r = $pdo->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
                $r->execute([$to]);
                if ($bal === false || !$r->fetch() || (float)$bal < $amount) {
                    $pdo->rollBack();
                    http_response_code(400);
                    echo 'Недостатньо коштів або отримувач не існує.';
                } else {
                    $pdo->prepare('UPDATE users SET balance = balance - ? WHERE id = ?')->execute([$amount, $uid]);
                    $pdo->prepare('UPDATE users SET balance = balance + ? WHERE id = ?')->execute([$amount, $to]);
                    $pdo->commit();
                    echo 'Переказано ' . e((string)$amount) . ' користувачу #' . e((string)$to);
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                error_log($e->getMessage());
                http_response_code(500);
                echo 'Помилка виконання переказу.';
            }
        }
    }
}
$stmt = $pdo->prepare('SELECT balance FROM users WHERE id = ?');
$stmt->execute([$uid]);
$bal = $stmt->fetchColumn();
echo '<p>Ваш баланс: ' . e((string)$bal) . '</p>';
?>
<form method="post">
  <?= csrf_field() ?>
  Кому (ID): <input name="to"> Сума: <input name="amount"> <button>Надіслати</button>
</form>
<?php page_end();
