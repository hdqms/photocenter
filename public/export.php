<?php

require_once __DIR__ . '/../src/auth.php';
require_login();

$type = $_GET['type'] ?? 'orders';
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo = trim($_GET['date_to'] ?? '');
$categoryId = (int) ($_GET['category_id'] ?? 0);
$minAmount = trim($_GET['min_amount'] ?? '');

$filename = $type === 'categories'
    ? 'photocenter_categories_' . date('Y-m-d') . '.csv'
    : 'photocenter_orders_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");

if ($type === 'categories') {
    $where = [];
    $params = [];

    if ($dateFrom !== '') {
        $where[] = 'DATE(o.order_date) >= :date_from';
        $params['date_from'] = $dateFrom;
    }
    if ($dateTo !== '') {
        $where[] = 'DATE(o.order_date) <= :date_to';
        $params['date_to'] = $dateTo;
    }
    if ($categoryId > 0) {
        $where[] = 'sc.category_id = :category_id';
        $params['category_id'] = $categoryId;
    }

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $stmt = $pdo->prepare(
        "SELECT
            sc.category_name,
            COUNT(DISTINCT oi.order_id) AS orders_cnt,
            COALESCE(SUM(oi.quantity), 0) AS items_qty,
            COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS revenue
         FROM ServiceCategory sc
         LEFT JOIN Service s ON s.category_id = sc.category_id
         LEFT JOIN OrderItem oi ON oi.service_id = s.service_id
         LEFT JOIN `Order` o ON o.order_id = oi.order_id
         $whereSql
         GROUP BY sc.category_id, sc.category_name
         ORDER BY revenue DESC"
    );
    $stmt->execute($params);

    fputcsv($out, ['Категорія', 'Замовлень', 'Кількість позицій', 'Сума (грн)'], ';');
    foreach ($stmt->fetchAll() as $row) {
        fputcsv($out, [
            $row['category_name'],
            $row['orders_cnt'],
            $row['items_qty'],
            $row['revenue'],
        ], ';');
    }
} else {
    $where = [];
    $params = [];

    if ($dateFrom !== '') {
        $where[] = 'DATE(o.order_date) >= :date_from';
        $params['date_from'] = $dateFrom;
    }
    if ($dateTo !== '') {
        $where[] = 'DATE(o.order_date) <= :date_to';
        $params['date_to'] = $dateTo;
    }
    if ($minAmount !== '' && is_numeric($minAmount)) {
        $where[] = 'o.total_amount >= :min_amount';
        $params['min_amount'] = (float) $minAmount;
    }

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $stmt = $pdo->prepare(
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
    $stmt->execute($params);

    fputcsv($out, ['ID замовлення', 'Дата', 'Клієнт', 'Працівник', 'Сума (грн)', 'Статус'], ';');
    foreach ($stmt->fetchAll() as $row) {
        fputcsv($out, [
            $row['order_id'],
            $row['order_date'],
            $row['client_name'],
            $row['employee_name'],
            $row['total_amount'],
            $row['status'],
        ], ';');
    }
}

fclose($out);
exit;
