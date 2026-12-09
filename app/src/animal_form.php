<?php
// Добавление и редактирование животного (одна форма на оба случая)
require_once 'functions.php';
check_role(['администратор']);

$pdo = get_db();
$id = (int)($_GET['id'] ?? 0);   // 0 — добавляем новое
$errors = [];

// Значения полей по умолчанию
$animal = [
    'name' => '',
    'species_id' => '',
    'sex' => '',
    'birth_date' => '',
    'arrival_date' => date('Y-m-d'),
];
$enclosure_id = '';   // вольер выбираем только при добавлении

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM animals WHERE id = ?');
    $stmt->execute([$id]);
    $animal = $stmt->fetch();
    if (!$animal) {
        set_message('Животное не найдено', 'danger');
        header('Location: animals.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $animal['name']         = trim($_POST['name'] ?? '');
    $animal['species_id']   = $_POST['species_id'] ?? '';
    $animal['sex']          = $_POST['sex'] ?? '';
    $animal['birth_date']   = $_POST['birth_date'] ?? '';
    $animal['arrival_date'] = $_POST['arrival_date'] ?? '';
    $enclosure_id           = $_POST['enclosure_id'] ?? '';

    // Проверка введённых данных
    if ($animal['name'] == '' || mb_strlen($animal['name']) > 50) {
        $errors[] = 'Кличка обязательна (до 50 символов)';
    }
    if ($animal['species_id'] == '') {
        $errors[] = 'Выберите вид';
    }
    if ($animal['sex'] != 'М' && $animal['sex'] != 'Ж') {
        $errors[] = 'Выберите пол';
    }
    if (!is_valid_date($animal['arrival_date'])) {
        $errors[] = 'Неверная дата поступления';
    } elseif ($animal['arrival_date'] > date('Y-m-d')) {
        $errors[] = 'Дата поступления не может быть в будущем';
    }
    if ($animal['birth_date'] != '') {
        if (!is_valid_date($animal['birth_date'])) {
            $errors[] = 'Неверная дата рождения';
        } elseif ($animal['birth_date'] > $animal['arrival_date']) {
            $errors[] = 'Дата рождения не может быть позже даты поступления';
        }
    }
    if ($id == 0 && $enclosure_id == '') {
        $errors[] = 'Выберите вольер для размещения';
    }

    if (count($errors) == 0) {
        $birth = $animal['birth_date'] == '' ? null : $animal['birth_date'];

        if ($id > 0) {
            // Редактирование
            try {
                $stmt = $pdo->prepare('UPDATE animals SET name = ?, species_id = ?, sex = ?, birth_date = ?, arrival_date = ?
                                       WHERE id = ?');
                $stmt->execute([$animal['name'], $animal['species_id'], $animal['sex'], $birth, $animal['arrival_date'], $id]);
                write_log($pdo, 'изменение', 'animals', $id, 'Кличка: ' . $animal['name']);
                set_message('Данные животного сохранены');
                header('Location: animal_view.php?id=' . $id);
                exit;
            } catch (PDOException $e) {
                $errors[] = db_error_text($e);
            }
        } else {
            // Добавление: сначала животное, потом размещение процедурой move_animal
            $new_id = 0;
            try {
                $stmt = $pdo->prepare('INSERT INTO animals (name, species_id, sex, birth_date, arrival_date)
                                       VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$animal['name'], $animal['species_id'], $animal['sex'], $birth, $animal['arrival_date']]);
                $new_id = $pdo->lastInsertId();

                $stmt = $pdo->prepare("CALL move_animal(?, ?, ?, 'поступление')");
                $stmt->execute([$new_id, $enclosure_id, $animal['arrival_date']]);
                $stmt->closeCursor();

                write_log($pdo, 'добавление', 'animals', $new_id, 'Кличка: ' . $animal['name']);
                set_message('Животное добавлено');
                header('Location: animal_view.php?id=' . $new_id);
                exit;
            } catch (PDOException $e) {
                // если не удалось разместить (например, вольер не подходит) — убираем добавленное животное
                if ($new_id > 0) {
                    $pdo->prepare('DELETE FROM animals WHERE id = ?')->execute([$new_id]);
                }
                $errors[] = db_error_text($e);
            }
        }
    }
}

$species_list   = $pdo->query('SELECT id, name, enclosure_type FROM species ORDER BY name')->fetchAll();
$enclosure_list = $pdo->query('SELECT id, number, type FROM enclosures ORDER BY number')->fetchAll();

$title = $id > 0 ? 'Изменение животного' : 'Новое животное';
include 'header.php';
?>

<h2><?= $title ?></h2>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?= h($err) ?></div>
<?php endforeach; ?>

<form method="post" class="card card-body" style="max-width: 600px">
    <div class="mb-3">
        <label class="form-label">Кличка *</label>
        <input type="text" name="name" class="form-control" maxlength="50" required value="<?= h($animal['name']) ?>">
    </div>
    <div class="mb-3">
        <label class="form-label">Вид *</label>
        <select name="species_id" class="form-select" required>
            <option value="">— выберите —</option>
            <?php foreach ($species_list as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $animal['species_id'] == $s['id'] ? 'selected' : '' ?>>
                    <?= h($s['name']) ?> (вольер: <?= h($s['enclosure_type']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label">Пол *</label><br>
        <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="sex" value="М" id="sexM" required <?= $animal['sex'] == 'М' ? 'checked' : '' ?>>
            <label class="form-check-label" for="sexM">самец</label>
        </div>
        <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="sex" value="Ж" id="sexF" <?= $animal['sex'] == 'Ж' ? 'checked' : '' ?>>
            <label class="form-check-label" for="sexF">самка</label>
        </div>
    </div>
    <div class="row">
        <div class="col mb-3">
            <label class="form-label">Дата рождения (если известна)</label>
            <input type="date" name="birth_date" class="form-control" max="<?= date('Y-m-d') ?>" value="<?= h($animal['birth_date']) ?>">
        </div>
        <div class="col mb-3">
            <label class="form-label">Дата поступления *</label>
            <input type="date" name="arrival_date" class="form-control" max="<?= date('Y-m-d') ?>" required value="<?= h($animal['arrival_date']) ?>">
        </div>
    </div>

    <?php if ($id == 0): ?>
        <div class="mb-3">
            <label class="form-label">Разместить в вольер *</label>
            <select name="enclosure_id" class="form-select" required>
                <option value="">— выберите —</option>
                <?php foreach ($enclosure_list as $e): ?>
                    <option value="<?= $e['id'] ?>" <?= $enclosure_id == $e['id'] ? 'selected' : '' ?>>
                        <?= h($e['number']) ?> (<?= h($e['type']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="form-text">Тип вольера должен совпадать с типом, указанным для вида.</div>
        </div>
    <?php endif; ?>

    <div>
        <button class="btn btn-success">Сохранить</button>
        <a href="<?= $id > 0 ? 'animal_view.php?id=' . $id : 'animals.php' ?>" class="btn btn-outline-secondary">Отмена</a>
    </div>
</form>

<?php if ($id > 0): ?>
    <form method="post" action="animal_delete.php" class="mt-3"
          onsubmit="return confirm('Удалить животное вместе с историей перемещений и осмотров?')">
        <input type="hidden" name="id" value="<?= $id ?>">
        <button class="btn btn-outline-danger">Удалить животное</button>
    </form>
<?php endif; ?>

<?php include 'footer.php'; ?>
