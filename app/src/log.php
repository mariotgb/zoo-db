<?php
// Журнал действий пользователей
require_once 'functions.php';
check_role(['администратор', 'директор']);

$pdo = get_db();

$login     = trim($_GET['login'] ?? '');
$action    = $_GET['action'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to   = $_GET['date_to'] ?? '';

$sql = 'SELECT * FROM audit_log WHERE 1 = 1';
$params = [];

if ($login != '') {
    $sql .= ' AND login LIKE ?';
    $params[] = "%$login%";
}
if ($action != '') {
    $sql .= ' AND action = ?';
    $params[] = $action;
}
if (is_valid_date($date_from)) {
    $sql .= ' AND created_at >= ?';
    $params[] = $date_from . ' 00:00:00';
}
if (is_valid_date($date_to)) {
    $sql .= ' AND created_at <= ?';
    $params[] = $date_to . ' 23:59:59';
}

$sql .= order_by([
    'time'   => 'created_at',
    'login'  => 'login',
    'action' => 'action',
    'table'  => 'table_name',
], 'created_at DESC, id DESC');
$sql .= ' LIMIT 500';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$actions = ['вход', 'ошибка входа', 'выход', 'добавление', 'изменение', 'удаление', 'перемещение'];

$title = 'Журнал действий';
include 'header.php';
?>

<h2 class="mb-3">Журнал действий пользователей</h2>

<form class="row g-2 mb-3 filters" method="get">
    <div class="col-md-2">
        <input type="text" name="login" class="form-control" placeholder="Логин" value="<?= h($login) ?>">
    </div>
    <div class="col-md-2">
        <select name="action" class="form-select">
            <option value="">Любое действие</option>
            <?php foreach ($actions as $a): ?>
                <option value="<?= $a ?>" <?= $action == $a ? 'selected' : '' ?>><?= $a ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2"><input type="date" name="date_from" class="form-control" value="<?= h($date_from) ?>"></div>
    <div class="col-md-2"><input type="date" name="date_to" class="form-control" value="<?= h($date_to) ?>"></div>
    <div class="col-md-3">
        <button class="btn btn-primary">Найти</button>
        <a href="log.php" class="btn btn-outline-secondary">Сброс</a>
    </div>
</form>

<table class="table table-sm table-striped bg-white">
    <tr>
        <th><?= sort_link('time', 'Время') ?></th>
        <th><?= sort_link('login', 'Логин') ?></th>
        <th><?= sort_link('action', 'Действие') ?></th>
        <th><?= sort_link('table', 'Таблица') ?></th>
        <th>Запись</th>
        <th>Подробности</th>
        <th>IP</th>
    </tr>
    <?php foreach ($rows as $r): ?>
        <tr class="<?= $r['action'] == 'ошибка входа' ? 'table-danger' : '' ?>">
            <td><?= date('d.m.Y H:i:s', strtotime($r['created_at'])) ?></td>
            <td><?= h($r['login']) ?></td>
            <td><?= h($r['action']) ?></td>
            <td><?= h($r['table_name'] ?? '') ?></td>
            <td><?= $r['record_id'] ?></td>
            <td><small><?= h($r['details']) ?></small></td>
            <td><small><?= h($r['ip']) ?></small></td>
        </tr>
    <?php endforeach; ?>
</table>
<p class="text-muted">Показано: <?= count($rows) ?> (не больше 500 последних)</p>

<?php include 'footer.php'; ?>
