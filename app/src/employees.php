<?php
require_once 'functions.php';
check_role(['администратор', 'директор']);

$pdo = get_db();

$search   = trim($_GET['search'] ?? '');
$position = $_GET['position'] ?? '';

// Столбцы перечислены явно: директору хеши паролей недоступны даже на уровне MySQL
$sql = 'SELECT emp.id, emp.full_name, emp.position, emp.login, emp.is_active, e.number AS enclosure_number
        FROM employees emp
        LEFT JOIN enclosures e ON e.id = emp.enclosure_id
        WHERE 1 = 1';
$params = [];

if ($search != '') {
    $sql .= ' AND (emp.full_name LIKE ? OR emp.login LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($position != '') {
    $sql .= ' AND emp.position = ?';
    $params[] = $position;
}

$sql .= order_by([
    'name'      => 'emp.full_name',
    'position'  => 'emp.position',
    'enclosure' => 'e.number',
    'login'     => 'emp.login',
    'active'    => 'emp.is_active',
], 'emp.full_name');

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$employees = $stmt->fetchAll();

$title = 'Сотрудники';
include 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Сотрудники</h2>
    <?php if (is_role(['администратор'])): ?>
        <a href="employee_form.php" class="btn btn-success">+ Добавить сотрудника</a>
    <?php endif; ?>
</div>

<form class="row g-2 mb-3 filters" method="get">
    <div class="col-md-4">
        <input type="text" name="search" class="form-control" placeholder="ФИО или логин" value="<?= h($search) ?>">
    </div>
    <div class="col-md-3">
        <select name="position" class="form-select">
            <option value="">Все должности</option>
            <?php foreach (['администратор', 'директор', 'смотритель', 'ветеринар'] as $p): ?>
                <option value="<?= $p ?>" <?= $position == $p ? 'selected' : '' ?>><?= $p ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <button class="btn btn-primary">Найти</button>
        <a href="employees.php" class="btn btn-outline-secondary">Сброс</a>
    </div>
</form>

<table class="table table-striped table-hover bg-white">
    <tr>
        <th><?= sort_link('name', 'ФИО') ?></th>
        <th><?= sort_link('position', 'Должность (роль)') ?></th>
        <th><?= sort_link('enclosure', 'Вольер') ?></th>
        <th><?= sort_link('login', 'Логин') ?></th>
        <th><?= sort_link('active', 'Статус') ?></th>
        <?php if (is_role(['администратор'])): ?><th></th><?php endif; ?>
    </tr>
    <?php foreach ($employees as $emp): ?>
        <tr class="<?= $emp['is_active'] ? '' : 'text-muted' ?>">
            <td><?= h($emp['full_name']) ?></td>
            <td><?= role_badge($emp['position']) ?></td>
            <td><?= h($emp['enclosure_number'] ?? '—') ?></td>
            <td><?= h($emp['login']) ?></td>
            <td><?= $emp['is_active'] ? '<span class="badge bg-success">активен</span>' : '<span class="badge bg-secondary">заблокирован</span>' ?></td>
            <?php if (is_role(['администратор'])): ?>
                <td><a href="employee_form.php?id=<?= $emp['id'] ?>" class="btn btn-sm btn-outline-secondary">Изменить</a></td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
</table>
<p class="text-muted">Найдено: <?= count($employees) ?></p>

<?php include 'footer.php'; ?>
