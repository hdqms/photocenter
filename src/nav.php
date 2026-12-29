<?php $navUser = function_exists('current_user') ? current_user() : null; ?>
<header>
    <h1>Фотоцентр</h1>
    <p>Система управління базою даних</p>
</header>

<nav>
    <a href="index.php">Клієнти</a>
    <a href="list.php?entity=services">Послуги</a>
    <a href="list.php?entity=orders">Замовлення</a>
    <a href="list.php?entity=bookings">Бронювання</a>
    <a href="list.php?entity=employees">Працівники</a>
    <a href="list.php?entity=halls">Фотозали</a>
    <a href="roles.php">Посади</a>
    <a href="list.php?entity=categories">Категорії послуг</a>
    <a href="list.php?entity=formats">Формати друку</a>
    <a href="list.php?entity=order_items">Позиції замовлень</a>
    <a href="list.php?entity=payments">Оплати</a>
    <a href="list.php?entity=print_files">Файли друку</a>
    <a href="reports.php">Звіти</a>
    <a href="audit.php">Журнал змін</a>

    <div class="nav-user">
        <?php if ($navUser): ?>
            <span><?= e($navUser['full_name']) ?> (<?= e($navUser['role_name']) ?>)</span>
            <form method="post" action="logout.php" class="delete-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <button type="submit" class="delete-btn nav-logout-btn">Вийти</button>
            </form>
        <?php else: ?>
            <a href="login.php">Вхід</a>
            <a href="register.php">Реєстрація</a>
        <?php endif; ?>
    </div>
</nav>
