<?php
// Добавление и редактирование ветеринарного осмотра
require_once 'functions.php';
check_role(['администратор', 'ветеринар']);

$pdo = get_db();
$id = (int)($_GET['id'] ?? 0);
$errors = [];
$is_vet = is_role(['ветеринар']);

$item = [
    'animal_id' => $_GET['animal_id'] ?? '',
    'vet_id' => $is_vet ? $_SESSION['user_id'] : '',   // ветеринар записывает осмотр на себя
    'exam_date' => date('Y-m-d'),
    'health' => '',
    'measures' => '',
    'next_exam_date' => '',
];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM vet_exams WHERE id = ?');
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    if (!$item) {
        set_message('Осмотр не найден', 'danger');
        header('Location: exams.php');
        exit;
    }
    // ветеринар может менять только свои записи
    if ($is_vet && $item['vet_id'] != $_SESSION['user_id']) {
        set_message('Можно изменять только свои осмотры', 'danger');
        header('Location: exams.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $item['animal_id']      = $_POST['animal_id'] ?? '';
    $item['exam_date']      = $_POST['exam_date'] ?? '';
    $item['health']         = $_POST['health'] ?? '';
    $item['measures']       = trim($_POST['measures'] ?? '');
    $item['next_exam_date'] = $_POST['next_exam_date'] ?? '';
    if (!$is_vet) {
        $item['vet_id'] = $_POST['vet_id'] ?? '';
    }

    if ($item['animal_id'] == '') {
        $errors[] = 'Выберите животное';
    }
    if ($item['vet_id'] == '') {
        $errors[] = 'Выберите ветеринара';
    }
    if (!is_valid_date($item['exam_date'])) {
        $errors[] = 'Неверная дата осмотра';
    } elseif ($item['exam_date'] > date('Y-m-d')) {
        $errors[] = 'Дата осмотра не может быть в будущем';
    }
    if (!in_array($item['health'], ['здоров', 'требует наблюдения', 'болен'])) {
        $errors[] = 'Выберите состояние здоровья';
    }
    if ($item['next_exam_date'] != '') {
        if (!is_valid_date($item['next_exam_date'])) {
            $errors[] = 'Неверная дата следующего осмотра';
        } elseif ($item['next_exam_date'] <= $item['exam_date']) {
            $errors[] = 'Следующий осмотр должен быть позже текущего';
        }
    }

    if (count($errors) == 0) {
        $next = $item['next_exam_date'] == '' ? null : $item['next_exam_date'];
        $measures = $item['measures'] == '' ? null : $item['measures'];
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE vet_exams SET animal_id = ?, vet_id = ?, exam_date = ?, health = ?, measures = ?, next_exam_date = ?
                                       WHERE id = ?');
                $stmt->execute([$item['animal_id'], $item['vet_id'], $item['exam_date'], $item['health'], $measures, $next, $id]);
                write_log($pdo, 'изменение', 'vet_exams', $id, 'Состояние: ' . $item['health']);
                set_message('Осмотр сохранён');
            } else {
                $stmt = $pdo->prepare('INSERT INTO vet_exams (animal_id, vet_id, exam_date, health, measures, next_exam_date)
                                       VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$item['animal_id'], $item['vet_id'], $item['exam_date'], $item['health'], $measures, $next]);
                write_log($pdo, 'добавление', 'vet_exams', $pdo->lastInsertId(), 'Состояние: ' . $item['health']);
                set_message('Осмотр добавлен');
            }
            header('Location: animal_view.php?id=' . (int)$item['animal_id']);
            exit;
        } catch (PDOException $e) {
            $errors[] = db_error_text($e);
        }
    }
}

$animals = $pdo->query('SELECT a.id, a.name, s.name AS species_name
                        FROM animals a JOIN species s ON s.id = a.species_id
                        ORDER BY a.name')->fetchAll();
$vets = $pdo->query("SELECT id, full_name FROM employees
                     WHERE position = 'ветеринар' AND is_active = 1
                     ORDER BY full_name")->fetchAll();

$title = $id > 0 ? 'Изменение осмотра' : 'Новый осмотр';
include 'header.php';
?>

<h2><?= $title ?></h2>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?= h($err) ?></div>
<?php endforeach; ?>

<form method="post" class="card card-body" style="max-width: 650px">
    <div class="mb-3">
        <label class="form-label">Животное *</label>
        <select name="animal_id" class="form-select" required>
            <option value="">— выберите —</option>
            <?php foreach ($animals as $a): ?>
                <option value="<?= $a['id'] ?>" <?= $item['animal_id'] == $a['id'] ? 'selected' : '' ?>>
                    <?= h($a['name']) ?> — <?= h($a['species_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Ветеринар *</label>
        <?php if ($is_vet): ?>
            <input type="text" class="form-control" disabled value="<?= h($_SESSION['full_name']) ?>">
        <?php else: ?>
            <select name="vet_id" class="form-select" required>
                <option value="">— выберите —</option>
                <?php foreach ($vets as $v): ?>
                    <option value="<?= $v['id'] ?>" <?= $item['vet_id'] == $v['id'] ? 'selected' : '' ?>><?= h($v['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
    </div>

    <div class="row">
        <div class="col mb-3">
            <label class="form-label">Дата осмотра *</label>
            <input type="date" name="exam_date" class="form-control" max="<?= date('Y-m-d') ?>" required value="<?= h($item['exam_date']) ?>">
        </div>
        <div class="col mb-3">
            <label class="form-label">Состояние здоровья *</label>
            <select name="health" class="form-select" required>
                <option value="">— выберите —</option>
                <?php foreach (['здоров', 'требует наблюдения', 'болен'] as $hh): ?>
                    <option value="<?= $hh ?>" <?= $item['health'] == $hh ? 'selected' : '' ?>><?= $hh ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label">Назначенные мероприятия</label>
        <textarea name="measures" class="form-control" rows="3"><?= h($item['measures']) ?></textarea>
    </div>

    <div class="mb-3">
        <label class="form-label">Дата следующего осмотра</label>
        <input type="date" name="next_exam_date" class="form-control" value="<?= h($item['next_exam_date']) ?>">
    </div>

    <div>
        <button class="btn btn-success">Сохранить</button>
        <a href="exams.php" class="btn btn-outline-secondary">Отмена</a>
    </div>
</form>

<?php if ($id > 0 && is_role(['администратор'])): ?>
    <form method="post" action="exam_delete.php" class="mt-3" onsubmit="return confirm('Удалить запись об осмотре?')">
        <input type="hidden" name="id" value="<?= $id ?>">
        <button class="btn btn-outline-danger">Удалить осмотр</button>
    </form>
<?php endif; ?>

<?php include 'footer.php'; ?>
