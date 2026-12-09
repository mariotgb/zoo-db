<?php
require_once 'functions.php';
check_role(['администратор']);

// Удаляем только POST-запросом (не по ссылке)
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Location: animals.php');
    exit;
}

$pdo = get_db();
$id = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT name FROM animals WHERE id = ?');
$stmt->execute([$id]);
$name = $stmt->fetchColumn();

if (!$name) {
    set_message('Животное не найдено', 'danger');
    header('Location: animals.php');
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM animals WHERE id = ?');
    $stmt->execute([$id]);
    write_log($pdo, 'удаление', 'animals', $id, 'Кличка: ' . $name);
    set_message('Животное «' . $name . '» удалено');
} catch (PDOException $e) {
    set_message(db_error_text($e), 'danger');
}

header('Location: animals.php');
exit;
