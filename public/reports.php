<?php

require_once __DIR__ . '/../src/auth.php';
require_login();

$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');
$categoryId = (int) ($_GET['category_id'] ?? 0);
$minAmount = trim($_GET['min_amount'] ?? '');

$categories = $pdo->query(
    'SELECT category_id, category_name FROM ServiceCategory ORDER BY category_name'
)->fetchAll();

// 1. Загальна статистика за обраний період
$orderWhere = [];
$orderParams = [];

if ($dateFrom !== '') {
    $orderWhere[] = 'DATE(o.order_date) >= :date_from';
    $orderParams['date_from'] = $dateFrom;
}
if ($dateTo !== '') {
    $orderWhere[] = 'DATE(o.order_date) <= :date_to';
    $orderParams['date_to'] = $dateTo;
}
if ($minAmount !== '' && is_numeric($minAmount)) {
    $orderWhere[] = 'o.total_amount >= :min_amount';
    $orderParams['min_amount'] = (float) $minAmount;
}

$whereSql = $orderWhere ? 'WHERE ' . implode(' AND ', $orderWhere) : '';

$summaryStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS orders_count,
        COALESCE(SUM(o.total_amount), 0) AS total_revenue,
        COALESCE(AVG(o.total_amount), 0) AS avg_check
     FROM `Order` o
     $whereSql"
);
$summaryStmt->execute($orderParams);
$summary = $summaryStmt->fetch();

$bookingsCount = (int) $pdo->query('SELECT COUNT(*) FROM Booking')->fetchColumn();

// 2. Звіт за категоріями послуг (JOIN + GROUP BY)
$catWhere = [];
$catParams = [];

if ($dateFrom !== '') {
    $catWhere[] = 'DATE(o.order_date) >= :date_from';
    $catParams['date_from'] = $dateFrom;
}
if ($dateTo !== '') {
    $catWhere[] = 'DATE(o.order_date) <= :date_to';
    $catParams['date_to'] = $dateTo;
}
if ($categoryId > 0) {
    $catWhere[] = 'sc.category_id = :category_id';
    $catParams['category_id'] = $categoryId;
}

$catWhereSql = $catWhere ? 'WHERE ' . implode(' AND ', $catWhere) : '';

$catStmt = $pdo->prepare(
    "SELECT
        sc.category_name,
        COUNT(DISTINCT oi.order_id) AS orders_cnt,
        COALESCE(SUM(oi.quantity), 0) AS items_qty,
        COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS revenue
     FROM ServiceCategory sc
     LEFT JOIN Service s ON s.category_id = sc.category_id
     LEFT JOIN OrderItem oi ON oi.service_id = s.service_id
     LEFT JOIN `Order` o ON o.order_id = oi.order_id
     $catWhereSql
     GROUP BY sc.category_id, sc.category_name
     ORDER BY revenue DESC"
);
$catStmt->execute($catParams);
$categoryReport = $catStmt->fetchAll();

// 3. Деталізація замовлень із клієнтами та працівниками (JOIN)
$ordersStmt = $pdo->prepare(
    "SELECT
        o.order_id,
        o.order_date,
        c.full_name AS client_name,
        e.full_name AS employee_name,
        o.total_amount,
        o.status
     FROM `Order` o
     JOIN Client c ON c.client_id = o.client_id
     JOIN Employee e ON e.employee_id = o.employee_id
     $whereSql
     ORDER BY o.order_date DESC, o.order_id DESC"
);
$ordersStmt->execute($orderParams);
$ordersReport = $ordersStmt->fetchAll();

// 4. Підзапит: замовлення, дорожчі за середню вартість
$aboveAvg = $pdo->query(
    "SELECT o.order_id, c.full_name AS client_name, o.order_date, o.total_amount, o.status
     FROM `Order` o
     JOIN Client c ON c.client_id = o.client_id
     WHERE o.total_amount > (SELECT AVG(total_amount) FROM `Order`)
     ORDER BY o.total_amount DESC"
)->fetchAll();

