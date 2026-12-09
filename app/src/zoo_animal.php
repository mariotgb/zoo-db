<?php
// Страница для посетителей: одно животное. Вход не нужен.
require_once 'functions.php';

$pdo = connect_db('гость');

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM v_public_animals WHERE animal_id = ?');
$stmt->execute([$id]);
$animal = $stmt->fetch();

$title = $animal ? $animal['animal_name'] : 'Животное не найдено';
include 'public_header.php';

// Животного нет в витрине: неверный номер или оно сейчас на карантине
if (!$animal) {
    echo '<div class="alert alert-warning">Животное не найдено или временно недоступно для посещения.</div>';
    echo '<a href="zoo.php" class="btn btn-success">← Ко всем животным</a>';
    include 'public_footer.php';
    exit;
}

// Соседи того же вида
$stmt = $pdo->prepare('SELECT * FROM v_public_animals WHERE species_name = ? AND animal_id <> ? ORDER BY animal_name');
$stmt->execute([$animal['species_name'], $id]);
$same = $stmt->fetchAll();
?>

<a href="zoo.php" class="back-link"><i class="bi bi-arrow-left"></i> Все животные</a>

<div class="animal-page">
    <div class="animal-big <?= h($animal['enclosure_type']) ?>">
        <span class="float"><?= animal_emoji($animal['species_name'], $animal['animal_class']) ?></span>
    </div>

    <div class="flex-grow-1">
        <div class="text-muted"><?= class_emoji($animal['animal_class']) ?> <?= h($animal['animal_class']) ?></div>
        <h1><?= h($animal['animal_name']) ?></h1>
        <h4 class="text-muted fw-semibold mb-4"><?= h($animal['species_name']) ?></h4>

        <!-- Короткие факты -->
        <div class="facts">
            <div><span>Пол</span><b><?= $animal['sex'] == 'М' ? '♂ самец' : '♀ самка' ?></b></div>
            <div><span>Возраст</span><b><?= age_text($animal['birth_date']) ?></b></div>
            <div><span>В зоопарке с</span><b><?= show_date($animal['arrival_date']) ?></b></div>
            <div><span>Где найти</span><b>вольер <?= h($animal['enclosure_number']) ?></b></div>
        </div>
    </div>
</div>

<div class="row g-4 mt-1">
    <div class="col-md-6">
        <div class="card h-100"><div class="card-body">
            <h5><i class="bi bi-basket me-1"></i> Чем питается</h5>
            <p class="mb-0"><?= h($animal['diet']) ?></p>
        </div></div>
    </div>
    <div class="col-md-6">
        <div class="card h-100"><div class="card-body">
            <h5><i class="bi bi-house-door me-1"></i> Где живёт</h5>
            <p class="mb-2"><?= h($animal['conditions']) ?></p>
            <?= type_badge($animal['enclosure_type']) ?>
        </div></div>
    </div>
</div>

<?php if (count($same) > 0): ?>
    <h4 class="mt-5 mb-3">Другие животные вида «<?= h($animal['species_name']) ?>»</h4>
    <div class="d-flex flex-wrap gap-3">
        <?php foreach ($same as $s): ?>
            <a class="chip" href="zoo_animal.php?id=<?= $s['animal_id'] ?>">
                <?= animal_emoji($s['species_name'], $s['animal_class']) ?> <?= h($s['animal_name']) ?>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'public_footer.php'; ?>
