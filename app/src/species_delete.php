<?php
require_once 'functions.php';
check_role(['администратор']);

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Location: species.php');
    exit;
}

$pdo = get_db();
$id = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT name FROM species WHERE id = ?');
$stmt->execute([$id]);
$name = $stmt->fetchColumn();

if (!$name) {
    set_message('Вид не найден', 'danger');
    header('Location: species.php');
    exit;
}

try {
    // если есть животные этого вида, MySQL не даст удалить (внешний ключ)
    $stmt = $pdo->prepare('DELETE FROM species WHERE id = ?');
    $stmt->execute([$id]);
    write_log($pdo, 'удаление', 'species', $id, 'Вид: ' . $name);
    set_message('Вид «' . $name . '» удалён');
} catch (PDOException $e) {
    set_message(db_error_text($e), 'danger');
}

header('Location: species.php');
exit;