$exportQuery = http_build_query([
    'date_from' => $dateFrom,
    'date_to' => $dateTo,
    'category_id' => $categoryId > 0 ? $categoryId : '',
    'min_amount' => $minAmount,
]);
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Фотоцентр — Звіти й аналітика</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php require __DIR__ . '/../src/nav.php'; ?>
<main>
    <h2>Звіти й аналітика</h2>

    <form method="get" action="reports.php" class="toolbar">
        <input type="date" name="date_from" value="<?= e($dateFrom) ?>" title="Дата від">
        <input type="date" name="date_to" value="<?= e($dateTo) ?>" title="Дата до">

        <select name="category_id">
            <option value="0">Усі категорії</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['category_id'] ?>"
                    <?= $categoryId === (int) $cat['category_id'] ? 'selected' : '' ?>>
                    <?= e($cat['category_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <input type="number" step="0.01" min="0" name="min_amount"
               placeholder="Мін. сума, грн" value="<?= e($minAmount) ?>">

        <button type="submit">Застосувати</button>
        <a href="reports.php" class="cancel-btn">Скинути</a>
    </form>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Замовлень</div>
            <div class="stat-value"><?= (int) $summary['orders_count'] ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Загальна виручка</div>
            <div class="stat-value"><?= number_format((float) $summary['total_revenue'], 2, '.', ' ') ?> грн</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Середній чек</div>
            <div class="stat-value"><?= number_format((float) $summary['avg_check'], 2, '.', ' ') ?> грн</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Усього бронювань</div>
            <div class="stat-value"><?= $bookingsCount ?></div>
        </div>
    </div>

    <div class="toolbar">
        <a class="add-btn" href="export.php?type=orders&<?= e($exportQuery) ?>">Експорт замовлень (CSV)</a>
        <a class="add-btn" href="export.php?type=categories&<?= e($exportQuery) ?>">Експорт по категоріях (CSV)</a>
    </div>

    <h3>1. Виручка за категоріями послуг (GROUP BY)</h3>
    <table>
        <thead>
            <tr>
                <th>Категорія</th>
                <th>Замовлень</th>
                <th>Кількість позицій</th>
                <th>Сума, грн</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($categoryReport)): ?>
                <tr><td colspan="4">Даних за обраними фільтрами немає.</td></tr>
            <?php endif; ?>
            <?php foreach ($categoryReport as $row): ?>
                <tr>
                    <td><?= e($row['category_name']) ?></td>
                    <td><?= (int) $row['orders_cnt'] ?></td>
                    <td><?= (int) $row['items_qty'] ?></td>
                    <td><?= number_format((float) $row['revenue'], 2, '.', ' ') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h3>2. Замовлення за фільтром (JOIN)</h3>
    <table>
        <thead>
            <tr>
                <th>№</th>
                <th>Дата</th>
                <th>Клієнт</th>
                <th>Працівник</th>
                <th>Сума, грн</th>
                <th>Статус</th>
                <th>Друк</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($ordersReport)): ?>
                <tr><td colspan="7">Замовлень не знайдено.</td></tr>
            <?php endif; ?>
            <?php foreach ($ordersReport as $row): ?>
                <tr>
                    <td><?= (int) $row['order_id'] ?></td>
                    <td><?= e($row['order_date']) ?></td>
                    <td><?= e($row['client_name']) ?></td>
                    <td><?= e($row['employee_name']) ?></td>
                    <td><?= number_format((float) $row['total_amount'], 2, '.', ' ') ?></td>
                    <td><?= e($row['status']) ?></td>
                    <td>
                        <a class="edit-btn" href="receipt.php?id=<?= (int) $row['order_id'] ?>">Квитанція</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h3>3. Замовлення вище середньої вартості (підзапит AVG)</h3>
    <table>
        <thead>
            <tr>
                <th>№</th>
                <th>Клієнт</th>
                <th>Дата</th>
                <th>Сума, грн</th>
                <th>Статус</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($aboveAvg)): ?>
                <tr><td colspan="5">Записів не знайдено.</td></tr>
            <?php endif; ?>
            <?php foreach ($aboveAvg as $row): ?>
                <tr>
                    <td><?= (int) $row['order_id'] ?></td>
                    <td><?= e($row['client_name']) ?></td>
                    <td><?= e($row['order_date']) ?></td>
                    <td><?= number_format((float) $row['total_amount'], 2, '.', ' ') ?></td>
                    <td><?= e($row['status']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</main>
</body>
</html>
