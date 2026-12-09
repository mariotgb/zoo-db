<?php
require_once 'functions.php';
check_role(['администратор']);

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Location: exams.php');
    exit;
}

$pdo = get_db();
$id = (int)($_POST['id'] ?? 0);

try {
    $stmt = $pdo->prepare('DELETE FROM vet_exams WHERE id = ?');
    $stmt->execute([$id]);
    write_log($pdo, 'удаление', 'vet_exams', $id);
    set_message('Осмотр удалён');
} catch (PDOException $e) {
    set_message(db_error_text($e), 'danger');
}

header('Location: exams.php');
exit;
