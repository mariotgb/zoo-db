<?php
// Общие функции, подключаются на каждой странице

// Сессия: cookie недоступна из JavaScript (httponly) и не отправляется
// с чужих сайтов (samesite=Strict) — защита от кражи сессии и CSRF
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
]);

require_once 'config.php';

date_default_timezone_set('Europe/Moscow');


// ---------- Подключение к базе ----------

// Подключиться к MySQL под учётной записью нужной роли
function connect_db($role)
{
    global $db_host, $db_name, $db_users;

    $user = $db_users[$role][0];
    $pass = $db_users[$role][1];

    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);       // ошибки — исключениями
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);  // строки — массивами
    return $pdo;
}

// Подключение для текущего пользователя (по его роли)
function get_db()
{
    return connect_db($_SESSION['role']);
}


// ---------- Вход и права ----------

// Пускаем на страницу только вошедших пользователей
function check_login()
{
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

// Пускаем на страницу только перечисленные роли
function check_role($roles)
{
    check_login();
    if (!in_array($_SESSION['role'], $roles)) {
        $title = 'Нет доступа';
        include 'header.php';
        echo '<div class="alert alert-danger">У вас нет прав для просмотра этой страницы.</div>';
        include 'footer.php';
        exit;
    }
}

// Есть ли у текущего пользователя одна из ролей
function is_role($roles)
{
    return isset($_SESSION['role']) && in_array($_SESSION['role'], $roles);
}


// ---------- Журнал действий ----------

function write_log($pdo, $action, $table = null, $record_id = null, $details = null)
{
    $sql = 'INSERT INTO audit_log (employee_id, login, action, table_name, record_id, details, ip)
            VALUES (?, ?, ?, ?, ?, ?, ?)';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $_SESSION['user_id'] ?? null,
        $_SESSION['login'] ?? '-',
        $action,
        $table,
        $record_id,
        $details,
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}


// ---------- Вывод ----------

// Экранирование текста перед выводом в HTML (защита от XSS)
function h($text)
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// Дата из 2026-11-29 в 29.11.2026
function show_date($date)
{
    if ($date == null) {
        return '—';
    }
    return date('d.m.Y', strtotime($date));
}

// Сообщение, которое покажется на следующей странице
function set_message($text, $type = 'success')
{
    $_SESSION['message'] = $text;
    $_SESSION['message_type'] = $type;
}

function show_message()
{
    if (isset($_SESSION['message'])) {
        echo '<div class="alert alert-' . $_SESSION['message_type'] . '">' . h($_SESSION['message']) . '</div>';
        unset($_SESSION['message'], $_SESSION['message_type']);
    }
}

// Пункт бокового меню. Пункт текущей страницы подсвечивается.
function menu_link($file, $icon, $title)
{
    $class = 'menu-link';
    if (basename($_SERVER['PHP_SELF']) == $file) {
        $class = 'menu-link active';
    }
    return '<a class="' . $class . '" href="' . $file . '"><i class="bi ' . $icon . '"></i> ' . h($title) . '</a>';
}

// Инициалы для кружка-аватара: «Иванов Пётр» -> «ИП»
function initials($full_name)
{
    $parts = explode(' ', $full_name);
    $result = mb_substr($parts[0], 0, 1);
    if (isset($parts[1])) {
        $result .= mb_substr($parts[1], 0, 1);
    }
    return mb_strtoupper($result);
}

// Цветная плашка. $colors — какой цвет у какого значения.
function badge($text, $colors)
{
    $color = $colors[$text] ?? 'gray';
    return '<span class="badge-soft ' . $color . '">' . h($text) . '</span>';
}

function role_badge($role)
{
    return badge($role, [
        'администратор' => 'red',
        'директор'      => 'purple',
        'смотритель'    => 'green',
        'ветеринар'     => 'blue',
    ]);
}

function health_badge($health)
{
    return badge($health, [
        'здоров'               => 'green',
        'требует наблюдения'   => 'yellow',
        'болен'                => 'red',
    ]);
}

function type_badge($type)
{
    return badge($type, [
        'открытый' => 'green',
        'закрытый' => 'orange',
        'аквариум' => 'blue',
    ]);
}

function reason_badge($reason)
{
    return badge($reason, [
        'поступление'    => 'green',
        'карантин'       => 'red',
        'ремонт вольера' => 'orange',
        'разведение'     => 'purple',
        'возврат'        => 'blue',
    ]);
}

// Значок по классу животного
function class_emoji($class)
{
    $emoji = [
        'Млекопитающие' => '🐾',
        'Птицы'         => '🪶',
        'Рептилии'      => '🦎',
        'Земноводные'   => '🐸',
        'Рыбы'          => '🐟',
    ];
    return $emoji[$class] ?? '🐾';
}

// Значок конкретного вида (для страниц посетителей).
// Если вида нет в списке — значок по классу.
function animal_emoji($species, $class)
{
    $emoji = [
        'Амурский тигр'      => '🐅',
        'Африканский лев'    => '🦁',
        'Бурый медведь'      => '🐻',
        'Жираф'              => '🦒',
        'Зебра'              => '🦓',
        'Пингвин Гумбольдта' => '🐧',
        'Королевский питон'  => '🐍',
        'Нильский крокодил'  => '🐊',
        'Рыба-клоун'         => '🐠',
        'Скат-хвостокол'     => '🐟',
        'Капуцин'            => '🐒',
        'Розовый фламинго'   => '🦩',
    ];
    return $emoji[$species] ?? class_emoji($class);
}

// Возраст словами: «3 года», «5 лет»
function age_text($birth_date)
{
    if ($birth_date == null) {
        return 'неизвестен';
    }
    $years = (new DateTime($birth_date))->diff(new DateTime())->y;

    if ($years == 0) {
        return 'меньше года';
    }
    $word = 'лет';
    if ($years % 10 == 1 && $years % 100 != 11) {
        $word = 'год';
    } elseif ($years % 10 >= 2 && $years % 10 <= 4 && ($years % 100 < 10 || $years % 100 >= 20)) {
        $word = 'года';
    }
    return $years . ' ' . $word;
}

// Понятный текст ошибки MySQL для пользователя
function db_error_text($e)
{
    $code = $e->errorInfo[1] ?? 0;

    if ($code == 1644) {                        // ошибка из нашего триггера / процедуры (SIGNAL)
        return $e->errorInfo[2];
    }
    if ($code == 1451) {
        return 'Нельзя удалить: с этой записью связаны другие данные.';
    }
    if ($code == 1062) {
        return 'Такая запись уже существует (повтор уникального значения).';
    }
    if ($code == 3819) {
        return 'Данные не прошли проверку в базе (ограничение CHECK).';
    }
    if ($code == 1142 || $code == 1143 || $code == 1370) {
        return 'Недостаточно прав для этого действия.';
    }
    return 'Ошибка базы данных: ' . $e->getMessage();
}


// ---------- Сортировка таблиц ----------

// Ссылка в заголовке столбца: клик сортирует по нему, второй клик — в обратную сторону
function sort_link($field, $title)
{
    $sort = $_GET['sort'] ?? '';
    $dir  = $_GET['dir'] ?? 'asc';

    $new_dir = 'asc';
    $arrow = '';
    if ($sort == $field) {
        if ($dir == 'asc') {
            $new_dir = 'desc';
            $arrow = ' ▲';
        } else {
            $arrow = ' ▼';
        }
    }

    $params = $_GET;
    $params['sort'] = $field;
    $params['dir'] = $new_dir;

    return '<a class="text-decoration-none" href="?' . h(http_build_query($params)) . '">' . h($title) . $arrow . '</a>';
}

// Часть запроса ORDER BY. В SQL попадает только столбец из списка $allowed,
// поэтому подставить через адресную строку что-то своё нельзя.
function order_by($allowed, $default)
{
    $sort = $_GET['sort'] ?? '';
    $dir = 'ASC';
    if (($_GET['dir'] ?? '') == 'desc') {
        $dir = 'DESC';
    }

    if (isset($allowed[$sort])) {
        return ' ORDER BY ' . $allowed[$sort] . ' ' . $dir;
    }
    return ' ORDER BY ' . $default;
}


// ---------- Проверка ввода ----------

// Правильная ли дата в формате ГГГГ-ММ-ДД
function is_valid_date($date)
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') == $date;
}
