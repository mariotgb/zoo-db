<?php
require_once 'functions.php';
check_login();

$pdo = get_db();

$search = trim($_GET['search'] ?? '');
$type   = $_GET['type'] ?? '';

// Подзапросы считают животных и собирают ФИО смотрителей для каждого вольера
$sql = "SELECT e.*,
               (SELECT COUNT(*) FROM movements m
                 WHERE m.enclosure_id = e.id AND m.date_out IS NULL) AS animals_count,
               (SELECT GROUP_CONCAT(emp.full_name SEPARATOR ', ') FROM employees emp
                 WHERE emp.enclosure_id = e.id AND emp.is_active = 1) AS keepers
        FROM enclosures e
        WHERE 1 = 1";
$params = [];

if ($search != '') {
    $sql .= ' AND e.number LIKE ?';
    $params[] = "%$search%";
}
if ($type != '') {
    $sql .= ' AND e.type = ?';
    $params[] = $type;
}

$sql .= order_by([
    'number' => 'e.number',
    'type'   => 'e.type',
    'area'   => 'e.area',
    'count'  => 'animals_count',
], 'e.number');

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$enclosures = $stmt->fetchAll();

// id вольера, за которым закреплён смотритель (чтобы показать ему кнопку)
$my_enclosure_id = 0;
if ($_SESSION['role'] == 'смотритель') {
    $stmt = $pdo->prepare('SELECT enclosure_id FROM employees WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $my_enclosure_id = $stmt->fetchColumn();
}

$title = 'Вольеры';
include 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Вольеры</h2>
    <?php if (is_role(['администратор'])): ?>
        <a href="enclosure_form.php" class="btn btn-success">+ Добавить вольер</a>
    <?php endif; ?>
</div>

<form class="row g-2 mb-3 filters" method="get">
    <div class="col-md-3">
        <input type="text" name="search" class="form-control" placeholder="Номер вольера" value="<?= h($search) ?>">
    </div>
    <div class="col-md-3">
        <select name="type" class="form-select">
            <option value="">Любой тип</option>
            <?php foreach (['открытый', 'закрытый', 'аквариум'] as $t): ?>
                <option value="<?= $t ?>" <?= $type == $t ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <button class="btn btn-primary">Найти</button>
        <a href="enclosures.php" class="btn btn-outline-secondary">Сброс</a>
    </div>
</form>

<table class="table table-striped table-hover bg-white">
    <tr>
        <th><?= sort_link('number', 'Номер') ?></th>
        <th><?= sort_link('type', 'Тип') ?></th>
        <th><?= sort_link('area', 'Площадь, м²') ?></th>
        <th>График кормления</th>
        <th>Смотрители</th>
        <th><?= sort_link('count', 'Животных') ?></th>
        <th></th>
    </tr>
    <?php foreach ($enclosures as $e): ?>
        <tr>
            <td><b><?= h($e['number']) ?></b></td>
            <td><?= type_badge($e['type']) ?></td>
            <td><?= $e['area'] ?></td>
            <td><?= h($e['feeding_schedule']) ?></td>
            <td><small><?= h($e['keepers'] ?? '—') ?></small></td>
            <td><a href="animals.php?enclosure_id=<?= $e['id'] ?>"><?= $e['animals_count'] ?></a></td>
            <td>
                <?php if (is_role(['администратор']) || $e['id'] == $my_enclosure_id): ?>
                    <a href="enclosure_form.php?id=<?= $e['id'] ?>" class="btn btn-sm btn-outline-secondary">Изменить</a>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
<p class="text-muted">Найдено: <?= count($enclosures) ?></p>

<?php include 'footer.php'; ?>
