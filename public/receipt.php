<?php

require_once __DIR__ . '/../src/auth.php';
require_login();

$orderId = (int) ($_GET['id'] ?? 0);
if ($orderId <= 0) {
    http_response_code(400);
    exit('Некоректний номер замовлення.');
}

$stmt = $pdo->prepare(
    "SELECT
        o.order_id,
        o.order_date,
        o.total_amount,
        o.status,
        c.full_name AS client_name,
        c.phone AS client_phone,
        e.full_name AS employee_name
     FROM `Order` o
     JOIN Client c ON c.client_id = o.client_id
     JOIN Employee e ON e.employee_id = o.employee_id
     WHERE o.order_id = :id"
);
$stmt->execute(['id' => $orderId]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    exit('Замовлення не знайдено.');
}

$itemsStmt = $pdo->prepare(
    "SELECT s.service_name, oi.quantity, oi.unit_price, (oi.quantity * oi.unit_price) AS line_total
     FROM OrderItem oi
     JOIN Service s ON s.service_id = oi.service_id
     WHERE oi.order_id = :id
     ORDER BY oi.item_id"
);
$itemsStmt->execute(['id' => $orderId]);
$items = $itemsStmt->fetchAll();

$payStmt = $pdo->prepare(
    "SELECT payment_date, payment_type, amount
     FROM Payment
     WHERE order_id = :id
     ORDER BY payment_date"
);
$payStmt->execute(['id' => $orderId]);
$payments = $payStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Квитанція замовлення №<?= (int) $order['order_id'] ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="no-print">
    <?php require __DIR__ . '/../src/nav.php'; ?>
</div>
<main class="receipt-box">
    <div class="toolbar no-print">
        <button type="button" onclick="window.print()">Друкувати / Зберегти в PDF</button>
        <a class="cancel-btn" href="reports.php">Назад до звітів</a>
    </div>

    <h2>Фотоцентр — Квитанція №<?= (int) $order['order_id'] ?></h2>
    <p><strong>Дата оформлення:</strong> <?= e($order['order_date']) ?></p>
    <p><strong>Клієнт:</strong> <?= e($order['client_name']) ?> (<?= e($order['client_phone'] ?? '—') ?>)</p>
    <p><strong>Прийняв працівник:</strong> <?= e($order['employee_name']) ?></p>
    <p><strong>Статус:</strong> <?= e($order['status']) ?></p>

    <h3>Склад замовлення</h3>
    <table>
        <thead>
            <tr>
                <th>Послуга</th>
                <th>К-сть</th>
                <th>Ціна, грн</th>
                <th>Разом, грн</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($items)): ?>
                <tr><td colspan="4">Позиції не вказані.</td></tr>
            <?php endif; ?>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= e($item['service_name']) ?></td>
                    <td><?= (int) $item['quantity'] ?></td>
                    <td><?= number_format((float) $item['unit_price'], 2, '.', ' ') ?></td>
                    <td><?= number_format((float) $item['line_total'], 2, '.', ' ') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <p class="receipt-total">
        <strong>Загальна сума: <?= number_format((float) $order['total_amount'], 2, '.', ' ') ?> грн</strong>
    </p>

    <?php if (!empty($payments)): ?>
        <h3>Оплати</h3>
        <table>
            <thead>
                <tr>
                    <th>Дата</th>
                    <th>Спосіб</th>
                    <th>Сума, грн</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($payments as $p): ?>
                    <tr>
                        <td><?= e($p['payment_date']) ?></td>
                        <td><?= e($p['payment_type']) ?></td>
                        <td><?= number_format((float) $p['amount'], 2, '.', ' ') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main>
</body>
</html>
