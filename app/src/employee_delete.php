<?php
require_once 'functions.php';
check_role(['администратор']);

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Location: employees.php');
    exit;
}

$pdo = get_db();
$id = (int)($_POST['id'] ?? 0);

if ($id == $_SESSION['user_id']) {
    set_message('Нельзя удалить самого себя', 'danger');
    header('Location: employees.php');
    exit;
}

$stmt = $pdo->prepare('SELECT full_name FROM employees WHERE id = ?');
$stmt->execute([$id]);
$name = $stmt->fetchColumn();

if (!$name) {
    set_message('Сотрудник не найден', 'danger');
    header('Location: employees.php');
    exit;
}

try {
    // у ветеринара с осмотрами удаление не пройдёт (внешний ключ) — тогда блокируем
    $stmt = $pdo->prepare('DELETE FROM employees WHERE id = ?');
    $stmt->execute([$id]);
    write_log($pdo, 'удаление', 'employees', $id, $name);
    set_message('Сотрудник удалён');
} catch (PDOException $e) {
    set_message(db_error_text($e) . ' Заблокируйте сотрудника вместо удаления.', 'danger');
}

header('Location: employees.php');
exit;
