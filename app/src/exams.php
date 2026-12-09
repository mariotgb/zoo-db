<?php
require_once 'functions.php';
check_login();

$pdo = get_db();

$search    = trim($_GET['search'] ?? '');
$vet_id    = $_GET['vet_id'] ?? '';
$health    = $_GET['health'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to   = $_GET['date_to'] ?? '';

$sql = 'SELECT x.*, a.name AS animal_name, s.name AS species_name, emp.full_name AS vet_name
        FROM vet_exams x
        JOIN animals a   ON a.id = x.animal_id
        JOIN species s   ON s.id = a.species_id
        JOIN employees emp ON emp.id = x.vet_id
        WHERE 1 = 1';
$params = [];

if ($search != '') {
    $sql .= ' AND (a.name LIKE ? OR s.name LIKE ? OR x.measures LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($vet_id != '') {
    $sql .= ' AND x.vet_id = ?';
    $params[] = $vet_id;
}
if ($health != '') {
    $sql .= ' AND x.health = ?';
    $params[] = $health;
}
if (is_valid_date($date_from)) {
    $sql .= ' AND x.exam_date >= ?';
    $params[] = $date_from;
}
if (is_valid_date($date_to)) {
    $sql .= ' AND x.exam_date <= ?';
    $params[] = $date_to;
}

$sql .= order_by([
    'date'    => 'x.exam_date',
    'animal'  => 'a.name',
    'species' => 's.name',
    'vet'     => 'emp.full_name',
    'health'  => 'x.health',
    'next'    => 'x.next_exam_date',
], 'x.exam_date DESC');

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$exams = $stmt->fetchAll();

$vets = $pdo->query("SELECT id, full_name FROM employees WHERE position = 'ветеринар' ORDER BY full_name")->fetchAll();

$title = 'Ветеринарные осмотры';
include 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Ветеринарные осмотры</h2>
    <div>
        <a href="reports.php?report=schedule" class="btn btn-outline-primary">График осмотров</a>
        <?php if (is_role(['администратор', 'ветеринар'])): ?>
            <a href="exam_form.php" class="btn btn-info">+ Новый осмотр</a>
        <?php endif; ?>
    </div>
</div>

<form class="row g-2 mb-3 filters" method="get">
    <div class="col-md-3">
        <input type="text" name="search" class="form-control" placeholder="Кличка, вид, назначения" value="<?= h($search) ?>">
    </div>
    <div class="col-md-2">
        <select name="vet_id" class="form-select">
            <option value="">Все ветеринары</option>
            <?php foreach ($vets as $v): ?>
                <option value="<?= $v['id'] ?>" <?= $vet_id == $v['id'] ? 'selected' : '' ?>><?= h($v['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select name="health" class="form-select">
            <option value="">Любое состояние</option>
            <?php foreach (['здоров', 'требует наблюдения', 'болен'] as $hh): ?>
                <option value="<?= $hh ?>" <?= $health == $hh ? 'selected' : '' ?>><?= $hh ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-1">
        <input type="date" name="date_from" class="form-control" title="С" value="<?= h($date_from) ?>">
    </div>
    <div class="col-md-1">
        <input type="date" name="date_to" class="form-control" title="По" value="<?= h($date_to) ?>">
    </div>
    <div class="col-md-3">
        <button class="btn btn-primary">Найти</button>
        <a href="exams.php" class="btn btn-outline-secondary">Сброс</a>
    </div>
</form>

<table class="table table-striped table-hover bg-white">
    <tr>
        <th><?= sort_link('date', 'Дата') ?></th>
        <th><?= sort_link('animal', 'Животное') ?></th>
        <th><?= sort_link('species', 'Вид') ?></th>
        <th><?= sort_link('vet', 'Ветеринар') ?></th>
        <th><?= sort_link('health', 'Состояние') ?></th>
        <th>Назначения</th>
        <th><?= sort_link('next', 'След. осмотр') ?></th>
        <th></th>
    </tr>
    <?php foreach ($exams as $x): ?>
        <?php
        $color = '';
        if ($x['health'] == 'болен') {
            $color = 'table-danger';
        } elseif ($x['health'] == 'требует наблюдения') {
            $color = 'table-warning';
        }
        ?>
        <tr class="<?= $color ?>">
            <td><?= show_date($x['exam_date']) ?></td>
            <td><a href="animal_view.php?id=<?= $x['animal_id'] ?>"><?= h($x['animal_name']) ?></a></td>
            <td><?= h($x['species_name']) ?></td>
            <td><?= h($x['vet_name']) ?></td>
            <td><?= health_badge($x['health']) ?></td>
            <td><small><?= h($x['measures']) ?></small></td>
            <td><?= show_date($x['next_exam_date']) ?></td>
            <td>
                <?php if (is_role(['администратор']) || $x['vet_id'] == $_SESSION['user_id']): ?>
                    <a href="exam_form.php?id=<?= $x['id'] ?>" class="btn btn-sm btn-outline-secondary">Изменить</a>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
<p class="text-muted">Найдено: <?= count($exams) ?></p>

<?php include 'footer.php'; ?>
