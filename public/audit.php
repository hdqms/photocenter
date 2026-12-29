<?php

require_once __DIR__ . '/../src/auth.php';
require_login();

$tableFilter = trim($_GET['table'] ?? '');
$actionFilter = trim($_GET['action'] ?? '');

$where = [];
$params = [];

if (in_array($tableFilter, ['Order', 'Client'], true)) {
    $where[] = 'table_name = :table_name';
    $params['table_name'] = $tableFilter;
}
if (in_array($actionFilter, ['INSERT', 'UPDATE', 'DELETE'], true)) {
    $where[] = 'action_type = :action_type';
    $params['action_type'] = $actionFilter;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT log_id, changed_at, table_name, action_type, record_id, changed_by, details
     FROM AuditLog
     $whereSql
     ORDER BY log_id DESC
     LIMIT 100"
);
$stmt->execute($params);
$logs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Фотоцентр — Журнал змін</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php require __DIR__ . '/../src/nav.php'; ?>
<main>
    <h2>Журнал змін (тригери БД)</h2>

    <form method="get" action="audit.php" class="toolbar">
        <select name="table">
            <option value="">Усі таблиці</option>
            <option value="Order" <?= $tableFilter === 'Order' ? 'selected' : '' ?>>Order (Замовлення)</option>
            <option value="Client" <?= $tableFilter === 'Client' ? 'selected' : '' ?>>Client (Клієнти)</option>
        </select>

        <select name="action">
            <option value="">Усі дії</option>
            <option value="INSERT" <?= $actionFilter === 'INSERT' ? 'selected' : '' ?>>INSERT</option>
            <option value="UPDATE" <?= $actionFilter === 'UPDATE' ? 'selected' : '' ?>>UPDATE</option>
            <option value="DELETE" <?= $actionFilter === 'DELETE' ? 'selected' : '' ?>>DELETE</option>
        </select>

        <button type="submit">Фільтрувати</button>
        <a href="audit.php" class="cancel-btn">Скинути</a>
    </form>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Дата і час</th>
                <th>Таблиця</th>
                <th>Дія</th>
                <th>ID запису</th>
                <th>Користувач БД</th>
                <th>Деталі</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($logs)): ?>
                <tr><td colspan="7">Поки що записів немає. Додайте або відредагуйте клієнта чи замовлення, щоб перевірити тригер.</td></tr>
            <?php endif; ?>
            <?php foreach ($logs as $row): ?>
                <tr>
                    <td><?= (int) $row['log_id'] ?></td>
                    <td><?= e($row['changed_at']) ?></td>
                    <td><?= e($row['table_name']) ?></td>
                    <td><strong><?= e($row['action_type']) ?></strong></td>
                    <td><?= (int) $row['record_id'] ?></td>
                    <td><?= e($row['changed_by']) ?></td>
                    <td><?= e($row['details']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</main>
</body>
</html>
