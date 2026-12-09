<?php
require_once 'functions.php';
check_role(['администратор']);

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Location: enclosures.php');
    exit;
}

$pdo = get_db();
$id = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT number FROM enclosures WHERE id = ?');
$stmt->execute([$id]);
$number = $stmt->fetchColumn();

if (!$number) {
    set_message('Вольер не найден', 'danger');
    header('Location: enclosures.php');
    exit;
}

try {
    // если в вольере есть история перемещений или смотрители — внешний ключ не даст удалить
    $stmt = $pdo->prepare('DELETE FROM enclosures WHERE id = ?');
    $stmt->execute([$id]);
    write_log($pdo, 'удаление', 'enclosures', $id, 'Вольер: ' . $number);
    set_message('Вольер ' . $number . ' удалён');
} catch (PDOException $e) {
    set_message(db_error_text($e), 'danger');
}

header('Location: enclosures.php');
exit;
