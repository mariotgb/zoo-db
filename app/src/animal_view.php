<?php
require_once 'functions.php';
check_login();

$pdo = get_db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT a.*, s.name AS species_name, s.animal_class, s.diet, s.conditions, s.enclosure_type
                       FROM animals a JOIN species s ON s.id = a.species_id
                       WHERE a.id = ?');
$stmt->execute([$id]);
$animal = $stmt->fetch();

if (!$animal) {
    set_message('Животное не найдено', 'danger');
    header('Location: animals.php');
    exit;
}

// Где сейчас
$stmt = $pdo->prepare('SELECT * FROM v_current_placement WHERE animal_id = ?');
$stmt->execute([$id]);
$place = $stmt->fetch();

// История перемещений
$stmt = $pdo->prepare('SELECT * FROM v_movement_history WHERE animal_id = ? ORDER BY date_in DESC, id DESC');
$stmt->execute([$id]);
$history = $stmt->fetchAll();

// Ветеринарные осмотры
$stmt = $pdo->prepare('SELECT x.*, emp.full_name AS vet_name
                       FROM vet_exams x JOIN employees emp ON emp.id = x.vet_id
                       WHERE x.animal_id = ?
                       ORDER BY x.exam_date DESC');
$stmt->execute([$id]);
$exams = $stmt->fetchAll();

$title = $animal['name'];
include 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2><?= h($animal['name']) ?> <small class="text-muted">— <?= h($animal['species_name']) ?></small></h2>
    <div>
        <?php if (is_role(['администратор', 'ветеринар'])): ?>
            <a href="move_form.php?animal_id=<?= $id ?>" class="btn btn-warning">Переместить</a>
            <a href="exam_form.php?animal_id=<?= $id ?>" class="btn btn-info">Добавить осмотр</a>
        <?php endif; ?>
        <?php if (is_role(['администратор'])): ?>
            <a href="animal_form.php?id=<?= $id ?>" class="btn btn-outline-secondary">Изменить</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card h-100"><div class="card-body">
            <h5>Сведения</h5>
            <p class="mb-1"><b>Пол:</b> <?= $animal['sex'] == 'М' ? 'самец' : 'самка' ?></p>
            <p class="mb-1"><b>Дата рождения:</b> <?= show_date($animal['birth_date']) ?></p>
            <p class="mb-1"><b>Дата поступления:</b> <?= show_date($animal['arrival_date']) ?></p>
            <p class="mb-1"><b>Класс:</b> <?= h($animal['animal_class']) ?></p>
            <p class="mb-1"><b>Сейчас в вольере:</b>
                <?php if ($place): ?>
                    <?= h($place['enclosure_number']) ?> (<?= h($place['enclosure_type']) ?>),
                    с <?= show_date($place['date_in']) ?>, причина: <?= reason_badge($place['reason']) ?>
                <?php else: ?>
                    не размещено
                <?php endif; ?>
            </p>
        </div></div>
    </div>
    <div class="col-md-6">
        <div class="card h-100"><div class="card-body">
            <h5>Особенности вида</h5>
            <p class="mb-1"><b>Рацион:</b> <?= h($animal['diet']) ?></p>
            <p class="mb-1"><b>Условия содержания:</b> <?= h($animal['conditions']) ?></p>
            <p class="mb-1"><b>Тип вольера:</b> <?= h($animal['enclosure_type']) ?></p>
        </div></div>
    </div>
</div>

<h4>История перемещений</h4>
<table class="table table-sm table-striped bg-white mb-4">
    <tr><th>Вольер</th><th>Заселён</th><th>Выселен</th><th>Причина</th></tr>
    <?php foreach ($history as $m): ?>
        <tr>
            <td><?= h($m['enclosure_number']) ?></td>
            <td><?= show_date($m['date_in']) ?></td>
            <td><?= $m['date_out'] ? show_date($m['date_out']) : '<b>сейчас здесь</b>' ?></td>
            <td><?= reason_badge($m['reason']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<h4>Ветеринарные осмотры</h4>
<?php if (count($exams) == 0): ?>
    <p class="text-muted">Осмотров ещё не было.</p>
<?php else: ?>
    <table class="table table-sm table-striped bg-white">
        <tr><th>Дата</th><th>Ветеринар</th><th>Состояние</th><th>Назначения</th><th>Следующий осмотр</th></tr>
        <?php foreach ($exams as $x): ?>
            <tr>
                <td><?= show_date($x['exam_date']) ?></td>
                <td><?= h($x['vet_name']) ?></td>
                <td><?= health_badge($x['health']) ?></td>
                <td><?= h($x['measures']) ?></td>
                <td><?= show_date($x['next_exam_date']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php include 'footer.php'; ?>
