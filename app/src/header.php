<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title ?? 'Зоопарк') ?> — Зоопарк</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>

<?php if (isset($_SESSION['user_id'])): ?>
<body>
<div class="layout">

    <!-- Боковое меню -->
    <aside class="sidebar no-print">
        <a class="brand" href="index.php">
            <span class="brand-logo">🦁</span>
            <span>
                <b>Зоопарк</b><br>
                <small>учёт животных</small>
            </span>
        </a>

        <nav class="menu">
            <div class="menu-title">Учёт</div>
            <?= menu_link('index.php', 'bi-grid-1x2', 'Главная') ?>
            <?= menu_link('animals.php', 'bi-feather', 'Животные') ?>
            <?= menu_link('movements.php', 'bi-arrow-left-right', 'Перемещения') ?>
            <?= menu_link('exams.php', 'bi-heart-pulse', 'Осмотры') ?>

            <div class="menu-title">Справочники</div>
            <?= menu_link('species.php', 'bi-tags', 'Виды') ?>
            <?= menu_link('enclosures.php', 'bi-house-door', 'Вольеры') ?>
            <?php if (is_role(['администратор', 'директор'])): ?>
                <?= menu_link('employees.php', 'bi-people', 'Сотрудники') ?>
            <?php endif; ?>

            <div class="menu-title">Администрация</div>
            <?= menu_link('reports.php', 'bi-bar-chart-line', 'Отчёты') ?>
            <?php if (is_role(['администратор', 'директор'])): ?>
                <?= menu_link('log.php', 'bi-journal-text', 'Журнал') ?>
            <?php endif; ?>
            <?= menu_link('zoo.php', 'bi-globe2', 'Сайт для посетителей') ?>
        </nav>

        <div class="user-box">
            <div class="avatar"><?= h(initials($_SESSION['full_name'])) ?></div>
            <div class="user-info">
                <div class="user-name"><?= h($_SESSION['full_name']) ?></div>
                <?= role_badge($_SESSION['role']) ?>
            </div>
            <a class="logout" href="logout.php" title="Выйти"><i class="bi bi-box-arrow-right"></i></a>
        </div>
    </aside>

    <!-- Основная часть страницы -->
    <main class="content">
<?php show_message(); ?>
<?php else: ?>
<body class="guest">
    <main>
<?php endif; ?>
