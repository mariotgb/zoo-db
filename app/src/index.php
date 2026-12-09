<?php
require_once 'functions.php';
check_login();

$pdo = get_db();

// Цифры для карточек на главной
$count_animals    = $pdo->query('SELECT COUNT(*) FROM animals')->fetchColumn();
$count_species    = $pdo->query('SELECT COUNT(*) FROM species')->fetchColumn();
$count_enclosures = $pdo->query('SELECT COUNT(*) FROM enclosures')->fetchColumn();
$count_quarantine = $pdo->query("SELECT COUNT(*) FROM v_current_placement WHERE reason = 'карантин'")->fetchColumn();
$count_overdue    = $pdo->query('SELECT COUNT(*) FROM v_exam_schedule WHERE overdue = 1')->fetchColumn();

// Просроченные и ближайшие осмотры (на 14 дней вперёд)
$exams = $pdo->query('SELECT * FROM v_exam_schedule
                      WHERE next_exam_date <= CURDATE() + INTERVAL 14 DAY
                      ORDER BY next_exam_date')->fetchAll();

// Для смотрителя — его вольер и животные в нём
$my_enclosure = null;
$my_animals = [];
if ($_SESSION['role'] == 'смотритель') {
    $stmt = $pdo->prepare('SELECT e.* FROM enclosures e
                           JOIN employees emp ON emp.enclosure_id = e.id
                           WHERE emp.id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $my_enclosure = $stmt->fetch();

    if ($my_enclosure) {
        $stmt = $pdo->prepare('SELECT * FROM v_current_placement WHERE enclosure_id = ? ORDER BY animal_name');
        $stmt->execute([$my_enclosure['id']]);
        $my_animals = $stmt->fetchAll();
    }
}

$title = 'Главная';
include 'header.php';
?>

<!-- Приветствие -->
<div class="hello">
    <h2>Здравствуйте, <?= h($_SESSION['full_name']) ?>! <span class="wave">👋</span></h2>
    <p>Сегодня <?= date('d.m.Y') ?>. Ваша роль: <?= h($_SESSION['role']) ?>.</p>
    <div class="hello-emoji">🦒</div>
</div>

<!-- Карточки с цифрами -->
<div class="row g-3 mb-4">
    <div class="col-md">
        <a class="stat" href="animals.php">
            <div class="stat-icon bg-soft-green"><i class="bi bi-feather"></i></div>
            <div><div class="stat-number"><?= $count_animals ?></div><div class="stat-text">животных</div></div>
        </a>
    </div>
    <div class="col-md">
        <a class="stat" href="species.php">
            <div class="stat-icon bg-soft-blue"><i class="bi bi-tags"></i></div>
            <div><div class="stat-number"><?= $count_species ?></div><div class="stat-text">видов</div></div>
        </a>
    </div>
    <div class="col-md">
        <a class="stat" href="enclosures.php">
            <div class="stat-icon bg-soft-purple"><i class="bi bi-house-door"></i></div>
            <div><div class="stat-number"><?= $count_enclosures ?></div><div class="stat-text">вольеров</div></div>
        </a>
    </div>
    <div class="col-md">
        <a class="stat" href="reports.php?report=placement&reason=карантин">
            <div class="stat-icon bg-soft-orange"><i class="bi bi-shield-exclamation"></i></div>
            <div><div class="stat-number"><?= $count_quarantine ?></div><div class="stat-text">на карантине</div></div>
        </a>
    </div>
    <div class="col-md">
        <a class="stat" href="reports.php?report=schedule&only_overdue=1">
            <div class="stat-icon bg-soft-red"><i class="bi bi-alarm"></i></div>
            <div><div class="stat-number"><?= $count_overdue ?></div><div class="stat-text">просрочено осмотров</div></div>
        </a>
    </div>
</div>

<?php if ($my_enclosure): ?>
    <div class="card mb-4">
        <div class="card-header">
            <i class="bi bi-house-heart me-1"></i> Мой вольер: <?= h($my_enclosure['number']) ?>
            <?= type_badge($my_enclosure['type']) ?> <span class="text-muted fw-normal"><?= $my_enclosure['area'] ?> м²</span>
        </div>
        <div class="card-body">
            <p><b>График кормления:</b> <?= h($my_enclosure['feeding_schedule']) ?>
                <a href="enclosure_form.php?id=<?= $my_enclosure['id'] ?>" class="btn btn-sm btn-outline-success ms-2">Изменить</a>
            </p>
            <table class="table table-sm">
                <tr><th>Кличка</th><th>Вид</th><th>В вольере с</th></tr>
                <?php foreach ($my_animals as $a): ?>
                    <tr>
                        <td><a href="animal_view.php?id=<?= $a['animal_id'] ?>"><?= h($a['animal_name']) ?></a></td>
                        <td><?= h($a['species_name']) ?></td>
                        <td><?= show_date($a['date_in']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><i class="bi bi-calendar-check me-1"></i> Ветеринарные осмотры: просроченные и в ближайшие 14 дней</div>
    <div class="card-body">
        <?php if (count($exams) == 0): ?>
            <p class="text-muted mb-0">Нет осмотров в ближайшие дни.</p>
        <?php else: ?>
            <table class="table table-sm mb-0">
                <tr><th>Животное</th><th>Вид</th><th>Последний осмотр</th><th>Состояние</th><th>Следующий осмотр</th></tr>
                <?php foreach ($exams as $x): ?>
                    <tr class="<?= $x['overdue'] ? 'table-danger' : '' ?>">
                        <td><a href="animal_view.php?id=<?= $x['animal_id'] ?>"><?= h($x['animal_name']) ?></a></td>
                        <td><?= h($x['species_name']) ?></td>
                        <td><?= show_date($x['last_exam_date']) ?></td>
                        <td><?= health_badge($x['last_health']) ?></td>
                        <td><?= show_date($x['next_exam_date']) ?><?= $x['overdue'] ? ' <span class="badge-soft red">просрочен</span>' : '' ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>
