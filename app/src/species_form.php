<?php
// Добавление и редактирование вида
require_once 'functions.php';
check_role(['администратор']);

$pdo = get_db();
$id = (int)($_GET['id'] ?? 0);
$errors = [];

$item = [
    'name' => '',
    'animal_class' => '',
    'diet' => '',
    'conditions' => '',
    'enclosure_type' => '',
];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM species WHERE id = ?');
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    if (!$item) {
        set_message('Вид не найден', 'danger');
        header('Location: species.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $item['name']           = trim($_POST['name'] ?? '');
    $item['animal_class']   = trim($_POST['animal_class'] ?? '');
    $item['diet']           = trim($_POST['diet'] ?? '');
    $item['conditions']     = trim($_POST['conditions'] ?? '');
    $item['enclosure_type'] = $_POST['enclosure_type'] ?? '';

    if ($item['name'] == '' || mb_strlen($item['name']) > 100) {
        $errors[] = 'Название обязательно (до 100 символов)';
    }
    if ($item['animal_class'] == '' || mb_strlen($item['animal_class']) > 50) {
        $errors[] = 'Класс обязателен (до 50 символов)';
    }
    if ($item['diet'] == '') {
        $errors[] = 'Опишите рацион';
    }
    if ($item['conditions'] == '') {
        $errors[] = 'Опишите условия содержания';
    }
    if (!in_array($item['enclosure_type'], ['открытый', 'закрытый', 'аквариум'])) {
        $errors[] = 'Выберите тип вольера';
    }

    if (count($errors) == 0) {
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE species SET name = ?, animal_class = ?, diet = ?, conditions = ?, enclosure_type = ?
                                       WHERE id = ?');
                $stmt->execute([$item['name'], $item['animal_class'], $item['diet'], $item['conditions'], $item['enclosure_type'], $id]);
                write_log($pdo, 'изменение', 'species', $id, 'Вид: ' . $item['name']);
                set_message('Вид сохранён');
            } else {
                $stmt = $pdo->prepare('INSERT INTO species (name, animal_class, diet, conditions, enclosure_type)
                                       VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$item['name'], $item['animal_class'], $item['diet'], $item['conditions'], $item['enclosure_type']]);
                write_log($pdo, 'добавление', 'species', $pdo->lastInsertId(), 'Вид: ' . $item['name']);
                set_message('Вид добавлен');
            }
            header('Location: species.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = db_error_text($e);
        }
    }
}

$title = $id > 0 ? 'Изменение вида' : 'Новый вид';
include 'header.php';
?>

<h2><?= $title ?></h2>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?= h($err) ?></div>
<?php endforeach; ?>

<form method="post" class="card card-body" style="max-width: 700px">
    <div class="row">
        <div class="col-md-7 mb-3">
            <label class="form-label">Название *</label>
            <input type="text" name="name" class="form-control" maxlength="100" required value="<?= h($item['name']) ?>">
        </div>
        <div class="col-md-5 mb-3">
            <label class="form-label">Класс *</label>
            <input type="text" name="animal_class" class="form-control" maxlength="50" required list="classes" value="<?= h($item['animal_class']) ?>">
            <datalist id="classes">
                <option value="Млекопитающие">
                <option value="Птицы">
                <option value="Рептилии">
                <option value="Земноводные">
                <option value="Рыбы">
                <option value="Насекомые">
            </datalist>
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label">Особенности рациона *</label>
        <textarea name="diet" class="form-control" rows="3" required><?= h($item['diet']) ?></textarea>
    </div>
    <div class="mb-3">
        <label class="form-label">Условия содержания *</label>
        <textarea name="conditions" class="form-control" rows="3" required><?= h($item['conditions']) ?></textarea>
    </div>
    <div class="mb-3">
        <label class="form-label">Тип вольера *</label>
        <select name="enclosure_type" class="form-select" required>
            <option value="">— выберите —</option>
            <?php foreach (['открытый', 'закрытый', 'аквариум'] as $t): ?>
                <option value="<?= $t ?>" <?= $item['enclosure_type'] == $t ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <button class="btn btn-success">Сохранить</button>
        <a href="species.php" class="btn btn-outline-secondary">Отмена</a>
    </div>
</form>

<?php if ($id > 0): ?>
    <form method="post" action="species_delete.php" class="mt-3" onsubmit="return confirm('Удалить вид?')">
        <input type="hidden" name="id" value="<?= $id ?>">
        <button class="btn btn-outline-danger">Удалить вид</button>
    </form>
<?php endif; ?>

<?php include 'footer.php'; ?>
