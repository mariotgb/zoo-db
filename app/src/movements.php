<?php
// История перемещений животных между вольерами
require_once 'functions.php';
check_login();

$pdo = get_db();

$search    = trim($_GET['search'] ?? '');
$reason    = $_GET['reason'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to   = $_GET['date_to'] ?? '';

$sql = 'SELECT * FROM v_movement_history WHERE 1 = 1';
$params = [];

if ($search != '') {
    $sql .= ' AND (animal_name LIKE ? OR species_name LIKE ? OR enclosure_number LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($reason != '') {
    $sql .= ' AND reason = ?';
    $params[] = $reason;
}
if (is_valid_date($date_from)) {
    $sql .= ' AND date_in >= ?';
    $params[] = $date_from;
}
if (is_valid_date($date_to)) {
    $sql .= ' AND date_in <= ?';
    $params[] = $date_to;
}

$sql .= order_by([
    'animal'    => 'animal_name',
    'species'   => 'species_name',
    'enclosure' => 'enclosure_number',
    'date_in'   => 'date_in',
    'date_out'  => 'date_out',
    'reason'    => 'reason',
], 'date_in DESC, id DESC');

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$movements = $stmt->fetchAll();

$reasons = ['поступление', 'карантин', 'ремонт вольера', 'разведение', 'возврат', 'другое'];

$title = 'Перемещения';
include 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>История перемещений</h2>
    <?php if (is_role(['администратор', 'ветеринар'])): ?>
        <a href="move_form.php" class="btn btn-warning">Переместить животное</a>
    <?php endif; ?>
</div>

<form class="row g-2 mb-3 filters" method="get">
    <div class="col-md-3">
        <input type="text" name="search" class="form-control" placeholder="Кличка, вид или вольер" value="<?= h($search) ?>">
    </div>
    <div class="col-md-2">
        <select name="reason" class="form-select">
            <option value="">Любая причина</option>
            <?php foreach ($reasons as $r): ?>
                <option value="<?= $r ?>" <?= $reason == $r ? 'selected' : '' ?>><?= $r ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <input type="date" name="date_from" class="form-control" title="Заселён с" value="<?= h($date_from) ?>">
    </div>
    <div class="col-md-2">
        <input type="date" name="date_to" class="form-control" title="Заселён по" value="<?= h($date_to) ?>">
    </div>
    <div class="col-md-3">
        <button class="btn btn-primary">Найти</button>
        <a href="movements.php" class="btn btn-outline-secondary">Сброс</a>
    </div>
</form>

<table class="table table-striped table-hover bg-white">
    <tr>
        <th><?= sort_link('animal', 'Животное') ?></th>
        <th><?= sort_link('species', 'Вид') ?></th>
        <th><?= sort_link('enclosure', 'Вольер') ?></th>
        <th><?= sort_link('date_in', 'Заселён') ?></th>
        <th><?= sort_link('date_out', 'Выселен') ?></th>
        <th><?= sort_link('reason', 'Причина') ?></th>
    </tr>
    <?php foreach ($movements as $m): ?>
        <tr>
            <td><a href="animal_view.php?id=<?= $m['animal_id'] ?>"><?= h($m['animal_name']) ?></a></td>
            <td><?= h($m['species_name']) ?></td>
            <td><?= h($m['enclosure_number']) ?></td>
            <td><?= show_date($m['date_in']) ?></td>
            <td><?= $m['date_out'] ? show_date($m['date_out']) : '<span class="badge bg-success">сейчас здесь</span>' ?></td>
            <td><?= reason_badge($m['reason']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>
<p class="text-muted">Найдено: <?= count($movements) ?></p>

<?php include 'footer.php'; ?>
