<?php
// Добавление и редактирование сотрудника (он же пользователь сайта)
require_once 'functions.php';
check_role(['администратор']);

$pdo = get_db();
$id = (int)($_GET['id'] ?? 0);
$errors = [];

$item = [
    'full_name' => '',
    'position' => '',
    'enclosure_id' => '',
    'login' => '',
    'is_active' => 1,
];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT id, full_name, position, enclosure_id, login, is_active FROM employees WHERE id = ?');
    $stmt->execute([$id]);
    $item = $stmt->fetch();
    if (!$item) {
        set_message('Сотрудник не найден', 'danger');
        header('Location: employees.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $item['full_name']    = trim($_POST['full_name'] ?? '');
    $item['position']     = $_POST['position'] ?? '';
    $item['enclosure_id'] = $_POST['enclosure_id'] ?? '';
    $item['login']        = trim($_POST['login'] ?? '');
    $item['is_active']    = isset($_POST['is_active']) ? 1 : 0;
    $password             = $_POST['password'] ?? '';

    if ($item['full_name'] == '' || mb_strlen($item['full_name']) > 100) {
        $errors[] = 'ФИО обязательно (до 100 символов)';
    }
    if (!in_array($item['position'], ['администратор', 'директор', 'смотритель', 'ветеринар'])) {
        $errors[] = 'Выберите должность';
    }
    if ($item['enclosure_id'] != '' && $item['position'] != 'смотритель') {
        $errors[] = 'Вольер закрепляется только за смотрителем';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $item['login'])) {
        $errors[] = 'Логин: от 3 до 50 латинских букв, цифр или _';
    }
    // при добавлении пароль обязателен, при редактировании — только если хотим сменить
    if ($id == 0 || $password != '') {
        if (mb_strlen($password) < 6) {
            $errors[] = 'Пароль должен быть не короче 6 символов';
        }
    }
    if ($id == $_SESSION['user_id'] && (!$item['is_active'] || $item['position'] != 'администратор')) {
        $errors[] = 'Нельзя заблокировать себя или снять с себя роль администратора';
    }

    if (count($errors) == 0) {
        $enclosure = $item['enclosure_id'] == '' ? null : $item['enclosure_id'];
        try {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE employees SET full_name = ?, position = ?, enclosure_id = ?, login = ?, is_active = ?
                                       WHERE id = ?');
                $stmt->execute([$item['full_name'], $item['position'], $enclosure, $item['login'], $item['is_active'], $id]);

                if ($password != '') {
                    // пароль храним только в виде хеша bcrypt
                    $stmt = $pdo->prepare('UPDATE employees SET password_hash = ? WHERE id = ?');
                    $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
                }
                write_log($pdo, 'изменение', 'employees', $id,
                    $item['full_name'] . ($password != '' ? ' (сменён пароль)' : ''));
                set_message('Данные сотрудника сохранены');
            } else {
                $stmt = $pdo->prepare('INSERT INTO employees (full_name, position, enclosure_id, login, password_hash, is_active)
                                       VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->execute([$item['full_name'], $item['position'], $enclosure, $item['login'],
                                password_hash($password, PASSWORD_DEFAULT), $item['is_active']]);
                write_log($pdo, 'добавление', 'employees', $pdo->lastInsertId(), $item['full_name']);
                set_message('Сотрудник добавлен');
            }
            header('Location: employees.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = db_error_text($e);
        }
    }
}

$enclosures = $pdo->query('SELECT id, number, type FROM enclosures ORDER BY number')->fetchAll();

$title = $id > 0 ? 'Изменение сотрудника' : 'Новый сотрудник';
include 'header.php';
?>

<h2><?= $title ?></h2>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?= h($err) ?></div>
<?php endforeach; ?>

<form method="post" class="card card-body" style="max-width: 600px" autocomplete="off">
    <div class="mb-3">
        <label class="form-label">ФИО *</label>
        <input type="text" name="full_name" class="form-control" maxlength="100" required value="<?= h($item['full_name']) ?>">
    </div>
    <div class="row">
        <div class="col mb-3">
            <label class="form-label">Должность (роль) *</label>
            <select name="position" class="form-select" required>
                <option value="">— выберите —</option>
                <?php foreach (['администратор', 'директор', 'смотритель', 'ветеринар'] as $p): ?>
                    <option value="<?= $p ?>" <?= $item['position'] == $p ? 'selected' : '' ?>><?= $p ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col mb-3">
            <label class="form-label">Вольер (для смотрителя)</label>
            <select name="enclosure_id" class="form-select">
                <option value="">— нет —</option>
                <?php foreach ($enclosures as $e): ?>
                    <option value="<?= $e['id'] ?>" <?= $item['enclosure_id'] == $e['id'] ? 'selected' : '' ?>>
                        <?= h($e['number']) ?> (<?= h($e['type']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="row">
        <div class="col mb-3">
            <label class="form-label">Логин *</label>
            <input type="text" name="login" class="form-control" maxlength="50" pattern="[a-zA-Z0-9_]{3,50}" required value="<?= h($item['login']) ?>">
        </div>
        <div class="col mb-3">
            <label class="form-label">Пароль <?= $id == 0 ? '*' : '(пусто — не менять)' ?></label>
            <input type="password" name="password" class="form-control" minlength="6" <?= $id == 0 ? 'required' : '' ?> autocomplete="new-password">
        </div>
    </div>
    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="is_active" id="active" <?= $item['is_active'] ? 'checked' : '' ?>>
        <label class="form-check-label" for="active">Активен (может входить на сайт)</label>
    </div>
    <div>
        <button class="btn btn-success">Сохранить</button>
        <a href="employees.php" class="btn btn-outline-secondary">Отмена</a>
    </div>
</form>

<?php if ($id > 0 && $id != $_SESSION['user_id']): ?>
    <form method="post" action="employee_delete.php" class="mt-3"
          onsubmit="return confirm('Удалить сотрудника? Если у него есть осмотры, лучше заблокировать.')">
        <input type="hidden" name="id" value="<?= $id ?>">
        <button class="btn btn-outline-danger">Удалить сотрудника</button>
    </form>
<?php endif; ?>

<?php include 'footer.php'; ?>
