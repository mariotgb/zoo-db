<?php
// Отчёты для администрации: размещение, перемещения за период, график осмотров, сводка
require_once 'functions.php';
check_login();

$pdo = get_db();
$report = $_GET['report'] ?? 'placement';

$title = 'Отчёты';
include 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2>Отчёты</h2>
    <button class="btn btn-outline-dark no-print" onclick="window.print()">🖨 Печать</button>
</div>

<ul class="nav nav-tabs mb-3 no-print">
    <li class="nav-item"><a class="nav-link <?= $report == 'placement' ? 'active' : '' ?>" href="?report=placement">Текущее размещение</a></li>
    <li class="nav-item"><a class="nav-link <?= $report == 'movements' ? 'active' : '' ?>" href="?report=movements">Перемещения за период</a></li>
    <li class="nav-item"><a class="nav-link <?= $report == 'schedule' ? 'active' : '' ?>" href="?report=schedule">График осмотров</a></li>
    <li class="nav-item"><a class="nav-link <?= $report == 'summary' ? 'active' : '' ?>" href="?report=summary">Сводка</a></li>
</ul>

<?php
// =====================================================================
// 1. Текущее размещение животных по вольерам
// =====================================================================
if ($report == 'placement'):
    $type   = $_GET['type'] ?? '';
    $reason = $_GET['reason'] ?? '';

    $sql = 'SELECT * FROM v_current_placement WHERE 1 = 1';
    $params = [];
    if ($type != '') {
        $sql .= ' AND enclosure_type = ?';
        $params[] = $type;
    }
    if ($reason != '') {
        $sql .= ' AND reason = ?';
        $params[] = $reason;
    }
    $sql .= ' ORDER BY enclosure_number, animal_name';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
?>
    <h4>Текущее размещение животных по вольерам на <?= date('d.m.Y') ?></h4>

    <form class="row g-2 mb-3 filters no-print" method="get">
        <input type="hidden" name="report" value="placement">
        <div class="col-md-3">
            <select name="type" class="form-select">
                <option value="">Любой тип вольера</option>
                <?php foreach (['открытый', 'закрытый', 'аквариум'] as $t): ?>
                    <option value="<?= $t ?>" <?= $type == $t ? 'selected' : '' ?>><?= $t ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="reason" class="form-select">
                <option value="">Любая причина размещения</option>
                <?php foreach (['поступление', 'карантин', 'ремонт вольера', 'разведение', 'возврат', 'другое'] as $r): ?>
                    <option value="<?= $r ?>" <?= $reason == $r ? 'selected' : '' ?>><?= $r ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3"><button class="btn btn-primary">Показать</button></div>
    </form>

    <table class="table table-bordered bg-white">
        <tr class="table-light"><th>Вольер</th><th>Тип</th><th>Животное</th><th>Вид</th><th>Заселён</th><th>Дней в вольере</th><th>Причина</th></tr>
        <?php $prev = ''; foreach ($rows as $r): ?>
            <tr>
                <td><b><?= $r['enclosure_number'] != $prev ? h($r['enclosure_number']) : '' ?></b></td>
                <td><?= $r['enclosure_number'] != $prev ? h($r['enclosure_type']) : '' ?></td>
                <td><?= h($r['animal_name']) ?></td>
                <td><?= h($r['species_name']) ?></td>
                <td><?= show_date($r['date_in']) ?></td>
                <td><?= $r['days_here'] ?></td>
                <td><?= reason_badge($r['reason']) ?></td>
            </tr>
        <?php $prev = $r['enclosure_number']; endforeach; ?>
    </table>
    <p>Всего животных: <b><?= count($rows) ?></b></p>

