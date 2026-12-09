<?php
// Настройки подключения к базе данных

$db_host = 'db';      // имя контейнера с MySQL в docker-compose
$db_name = 'zoo';

// Для каждой роли — своя учётная запись MySQL со своими правами
// (см. db/02_roles.sql). 'вход' используется только на странице входа,
// 'гость' — на страницах для посетителей (без входа).
$db_users = [
    'вход'          => ['app_auth',     'auth_pass'],
    'администратор' => ['app_admin',    'admin_pass'],
    'директор'      => ['app_director', 'director_pass'],
    'смотритель'    => ['app_keeper',   'keeper_pass'],
    'ветеринар'     => ['app_vet',      'vet_pass'],
    'гость'         => ['app_guest',    'guest_pass'],
];
