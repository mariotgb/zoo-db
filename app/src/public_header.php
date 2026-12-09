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
<body class="public">

<!-- Шапка сайта для посетителей -->
<header class="public-top">
    <div class="container d-flex align-items-center justify-content-between">
        <a class="brand public-brand" href="zoo.php">
            <span class="brand-logo">🦁</span>
            <span><b>Зоопарк</b><br><small>наши животные</small></span>
        </a>

        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="index.php" class="btn btn-success btn-sm"><i class="bi bi-grid-1x2 me-1"></i> Рабочий кабинет</a>
        <?php else: ?>
            <a href="login.php" class="btn btn-outline-success btn-sm"><i class="bi bi-person-lock me-1"></i> Вход для сотрудников</a>
        <?php endif; ?>
    </div>
</header>

<main class="container py-4">
