<?php
require_once 'functions.php';

if (isset($_SESSION['user_id'])) {
    write_log(get_db(), 'выход');
}

session_destroy();
header('Location: login.php');
exit;
