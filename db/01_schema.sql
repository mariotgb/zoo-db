-- =====================================================================
--  База данных зоопарка (курсовая работа, СУБД MySQL 8)
--  Файл 1: структура — таблицы, представления, процедура, триггеры
-- =====================================================================
--  Все таблицы на движке InnoDB: он поддерживает транзакции и внешние
--  ключи, а после сбоя восстанавливает данные по журналу (redo log).
-- =====================================================================
SET NAMES utf8mb4;   -- файл в кодировке UTF-8, иначе русский текст испортится

CREATE DATABASE IF NOT EXISTS zoo
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE zoo;

-- ---------------------------------------------------------------------
-- 1. Виды животных
-- ---------------------------------------------------------------------
CREATE TABLE species (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name           VARCHAR(100) NOT NULL UNIQUE,          -- «Амурский тигр»
  animal_class   VARCHAR(50)  NOT NULL,                 -- млекопитающие, птицы...
  diet           TEXT         NOT NULL,                 -- особенности рациона
  conditions     TEXT         NOT NULL,                 -- условия содержания
  enclosure_type ENUM('открытый','закрытый','аквариум') NOT NULL  -- в каком вольере можно держать
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. Вольеры
-- ---------------------------------------------------------------------
CREATE TABLE enclosures (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  number           VARCHAR(10)  NOT NULL UNIQUE,        -- «A-01»
  area             DECIMAL(8,2) NOT NULL,               -- площадь, м²
  type             ENUM('открытый','закрытый','аквариум') NOT NULL,
  feeding_schedule VARCHAR(255) NOT NULL DEFAULT '',    -- «08:00, 14:00, 19:00»
  CONSTRAINT chk_enclosure_area CHECK (area > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. Животные
-- ---------------------------------------------------------------------
CREATE TABLE animals (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(50)  NOT NULL,                   -- кличка
  species_id   INT UNSIGNED NOT NULL,
  sex          ENUM('М','Ж') NOT NULL,
  birth_date   DATE NULL,                               -- может быть неизвестна
  arrival_date DATE NOT NULL,                           -- дата поступления в зоопарк
  CONSTRAINT fk_animal_species FOREIGN KEY (species_id) REFERENCES species(id),
  CONSTRAINT chk_animal_dates CHECK (birth_date IS NULL OR birth_date <= arrival_date)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. История перемещений (размещение животного по вольерам)
--    date_out IS NULL  =>  животное сейчас в этом вольере
-- ---------------------------------------------------------------------
CREATE TABLE movements (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  animal_id    INT UNSIGNED NOT NULL,
  enclosure_id INT UNSIGNED NOT NULL,
  date_in      DATE NOT NULL,
  date_out     DATE NULL,
  reason       ENUM('поступление','карантин','ремонт вольера','разведение','возврат','другое') NOT NULL,
  -- Служебный столбец: 1 у текущей записи, NULL у закрытых.
  -- UNIQUE допускает сколько угодно NULL, поэтому уникальный ключ
  -- (animal_id, is_current) гарантирует: у животного ровно ОДИН текущий вольер.
  is_current   TINYINT AS (IF(date_out IS NULL, 1, NULL)) STORED,
  CONSTRAINT fk_move_animal    FOREIGN KEY (animal_id)    REFERENCES animals(id) ON DELETE CASCADE,
  CONSTRAINT fk_move_enclosure FOREIGN KEY (enclosure_id) REFERENCES enclosures(id),
  CONSTRAINT chk_move_dates CHECK (date_out IS NULL OR date_out >= date_in),
  UNIQUE KEY uq_one_current_place (animal_id, is_current)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. Сотрудники = пользователи сайта
--    position одновременно определяет роль в приложении
-- ---------------------------------------------------------------------
CREATE TABLE employees (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(100) NOT NULL,
  position      ENUM('администратор','директор','смотритель','ветеринар') NOT NULL,
  enclosure_id  INT UNSIGNED NULL,                      -- закреплённый вольер (только смотритель)
  login         VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,                  -- bcrypt, пароль в открытом виде не хранится
  is_active     BOOLEAN      NOT NULL DEFAULT TRUE,     -- уволенного не удаляем, а блокируем
  CONSTRAINT fk_employee_enclosure FOREIGN KEY (enclosure_id) REFERENCES enclosures(id),
  CONSTRAINT chk_only_keeper_has_enclosure
    CHECK (enclosure_id IS NULL OR position = 'смотритель')
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. Ветеринарные осмотры
-- ---------------------------------------------------------------------
CREATE TABLE vet_exams (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  animal_id      INT UNSIGNED NOT NULL,
  vet_id         INT UNSIGNED NOT NULL,
  exam_date      DATE NOT NULL,
  health         ENUM('здоров','требует наблюдения','болен') NOT NULL,
  measures       TEXT NULL,                             -- назначенные мероприятия
  next_exam_date DATE NULL,                             -- когда следующий осмотр
  CONSTRAINT fk_exam_animal FOREIGN KEY (animal_id) REFERENCES animals(id) ON DELETE CASCADE,
  CONSTRAINT fk_exam_vet    FOREIGN KEY (vet_id)    REFERENCES employees(id),
  CONSTRAINT chk_exam_dates CHECK (next_exam_date IS NULL OR next_exam_date > exam_date)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. Журнал действий пользователей (служебная таблица)
-- ---------------------------------------------------------------------
CREATE TABLE audit_log (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  employee_id INT UNSIGNED NULL,
  login       VARCHAR(50)  NOT NULL,                    -- дублируем, чтобы запись жила и после удаления сотрудника
  action      VARCHAR(20)  NOT NULL,                    -- вход, выход, добавление, изменение, удаление
  table_name  VARCHAR(30)  NULL,
  record_id   INT UNSIGNED NULL,
  details     VARCHAR(500) NULL,
  ip          VARCHAR(45)  NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_log_employee FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL,
  INDEX idx_log_time (created_at)
) ENGINE=InnoDB;


-- =====================================================================
--  ПРЕДСТАВЛЕНИЯ (готовые отчёты для администрации)
-- =====================================================================

-- Текущее размещение животных по вольерам
CREATE VIEW v_current_placement AS
SELECT a.id            AS animal_id,
       a.name          AS animal_name,
       s.name          AS species_name,
       e.id            AS enclosure_id,
       e.number        AS enclosure_number,
       e.type          AS enclosure_type,
       m.date_in,
       m.reason,
       DATEDIFF(CURDATE(), m.date_in) AS days_here
FROM movements m
JOIN animals    a ON a.id = m.animal_id
JOIN species    s ON s.id = a.species_id
JOIN enclosures e ON e.id = m.enclosure_id
WHERE m.date_out IS NULL;

-- История перемещений (удобный вид для таблицы на сайте)
CREATE VIEW v_movement_history AS
SELECT m.id, a.id AS animal_id, a.name AS animal_name, s.name AS species_name,
       e.number AS enclosure_number, m.date_in, m.date_out, m.reason
FROM movements m
JOIN animals    a ON a.id = m.animal_id
JOIN species    s ON s.id = a.species_id
JOIN enclosures e ON e.id = m.enclosure_id;

-- График ветеринарных осмотров: последний осмотр каждого животного
-- и дата следующего. overdue = 1, если осмотр просрочен.
CREATE VIEW v_exam_schedule AS
SELECT a.id   AS animal_id,
       a.name AS animal_name,
       s.name AS species_name,
       x.exam_date      AS last_exam_date,
       x.health         AS last_health,
       x.next_exam_date,
       (x.next_exam_date IS NOT NULL AND x.next_exam_date < CURDATE()) AS overdue
FROM animals a
JOIN species s ON s.id = a.species_id
LEFT JOIN vet_exams x
       ON x.id = (SELECT x2.id FROM vet_exams x2
                  WHERE x2.animal_id = a.id
                  ORDER BY x2.exam_date DESC, x2.id DESC
                  LIMIT 1);

-- Витрина для посетителей сайта. Только то, что можно показывать всем:
-- без здоровья, сотрудников и истории. Животные на карантине скрыты.
CREATE VIEW v_public_animals AS
SELECT a.id           AS animal_id,
       a.name         AS animal_name,
       a.sex,
       a.birth_date,
       a.arrival_date,
       s.name         AS species_name,
       s.animal_class,
       s.diet,
       s.conditions,
       e.number       AS enclosure_number,
       e.type         AS enclosure_type
FROM movements m
JOIN animals    a ON a.id = m.animal_id
JOIN species    s ON s.id = a.species_id
JOIN enclosures e ON e.id = m.enclosure_id
WHERE m.date_out IS NULL
  AND m.reason <> 'карантин';


-- =====================================================================
--  ТРИГГЕРЫ И ПРОЦЕДУРА
-- =====================================================================
DELIMITER //

-- Животное можно поместить только в вольер подходящего типа
CREATE TRIGGER trg_movements_bi BEFORE INSERT ON movements
FOR EACH ROW
BEGIN
  DECLARE need_type, have_type VARCHAR(20);
  SELECT s.enclosure_type INTO need_type
    FROM animals a JOIN species s ON s.id = a.species_id
   WHERE a.id = NEW.animal_id;
  SELECT type INTO have_type FROM enclosures WHERE id = NEW.enclosure_id;
  IF need_type <> have_type THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Вольер не подходит для этого вида животных';
  END IF;
END//

CREATE TRIGGER trg_movements_bu BEFORE UPDATE ON movements
FOR EACH ROW
BEGIN
  DECLARE need_type, have_type VARCHAR(20);
  IF NEW.enclosure_id <> OLD.enclosure_id THEN
    SELECT s.enclosure_type INTO need_type
      FROM animals a JOIN species s ON s.id = a.species_id
     WHERE a.id = NEW.animal_id;
    SELECT type INTO have_type FROM enclosures WHERE id = NEW.enclosure_id;
    IF need_type <> have_type THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Вольер не подходит для этого вида животных';
    END IF;
  END IF;
END//

-- Нельзя сменить вид животного, если новый вид не подходит к его текущему вольеру
CREATE TRIGGER trg_animals_bu BEFORE UPDATE ON animals
FOR EACH ROW
BEGIN
  IF NEW.species_id <> OLD.species_id AND EXISTS (
       SELECT 1 FROM movements m
         JOIN enclosures e ON e.id = m.enclosure_id
         JOIN species    s ON s.id = NEW.species_id
        WHERE m.animal_id = NEW.id AND m.date_out IS NULL
          AND e.type <> s.enclosure_type) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Новый вид не подходит к текущему вольеру животного';
  END IF;
END//

-- Нельзя сменить тип вольера, если в нём живут животные, которым нужен другой тип
CREATE TRIGGER trg_enclosures_bu BEFORE UPDATE ON enclosures
FOR EACH ROW
BEGIN
  IF NEW.type <> OLD.type AND EXISTS (
       SELECT 1 FROM movements m
         JOIN animals a ON a.id = m.animal_id
         JOIN species s ON s.id = a.species_id
        WHERE m.enclosure_id = NEW.id AND m.date_out IS NULL
          AND s.enclosure_type <> NEW.type) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'В вольере есть животные, которым нужен другой тип вольера';
  END IF;
END//

-- Нельзя сменить тип вольера у вида, если животные этого вида сейчас в вольерах другого типа
CREATE TRIGGER trg_species_bu BEFORE UPDATE ON species
FOR EACH ROW
BEGIN
  IF NEW.enclosure_type <> OLD.enclosure_type AND EXISTS (
       SELECT 1 FROM movements m
         JOIN animals    a ON a.id = m.animal_id
         JOIN enclosures e ON e.id = m.enclosure_id
        WHERE a.species_id = NEW.id AND m.date_out IS NULL
          AND e.type <> NEW.enclosure_type) THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Животные этого вида сейчас живут в вольерах другого типа';
  END IF;
END//

-- Осмотр может проводить только сотрудник с должностью «ветеринар»
CREATE TRIGGER trg_vet_exams_bi BEFORE INSERT ON vet_exams
FOR EACH ROW
BEGIN
  IF (SELECT position FROM employees WHERE id = NEW.vet_id) <> 'ветеринар' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Осмотр может провести только ветеринар';
  END IF;
END//

CREATE TRIGGER trg_vet_exams_bu BEFORE UPDATE ON vet_exams
FOR EACH ROW
BEGIN
  IF (SELECT position FROM employees WHERE id = NEW.vet_id) <> 'ветеринар' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Осмотр может провести только ветеринар';
  END IF;
END//

-- Перемещение животного в другой вольер.
-- Одной транзакцией: закрываем текущее размещение и открываем новое.
-- SELECT ... FOR UPDATE блокирует строку, поэтому два пользователя,
-- одновременно перемещающие одно животное, не создадут путаницу.
CREATE PROCEDURE move_animal(
  IN p_animal_id    INT UNSIGNED,
  IN p_enclosure_id INT UNSIGNED,
  IN p_date         DATE,
  IN p_reason       VARCHAR(20)
)
SQL SECURITY DEFINER
BEGIN
  DECLARE v_cur_id        INT UNSIGNED DEFAULT NULL;
  DECLARE v_cur_enclosure INT UNSIGNED DEFAULT NULL;
  DECLARE v_cur_date_in   DATE DEFAULT NULL;
  DECLARE v_arrival       DATE DEFAULT NULL;

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;            -- пробрасываем ошибку наверх, в приложение
  END;

  START TRANSACTION;

  SELECT arrival_date INTO v_arrival FROM animals WHERE id = p_animal_id;
  IF v_arrival IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Животное не найдено';
  END IF;
  IF p_date < v_arrival THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Дата перемещения раньше даты поступления';
  END IF;

  SELECT id, enclosure_id, date_in
    INTO v_cur_id, v_cur_enclosure, v_cur_date_in
    FROM movements
   WHERE animal_id = p_animal_id AND date_out IS NULL
   FOR UPDATE;

  IF v_cur_id IS NOT NULL THEN
    IF v_cur_enclosure = p_enclosure_id THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Животное уже находится в этом вольере';
    END IF;
    IF p_date < v_cur_date_in THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Дата перемещения раньше даты текущего заселения';
    END IF;
    UPDATE movements SET date_out = p_date WHERE id = v_cur_id;
  END IF;

  INSERT INTO movements (animal_id, enclosure_id, date_in, reason)
  VALUES (p_animal_id, p_enclosure_id, p_date, p_reason);

  COMMIT;
END//

DELIMITER ;
