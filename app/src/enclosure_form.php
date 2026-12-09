<?php
// Добавление и редактирование вольера.
// Администратор меняет всё, смотритель — только график кормления своего вольера.
require_once 'functions.php';
check_role(['администратор', 'смотритель']);

$pdo = get_db();
$id = (int)($_GET['id'] ?? 0);
$errors = [];
$is_admin = is_role(['администратор']);

$item = [
    'number' => '',
    'area' => '',
    'type' => '',
    'feeding_schedule' => '',
];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM enclosures WHERE id = ?');
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    if (!$item) {
        set_message('Вольер не найден', 'danger');
        header('Location: enclosures.php');
        exit;
    }
}

// Смотритель может открыть только свой вольер и не может создавать новые
if (!$is_admin) {
    $stmt = $pdo->prepare('SELECT enclosure_id FROM employees WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    if ($id == 0 || $stmt->fetchColumn() != $id) {
        set_message('Можно менять только график своего вольера', 'danger');
        header('Location: enclosures.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $item['feeding_schedule'] = trim($_POST['feeding_schedule'] ?? '');
    if ($is_admin) {
        $item['number'] = trim($_POST['number'] ?? '');
        $item['area']   = str_replace(',', '.', trim($_POST['area'] ?? ''));
        $item['type']   = $_POST['type'] ?? '';
    }

    if (mb_strlen($item['feeding_schedule']) > 255) {
        $errors[] = 'График кормления слишком длинный (до 255 символов)';
    }
    if ($is_admin) {
        if ($item['number'] == '' || mb_strlen($item['number']) > 10) {
            $errors[] = 'Номер обязателен (до 10 символов)';
        }
        if (!is_numeric($item['area']) || $item['area'] <= 0 || $item['area'] > 999999) {
            $errors[] = 'Площадь должна быть положительным числом';
        }
        if (!in_array($item['type'], ['открытый', 'закрытый', 'аквариум'])) {
            $errors[] = 'Выберите тип вольера';
        }
    }

    if (count($errors) == 0) {
        try {
            if (!$is_admin) {
                $stmt = $pdo->prepare('UPDATE enclosures SET feeding_schedule = ? WHERE id = ?');
                $stmt->execute([$item['feeding_schedule'], $id]);
                write_log($pdo, 'изменение', 'enclosures', $id, 'График кормления: ' . $item['feeding_schedule']);
                set_message('График кормления сохранён');
            } elseif ($id > 0) {
                $stmt = $pdo->prepare('UPDATE enclosures SET number = ?, area = ?, type = ?, feeding_schedule = ? WHERE id = ?');
                $stmt->execute([$item['number'], $item['area'], $item['type'], $item['feeding_schedule'], $id]);
                write_log($pdo, 'изменение', 'enclosures', $id, 'Вольер: ' . $item['number']);
                set_message('Вольер сохранён');
            } else {
                $stmt = $pdo->prepare('INSERT INTO enclosures (number, area, type, feeding_schedule) VALUES (?, ?, ?, ?)');
                $stmt->execute([$item['number'], $item['area'], $item['type'], $item['feeding_schedule']]);
                write_log($pdo, 'добавление', 'enclosures', $pdo->lastInsertId(), 'Вольер: ' . $item['number']);
                set_message('Вольер добавлен');
            }
            header('Location: enclosures.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = db_error_text($e);
        }
    }
}

$title = $id > 0 ? 'Вольер ' . $item['number'] : 'Новый вольер';
include 'header.php';
?>

<h2><?= h($title) ?></h2>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?= h($err) ?></div>
<?php endforeach; ?>

<form method="post" class="card card-body" style="max-width: 600px">
    <?php if ($is_admin): ?>
        <div class="row">
            <div class="col mb-3">
                <label class="form-label">Номер *</label>
                <input type="text" name="number" class="form-control" maxlength="10" required value="<?= h($item['number']) ?>">
            </div>
            <div class="col mb-3">
                <label class="form-label">Площадь, м² *</label>
                <input type="number" name="area" class="form-control" min="0.01" step="0.01" required value="<?= h($item['area']) ?>">
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">Тип *</label>
            <select name="type" class="form-select" required>
                <option value="">— выберите —</option>
                <?php foreach (['открытый', 'закрытый', 'аквариум'] as $t): ?>
                    <option value="<?= $t ?>" <?= $item['type'] == $t ? 'selected' : '' ?>><?= $t ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php else: ?>
        <p>Тип: <?= h($item['type']) ?>, площадь: <?= $item['area'] ?> м²</p>
    <?php endif; ?>

    <div class="mb-3">
        <label class="form-label">График кормления</label>
        <input type="text" name="feeding_schedule" class="form-control" maxlength="255"
               placeholder="например: 08:00, 13:00, 18:00" value="<?= h($item['feeding_schedule']) ?>">
    </div>
    <div>
        <button class="btn btn-success">Сохранить</button>
        <a href="enclosures.php" class="btn btn-outline-secondary">Отмена</a>
    </div>
</form>

<?php if ($is_admin && $id > 0): ?>
    <form method="post" action="enclosure_delete.php" class="mt-3" onsubmit="return confirm('Удалить вольер?')">
        <input type="hidden" name="id" value="<?= $id ?>">
        <button class="btn btn-outline-danger">Удалить вольер</button>
    </form>
<?php endif; ?>

<?php include 'footer.php'; ?>
