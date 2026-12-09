<?php
// Страница для посетителей: все животные зоопарка. Вход не нужен.
require_once 'functions.php';

// Посетитель подключается учётной записью «гость»,
// которой доступно только представление v_public_animals
$pdo = connect_db('гость');

$search = trim($_GET['search'] ?? '');
$class  = $_GET['class'] ?? '';

$sql = 'SELECT * FROM v_public_animals WHERE 1 = 1';
$params = [];

if ($search != '') {
    $sql .= ' AND (animal_name LIKE ? OR species_name LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($class != '') {
    $sql .= ' AND animal_class = ?';
    $params[] = $class;
}
$sql .= ' ORDER BY species_name, animal_name';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$animals = $stmt->fetchAll();

// Цифры для шапки и список классов для кнопок-фильтров
$total   = $pdo->query('SELECT COUNT(*) FROM v_public_animals')->fetchColumn();
$species = $pdo->query('SELECT COUNT(DISTINCT species_name) FROM v_public_animals')->fetchColumn();
$classes = $pdo->query('SELECT animal_class, COUNT(*) AS cnt FROM v_public_animals
                        GROUP BY animal_class ORDER BY animal_class')->fetchAll();

$title = 'Наши животные';
include 'public_header.php';
?>

<!-- Большой баннер -->
<div class="public-hero">
    <div class="hero-emoji">
        <span class="float">🦒</span><span class="float">🐧</span><span class="float">🦓</span><span class="float">🐊</span><span class="float">🦩</span>
    </div>
    <h1>Знакомьтесь.<br><span class="gradient-text">Наши животные.</span></h1>
    <p>Сейчас посетителей ждут <b><?= $total ?></b> животных <b><?= $species ?></b> видов.
       Выберите любое, чтобы узнать, где его найти и чем оно питается.</p>
</div>

<!-- Кнопки-фильтры по классу и поиск -->
<form class="d-flex flex-wrap gap-2 align-items-center mb-4" method="get">
    <a href="zoo.php" class="chip <?= $class == '' ? 'active' : '' ?>">Все</a>
    <?php foreach ($classes as $c): ?>
        <a href="zoo.php?class=<?= urlencode($c['animal_class']) ?>"
           class="chip <?= $class == $c['animal_class'] ? 'active' : '' ?>">
            <?= class_emoji($c['animal_class']) ?> <?= h($c['animal_class']) ?> <span><?= $c['cnt'] ?></span>
        </a>
    <?php endforeach; ?>

    <div class="ms-auto d-flex gap-2">
        <?php if ($class != ''): ?>
            <input type="hidden" name="class" value="<?= h($class) ?>">
        <?php endif; ?>
        <input type="text" name="search" class="form-control" placeholder="Кличка или вид" value="<?= h($search) ?>">
        <button class="btn btn-success"><i class="bi bi-search"></i></button>
    </div>
</form>

<?php if (count($animals) == 0): ?>
    <p class="text-muted">Никого не нашли. Попробуйте изменить поиск.</p>
<?php endif; ?>

<!-- Карточки животных -->
<div class="row g-4">
    <?php $i = 0; ?>
    <?php foreach ($animals as $a): ?>
        <!-- карточки появляются по очереди: у каждой своя задержка -->
        <div class="col-sm-6 col-lg-4 col-xl-3 appear" style="animation-delay: <?= $i * 0.04 ?>s">
            <?php $i++; ?>
            <a class="animal-card" href="zoo_animal.php?id=<?= $a['animal_id'] ?>">
                <div class="animal-pic <?= h($a['enclosure_type']) ?>"><span><?= animal_emoji($a['species_name'], $a['animal_class']) ?></span></div>
                <div class="animal-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5><?= h($a['animal_name']) ?></h5>
                        <span class="sex"><?= $a['sex'] == 'М' ? '♂' : '♀' ?></span>
                    </div>
                    <div class="text-muted mb-2"><?= h($a['species_name']) ?></div>
                    <div class="d-flex justify-content-between small">
                        <span><i class="bi bi-geo-alt"></i> вольер <?= h($a['enclosure_number']) ?></span>
                        <span><i class="bi bi-cake2"></i> <?= age_text($a['birth_date']) ?></span>
                    </div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<?php include 'public_footer.php'; ?>