<?php
// =====================================================================
// 2. Перемещения за период
// =====================================================================
elseif ($report == 'movements'):
    $date_from = $_GET['date_from'] ?? date('Y-01-01');
    $date_to   = $_GET['date_to'] ?? date('Y-m-d');
    if (!is_valid_date($date_from)) {
        $date_from = date('Y-01-01');
    }
    if (!is_valid_date($date_to)) {
        $date_to = date('Y-m-d');
    }

    // Сколько перемещений по каждой причине (первичное поступление не считаем)
    $stmt = $pdo->prepare("SELECT reason, COUNT(*) AS cnt
                           FROM movements
                           WHERE date_in BETWEEN ? AND ? AND reason <> 'поступление'
                           GROUP BY reason ORDER BY cnt DESC");
    $stmt->execute([$date_from, $date_to]);
    $by_reason = $stmt->fetchAll();

    // Сами перемещения: откуда и куда
    $stmt = $pdo->prepare("SELECT m.date_in, a.id AS animal_id, a.name AS animal_name, s.name AS species_name,
                                  e.number AS to_number, m.reason,
                                  (SELECT e2.number FROM movements m2 JOIN enclosures e2 ON e2.id = m2.enclosure_id
                                    WHERE m2.animal_id = m.animal_id AND m2.date_out = m.date_in
                                    ORDER BY m2.id DESC LIMIT 1) AS from_number
                           FROM movements m
                           JOIN animals a ON a.id = m.animal_id
                           JOIN species s ON s.id = a.species_id
                           JOIN enclosures e ON e.id = m.enclosure_id
                           WHERE m.date_in BETWEEN ? AND ? AND m.reason <> 'поступление'
                           ORDER BY m.date_in, m.id");
    $stmt->execute([$date_from, $date_to]);
    $rows = $stmt->fetchAll();
?>
    <h4>Перемещения животных с <?= show_date($date_from) ?> по <?= show_date($date_to) ?></h4>

    <form class="row g-2 mb-3 filters no-print" method="get">
        <input type="hidden" name="report" value="movements">
        <div class="col-md-2"><input type="date" name="date_from" class="form-control" value="<?= h($date_from) ?>"></div>
        <div class="col-md-2"><input type="date" name="date_to" class="form-control" value="<?= h($date_to) ?>"></div>
        <div class="col-md-3"><button class="btn btn-primary">Показать</button></div>
    </form>

    <div class="row">
        <div class="col-md-4">
            <table class="table table-bordered bg-white">
                <tr class="table-light"><th>Причина</th><th>Количество</th></tr>
                <?php foreach ($by_reason as $r): ?>
                    <tr><td><?= reason_badge($r['reason']) ?></td><td><?= $r['cnt'] ?></td></tr>
                <?php endforeach; ?>
                <tr><th>Итого</th><th><?= count($rows) ?></th></tr>
            </table>
        </div>
        <div class="col-md-8">
            <table class="table table-bordered bg-white">
                <tr class="table-light"><th>Дата</th><th>Животное</th><th>Вид</th><th>Откуда</th><th>Куда</th><th>Причина</th></tr>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= show_date($r['date_in']) ?></td>
                        <td><a href="animal_view.php?id=<?= $r['animal_id'] ?>"><?= h($r['animal_name']) ?></a></td>
                        <td><?= h($r['species_name']) ?></td>
                        <td><?= h($r['from_number'] ?? '—') ?></td>
                        <td><?= h($r['to_number']) ?></td>
                        <td><?= reason_badge($r['reason']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

<?php
// =====================================================================
// 3. График ветеринарных осмотров
// =====================================================================
elseif ($report == 'schedule'):
    $only_overdue = isset($_GET['only_overdue']);
    $days = (int)($_GET['days'] ?? 30);
    if ($days < 1 || $days > 365) {
        $days = 30;
    }

    if ($only_overdue) {
        $stmt = $pdo->query('SELECT * FROM v_exam_schedule WHERE overdue = 1 ORDER BY next_exam_date');
    } else {
        // просроченные, ближайшие N дней и животные, которых ещё ни разу не осматривали
        $stmt = $pdo->prepare('SELECT * FROM v_exam_schedule
                               WHERE next_exam_date <= CURDATE() + INTERVAL ? DAY OR last_exam_date IS NULL
                               ORDER BY next_exam_date IS NULL, next_exam_date, animal_name');
        $stmt->execute([$days]);
    }
    $rows = $stmt->fetchAll();
?>
    <h4>График ветеринарных осмотров</h4>

    <form class="row g-2 mb-3 filters no-print align-items-center" method="get">
        <input type="hidden" name="report" value="schedule">
        <div class="col-auto">На ближайшие</div>
        <div class="col-md-1"><input type="number" name="days" class="form-control" min="1" max="365" value="<?= $days ?>"></div>
        <div class="col-auto">дней</div>
        <div class="col-auto form-check ms-3">
            <input class="form-check-input" type="checkbox" name="only_overdue" id="ov" <?= $only_overdue ? 'checked' : '' ?>>
            <label class="form-check-label" for="ov">только просроченные</label>
        </div>
        <div class="col-auto"><button class="btn btn-primary">Показать</button></div>
    </form>

    <table class="table table-bordered bg-white">
        <tr class="table-light"><th>Животное</th><th>Вид</th><th>Последний осмотр</th><th>Состояние</th><th>Следующий осмотр</th><th>Статус</th></tr>
        <?php foreach ($rows as $r): ?>
            <?php
            if ($r['last_exam_date'] == null) {
                $status = 'ни разу не осматривалось';
                $color = 'table-secondary';
            } elseif ($r['overdue']) {
                $status = 'просрочен';
                $color = 'table-danger';
            } else {
                $status = 'запланирован';
                $color = '';
            }
            ?>
            <tr class="<?= $color ?>">
                <td><a href="animal_view.php?id=<?= $r['animal_id'] ?>"><?= h($r['animal_name']) ?></a></td>
                <td><?= h($r['species_name']) ?></td>
                <td><?= show_date($r['last_exam_date']) ?></td>
                <td><?= health_badge($r['last_health'] ?? '—') ?></td>
                <td><?= show_date($r['next_exam_date']) ?></td>
                <td><?= $status ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <p>Записей: <b><?= count($rows) ?></b></p>

<?php
// =====================================================================
// 4. Сводка: животные по видам, заполненность вольеров, здоровье
// =====================================================================
else:
    $by_species = $pdo->query('SELECT s.animal_class, s.name, COUNT(a.id) AS total,
                                      SUM(a.sex = "М") AS males, SUM(a.sex = "Ж") AS females
                               FROM species s LEFT JOIN animals a ON a.species_id = s.id
                               GROUP BY s.id
                               ORDER BY s.animal_class, s.name')->fetchAll();

    $by_enclosure = $pdo->query('SELECT e.number, e.type, e.area, COUNT(m.id) AS animals,
                                        ROUND(e.area / NULLIF(COUNT(m.id), 0), 1) AS area_per_animal
                                 FROM enclosures e
                                 LEFT JOIN movements m ON m.enclosure_id = e.id AND m.date_out IS NULL
                                 GROUP BY e.id
                                 ORDER BY e.number')->fetchAll();

    $by_health = $pdo->query("SELECT IFNULL(last_health, 'не осматривались') AS health, COUNT(*) AS cnt
                              FROM v_exam_schedule
                              GROUP BY last_health
                              ORDER BY cnt DESC")->fetchAll();
?>
    <h4>Сводка по зоопарку на <?= date('d.m.Y') ?></h4>
    <div class="row">
        <div class="col-md-6">
            <h5>Животные по видам</h5>
            <table class="table table-bordered table-sm bg-white">
                <tr class="table-light"><th>Класс</th><th>Вид</th><th>Всего</th><th>Самцов</th><th>Самок</th></tr>
                <?php $sum = 0; foreach ($by_species as $r): $sum += $r['total']; ?>
                    <tr>
                        <td><?= h($r['animal_class']) ?></td>
                        <td><?= h($r['name']) ?></td>
                        <td><?= $r['total'] ?></td>
                        <td><?= (int)$r['males'] ?></td>
                        <td><?= (int)$r['females'] ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr><th colspan="2">Итого</th><th colspan="3"><?= $sum ?></th></tr>
            </table>

            <h5>Состояние здоровья (по последнему осмотру)</h5>
            <table class="table table-bordered table-sm bg-white">
                <tr class="table-light"><th>Состояние</th><th>Животных</th></tr>
                <?php foreach ($by_health as $r): ?>
                    <tr><td><?= health_badge($r['health']) ?></td><td><?= $r['cnt'] ?></td></tr>
                <?php endforeach; ?>
            </table>
        </div>
        <div class="col-md-6">
            <h5>Заполненность вольеров</h5>
            <table class="table table-bordered table-sm bg-white">
                <tr class="table-light"><th>Вольер</th><th>Тип</th><th>Площадь, м²</th><th>Животных</th><th>м² на животное</th></tr>
                <?php foreach ($by_enclosure as $r): ?>
                    <tr class="<?= $r['animals'] == 0 ? 'text-muted' : '' ?>">
                        <td><?= h($r['number']) ?></td>
                        <td><?= type_badge($r['type']) ?></td>
                        <td><?= $r['area'] ?></td>
                        <td><?= $r['animals'] ?></td>
                        <td><?= $r['area_per_animal'] ?? '—' ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include 'footer.php'; ?>
