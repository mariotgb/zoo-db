<?php
require_once 'functions.php';

// Уже вошёл — сразу на главную
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$login = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login == '' || $password == '') {
        $error = 'Введите логин и пароль';
    } else {
        // На этом шаге подключаемся специальной учётной записью,
        // которая умеет только читать логины и писать в журнал
        $pdo = connect_db('вход');

        // Защита от подбора пароля: не больше 5 ошибок за 10 минут
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM audit_log
                               WHERE login = ? AND action = 'ошибка входа'
                                 AND created_at > NOW() - INTERVAL 10 MINUTE");
        $stmt->execute([$login]);
        $fails = $stmt->fetchColumn();

        $stmt = $pdo->prepare('SELECT id, full_name, position, login, password_hash, is_active
                               FROM employees WHERE login = ?');
        $stmt->execute([$login]);
        $user = $stmt->fetch();

        if ($fails >= 5) {
            $error = 'Слишком много неудачных попыток. Подождите 10 минут.';
        }
        // password_verify сравнивает пароль с bcrypt-хешем из базы
        elseif ($user && $user['is_active'] && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);   // новый id сессии после входа
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['position'];
            $_SESSION['login']     = $user['login'];

            write_log($pdo, 'вход');
            header('Location: index.php');
            exit;
        }

        else {
            // Неудачную попытку тоже записываем в журнал
            $_SESSION['login'] = $login;
            write_log($pdo, 'ошибка входа', null, null, 'Неверный логин или пароль, либо пользователь заблокирован');
            unset($_SESSION['login']);

            $error = 'Неверный логин или пароль';
        }
    }
}

$title = 'Вход';
include 'header.php';
?>

<div class="login-page">
    <!-- Смайлики «парят» по очереди -->
    <div class="login-emoji">
        <span class="float">🦒</span><span class="float">🐘</span><span class="float">🦓</span><span class="float">🐧</span><span class="float">🐊</span><span class="float">🦩</span>
    </div>
    <h1>Зоопарк</h1>
    <p class="login-sub">Учёт животных, вольеров и осмотров</p>

    <div class="login-box">
        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-1"></i> <?= h($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="mb-3">
                <label class="form-label">Логин</label>
                <input type="text" name="login" class="form-control" value="<?= h($login) ?>" required autofocus>
            </div>
            <div class="mb-4">
                <label class="form-label">Пароль</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button class="btn btn-success w-100 py-2">Войти</button>
        </form>
    </div>

    <a href="zoo.php" class="more-link">Посмотреть животных без входа ›</a>
</div>

<?php include 'footer.php'; ?>
