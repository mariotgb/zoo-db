<?php
require_once 'functions.php';
check_login();

$pdo = get_db();

$search = trim($_GET['search'] ?? '');
$type   = $_GET['type'] ?? '';

$sql = 'SELECT s.*, COUNT(a.id) AS animals_count
        FROM species s
        LEFT JOIN animals a ON a.species_id = s.id
        WHERE 1 = 1';
$params = [];

if ($search != '') {
    $sql .= ' AND (s.name LIKE ? OR s.animal_class LIKE ? OR s.diet LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($type != '') {
    $sql .= ' AND s.enclosure_type = ?';
    $params[] = $type;
}

$sql .= ' GROUP BY s.id';
$sql .= order_by([
    'name'  => 's.name',
    'class' => 's.animal_class',
    'type'  => 's.enclosure_type',
    'count' => 'animals_count',
], 's.name');

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$species = $stmt->fetchAll();

$title = 'Виды животных';
include 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Виды животных</h2>
    <?php if (is_role(['администратор'])): ?>
        <a href="species_form.php" class="btn btn-success">+ Добавить вид</a>
    <?php endif; ?>
</div>

<form class="row g-2 mb-3 filters" method="get">
    <div class="col-md-4">
        <input type="text" name="search" class="form-control" placeholder="Поиск по названию, классу, рациону" value="<?= h($search) ?>">
    </div>
    <div class="col-md-3">
        <select name="type" class="form-select">
            <option value="">Любой тип вольера</option>
            <?php foreach (['открытый', 'закрытый', 'аквариум'] as $t): ?>
                <option value="<?= $t ?>" <?= $type == $t ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <button class="btn btn-primary">Найти</button>
        <a href="species.php" class="btn btn-outline-secondary">Сброс</a>
    </div>
</form>

<table class="table table-striped table-hover bg-white">
    <tr>
        <th><?= sort_link('name', 'Название') ?></th>
        <th><?= sort_link('class', 'Класс') ?></th>
        <th>Рацион</th>
        <th>Условия содержания</th>
        <th><?= sort_link('type', 'Тип вольера') ?></th>
        <th><?= sort_link('count', 'Животных') ?></th>
        <?php if (is_role(['администратор'])): ?><th></th><?php endif; ?>
    </tr>
    <?php foreach ($species as $s): ?>
        <tr>
            <td><b><?= h($s['name']) ?></b></td>
            <td><?= class_emoji($s['animal_class']) ?> <?= h($s['animal_class']) ?></td>
            <td><small><?= h($s['diet']) ?></small></td>
            <td><small><?= h($s['conditions']) ?></small></td>
            <td><?= type_badge($s['enclosure_type']) ?></td>
            <td><a href="animals.php?species_id=<?= $s['id'] ?>"><?= $s['animals_count'] ?></a></td>
            <?php if (is_role(['администратор'])): ?>
                <td><a href="species_form.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-secondary">Изменить</a></td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
</table>
<p class="text-muted">Найдено: <?= count($species) ?></p>

<?php include 'footer.php'; ?>
