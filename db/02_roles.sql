-- =====================================================================
--  Файл 2: роли и права доступа MySQL
-- =====================================================================
--  Сайт подключается к базе НЕ одним всемогущим пользователем, а
--  отдельной учётной записью под каждую роль. Даже если в коде сайта
--  будет ошибка, смотритель физически не сможет удалить животное:
--  MySQL просто не даст прав.
--
--  Пароли ниже — тестовые, для учебного стенда в Docker.
-- =====================================================================
SET NAMES utf8mb4;   -- файл в кодировке UTF-8, иначе русский текст испортится
USE zoo;

CREATE ROLE IF NOT EXISTS role_admin, role_director, role_keeper, role_vet, role_guest;

-- ---------- Администратор: полный доступ к данным ----------
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON zoo.* TO role_admin;

-- ---------- Директор: только просмотр и отчёты ----------
GRANT SELECT ON zoo.species            TO role_director;
GRANT SELECT ON zoo.enclosures         TO role_director;
GRANT SELECT ON zoo.animals            TO role_director;
GRANT SELECT ON zoo.movements          TO role_director;
GRANT SELECT ON zoo.vet_exams          TO role_director;
GRANT SELECT ON zoo.audit_log          TO role_director;
GRANT SELECT ON zoo.v_current_placement TO role_director;
GRANT SELECT ON zoo.v_movement_history  TO role_director;
GRANT SELECT ON zoo.v_exam_schedule     TO role_director;
-- права на отдельные СТОЛБЦЫ: хеши паролей директору не видны
GRANT SELECT (id, full_name, position, enclosure_id, login, is_active)
      ON zoo.employees TO role_director;

-- ---------- Смотритель: просмотр + правка графика кормления ----------
GRANT SELECT ON zoo.species            TO role_keeper;
GRANT SELECT ON zoo.enclosures         TO role_keeper;
GRANT SELECT ON zoo.animals            TO role_keeper;
GRANT SELECT ON zoo.movements          TO role_keeper;
GRANT SELECT ON zoo.v_current_placement TO role_keeper;
GRANT SELECT ON zoo.v_movement_history  TO role_keeper;
GRANT SELECT ON zoo.v_exam_schedule     TO role_keeper;
GRANT SELECT ON zoo.vet_exams          TO role_keeper;
GRANT UPDATE (feeding_schedule) ON zoo.enclosures TO role_keeper;
GRANT SELECT (id, full_name, position, enclosure_id, is_active) ON zoo.employees TO role_keeper;

-- ---------- Ветеринар: осмотры + перевод на карантин ----------
GRANT SELECT ON zoo.species            TO role_vet;
GRANT SELECT ON zoo.enclosures         TO role_vet;
GRANT SELECT ON zoo.animals            TO role_vet;
GRANT SELECT ON zoo.movements          TO role_vet;
GRANT SELECT ON zoo.v_current_placement TO role_vet;
GRANT SELECT ON zoo.v_movement_history  TO role_vet;
GRANT SELECT ON zoo.v_exam_schedule     TO role_vet;
GRANT SELECT, INSERT, UPDATE ON zoo.vet_exams TO role_vet;
GRANT EXECUTE ON PROCEDURE zoo.move_animal TO role_vet;   -- напрямую в movements писать не может
GRANT SELECT (id, full_name, position, enclosure_id, is_active) ON zoo.employees TO role_vet;

-- ---------- Гость (посетитель сайта без входа): только витрина ----------
-- Ни одной таблицы, только одно представление. Таблицы, на которых
-- оно построено, гость сам прочитать не может.
GRANT SELECT ON zoo.v_public_animals TO role_guest;

-- ---------- Журнал пишут все ----------
GRANT INSERT ON zoo.audit_log TO role_director, role_keeper, role_vet;

-- =====================================================================
--  Учётные записи, которыми подключается сайт
-- =====================================================================
-- app_auth нужен только на этапе входа: проверить логин/пароль и
-- записать в журнал. Больше он ничего не умеет.
CREATE USER IF NOT EXISTS 'app_auth'@'%' IDENTIFIED BY 'auth_pass';
GRANT SELECT (id, full_name, position, login, password_hash, is_active)
      ON zoo.employees TO 'app_auth'@'%';
GRANT INSERT ON zoo.audit_log TO 'app_auth'@'%';
-- чтобы посчитать неудачные попытки входа (защита от подбора пароля)
GRANT SELECT (login, action, created_at) ON zoo.audit_log TO 'app_auth'@'%';

CREATE USER IF NOT EXISTS 'app_admin'@'%'    IDENTIFIED BY 'admin_pass';
CREATE USER IF NOT EXISTS 'app_director'@'%' IDENTIFIED BY 'director_pass';
CREATE USER IF NOT EXISTS 'app_keeper'@'%'   IDENTIFIED BY 'keeper_pass';
CREATE USER IF NOT EXISTS 'app_vet'@'%'      IDENTIFIED BY 'vet_pass';
CREATE USER IF NOT EXISTS 'app_guest'@'%'    IDENTIFIED BY 'guest_pass';

GRANT role_admin    TO 'app_admin'@'%';
GRANT role_director TO 'app_director'@'%';
GRANT role_keeper   TO 'app_keeper'@'%';
GRANT role_vet      TO 'app_vet'@'%';
GRANT role_guest    TO 'app_guest'@'%';

-- роль включается автоматически при подключении
SET DEFAULT ROLE role_admin    TO 'app_admin'@'%';
SET DEFAULT ROLE role_director TO 'app_director'@'%';
SET DEFAULT ROLE role_keeper   TO 'app_keeper'@'%';
SET DEFAULT ROLE role_vet      TO 'app_vet'@'%';
SET DEFAULT ROLE role_guest    TO 'app_guest'@'%';

FLUSH PRIVILEGES;
