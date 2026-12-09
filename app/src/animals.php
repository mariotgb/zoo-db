<?php
require_once 'functions.php';
check_login();

$pdo = get_db();

// Значения фильтров из адресной строки
$search       = trim($_GET['search'] ?? '');
$species_id   = $_GET['species_id'] ?? '';
$enclosure_id = $_GET['enclosure_id'] ?? '';
$sex          = $_GET['sex'] ?? '';

// Собираем запрос по частям в зависимости от фильтров
$sql = "SELECT a.id, a.name, a.sex, a.birth_date, a.arrival_date,
               s.name AS species_name, s.animal_class, e.id AS enclosure_id, e.number AS enclosure_number
        FROM animals a
        JOIN species s ON s.id = a.species_id
        LEFT JOIN movements m ON m.animal_id = a.id AND m.date_out IS NULL
        LEFT JOIN enclosures e ON e.id = m.enclosure_id
        WHERE 1 = 1";
$params = [];

if ($search != '') {
    $sql .= ' AND (a.name LIKE ? OR s.name LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($species_id != '') {
    $sql .= ' AND a.species_id = ?';
    $params[] = $species_id;
}
if ($enclosure_id != '') {
    $sql .= ' AND e.id = ?';
    $params[] = $enclosure_id;
}
if ($sex != '') {
    $sql .= ' AND a.sex = ?';
    $params[] = $sex;
}

// По каким столбцам разрешена сортировка
$sql .= order_by([
    'name'      => 'a.name',
    'species'   => 's.name',
    'sex'       => 'a.sex',
    'birth'     => 'a.birth_date',
    'arrival'   => 'a.arrival_date',
    'enclosure' => 'e.number',
], 'a.name');

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$animals = $stmt->fetchAll();

// Списки для выпадающих фильтров
$species_list   = $pdo->query('SELECT id, name FROM species ORDER BY name')->fetchAll();
$enclosure_list = $pdo->query('SELECT id, number FROM enclosures ORDER BY number')->fetchAll();

$title = 'Животные';
include 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Животные</h2>
    <?php if (is_role(['администратор'])): ?>
        <a href="animal_form.php" class="btn btn-success">+ Добавить животное</a>
    <?php endif; ?>
</div>

<form class="row g-2 mb-3 filters" method="get">
    <div class="col-md-3">
        <input type="text" name="search" class="form-control" placeholder="Поиск по кличке или виду" value="<?= h($search) ?>">
    </div>
    <div class="col-md-3">
        <select name="species_id" class="form-select">
            <option value="">Все виды</option>
            <?php foreach ($species_list as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $species_id == $s['id'] ? 'selected' : '' ?>><?= h($s['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select name="enclosure_id" class="form-select">
            <option value="">Все вольеры</option>
            <?php foreach ($enclosure_list as $e): ?>
                <option value="<?= $e['id'] ?>" <?= $enclosure_id == $e['id'] ? 'selected' : '' ?>><?= h($e['number']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select name="sex" class="form-select">
            <option value="">Любой пол</option>
            <option value="М" <?= $sex == 'М' ? 'selected' : '' ?>>Самец</option>
            <option value="Ж" <?= $sex == 'Ж' ? 'selected' : '' ?>>Самка</option>
        </select>
    </div>
    <div class="col-md-2">
        <button class="btn btn-primary">Найти</button>
        <a href="animals.php" class="btn btn-outline-secondary">Сброс</a>
    </div>
</form>

<table class="table table-striped table-hover bg-white">
    <tr>
        <th><?= sort_link('name', 'Кличка') ?></th>
        <th><?= sort_link('species', 'Вид') ?></th>
        <th><?= sort_link('sex', 'Пол') ?></th>
        <th><?= sort_link('birth', 'Дата рождения') ?></th>
        <th><?= sort_link('arrival', 'Дата поступления') ?></th>
        <th><?= sort_link('enclosure', 'Вольер') ?></th>
        <th></th>
    </tr>
    <?php foreach ($animals as $a): ?>
        <tr>
            <td><span class="emoji"><?= class_emoji($a['animal_class']) ?></span><a href="animal_view.php?id=<?= $a['id'] ?>"><?= h($a['name']) ?></a></td>
            <td><?= h($a['species_name']) ?></td>
            <td><?= $a['sex'] == 'М' ? 'самец' : 'самка' ?></td>
            <td><?= show_date($a['birth_date']) ?></td>
            <td><?= show_date($a['arrival_date']) ?></td>
            <td><?= h($a['enclosure_number'] ?? '—') ?></td>
            <td class="text-end">
                <a href="animal_view.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-outline-primary">Карточка</a>
                <?php if (is_role(['администратор'])): ?>
                    <a href="animal_form.php?id=<?= $a['id'] ?>" class="btn btn-sm btn-outline-secondary">Изменить</a>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
<p class="text-muted">Найдено: <?= count($animals) ?></p>

<?php include 'footer.php'; ?>
