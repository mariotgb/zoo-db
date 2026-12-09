<?php
// Перемещение животного в другой вольер (вызов процедуры move_animal)
require_once 'functions.php';
check_role(['администратор', 'ветеринар']);

$pdo = get_db();
$errors = [];

$animal_id    = $_GET['animal_id'] ?? '';
$enclosure_id = '';
$move_date    = date('Y-m-d');
$reason       = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $animal_id    = $_POST['animal_id'] ?? '';
    $enclosure_id = $_POST['enclosure_id'] ?? '';
    $move_date    = $_POST['move_date'] ?? '';
    $reason       = $_POST['reason'] ?? '';

    if ($animal_id == '') {
        $errors[] = 'Выберите животное';
    }
    if ($enclosure_id == '') {
        $errors[] = 'Выберите вольер';
    }
    if (!is_valid_date($move_date)) {
        $errors[] = 'Неверная дата';
    } elseif ($move_date > date('Y-m-d')) {
        $errors[] = 'Дата перемещения не может быть в будущем';
    }
    if (!in_array($reason, ['карантин', 'ремонт вольера', 'разведение', 'возврат', 'другое'])) {
        $errors[] = 'Выберите причину';
    }

    if (count($errors) == 0) {
        try {
            // Вся логика (закрыть старое размещение, открыть новое, проверить тип вольера)
            // выполняется в базе одной транзакцией
            $stmt = $pdo->prepare('CALL move_animal(?, ?, ?, ?)');
            $stmt->execute([$animal_id, $enclosure_id, $move_date, $reason]);
            $stmt->closeCursor();

            write_log($pdo, 'перемещение', 'movements', $animal_id,
                'Животное ' . $animal_id . ' → вольер ' . $enclosure_id . ', причина: ' . $reason);
            set_message('Животное перемещено');
            header('Location: animal_view.php?id=' . (int)$animal_id);
            exit;
        } catch (PDOException $e) {
            $errors[] = db_error_text($e);
        }
    }
}

// Животные с указанием, где они сейчас
$animals = $pdo->query('SELECT a.id, a.name, s.name AS species_name, s.enclosure_type, p.enclosure_number
                        FROM animals a
                        JOIN species s ON s.id = a.species_id
                        LEFT JOIN v_current_placement p ON p.animal_id = a.id
                        ORDER BY a.name')->fetchAll();
$enclosures = $pdo->query('SELECT id, number, type FROM enclosures ORDER BY number')->fetchAll();

$title = 'Перемещение животного';
include 'header.php';
?>

<h2>Перемещение животного</h2>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?= h($err) ?></div>
<?php endforeach; ?>

<form method="post" class="card card-body" style="max-width: 600px">
    <div class="mb-3">
        <label class="form-label">Животное *</label>
        <select name="animal_id" class="form-select" required>
            <option value="">— выберите —</option>
            <?php foreach ($animals as $a): ?>
                <option value="<?= $a['id'] ?>" <?= $animal_id == $a['id'] ? 'selected' : '' ?>>
                    <?= h($a['name']) ?> — <?= h($a['species_name']) ?>
                    (сейчас: <?= h($a['enclosure_number'] ?? 'нигде') ?>, нужен: <?= h($a['enclosure_type']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label">Новый вольер *</label>
        <select name="enclosure_id" class="form-select" required>
            <option value="">— выберите —</option>
            <?php foreach ($enclosures as $e): ?>
                <option value="<?= $e['id'] ?>" <?= $enclosure_id == $e['id'] ? 'selected' : '' ?>>
                    <?= h($e['number']) ?> (<?= h($e['type']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="row">
        <div class="col mb-3">
            <label class="form-label">Дата *</label>
            <input type="date" name="move_date" class="form-control" max="<?= date('Y-m-d') ?>" required value="<?= h($move_date) ?>">
        </div>
        <div class="col mb-3">
            <label class="form-label">Причина *</label>
            <select name="reason" class="form-select" required>
                <option value="">— выберите —</option>
                <?php foreach (['карантин', 'ремонт вольера', 'разведение', 'возврат', 'другое'] as $r): ?>
                    <option value="<?= $r ?>" <?= $reason == $r ? 'selected' : '' ?>><?= $r ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div>
        <button class="btn btn-warning">Переместить</button>
        <a href="movements.php" class="btn btn-outline-secondary">Отмена</a>
    </div>
</form>

<?php include 'footer.php'; ?>
