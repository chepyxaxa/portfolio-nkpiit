
<?php

require_once __DIR__ . '/../backend/config/database.php';

$database = new Database();
$db = $database->connect();

try {
    $db->beginTransaction();

    // Связи проектов с направлениями
    $db->exec("
        CREATE TABLE IF NOT EXISTS project_directions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            project_id INTEGER NOT NULL,
            direction_id INTEGER NOT NULL,
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
            FOREIGN KEY (direction_id) REFERENCES directions(id),
            UNIQUE (project_id, direction_id)
        )
    ");

    // Связи объявлений с направлениями
    $db->exec("
        CREATE TABLE IF NOT EXISTS team_post_directions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            team_post_id INTEGER NOT NULL,
            direction_id INTEGER NOT NULL,
            FOREIGN KEY (team_post_id) REFERENCES team_posts(id) ON DELETE CASCADE,
            FOREIGN KEY (direction_id) REFERENCES directions(id),
            UNIQUE (team_post_id, direction_id)
        )
    ");

    // Создатели проектов
    $db->exec("
        CREATE TABLE IF NOT EXISTS project_creators (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            project_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE (project_id, user_id)
        )
    ");

    // Создатели объявлений
    $db->exec("
        CREATE TABLE IF NOT EXISTS team_post_creators (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            team_post_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            FOREIGN KEY (team_post_id) REFERENCES team_posts(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE (team_post_id, user_id)
        )
    ");

    // Участники объявлений
    $db->exec("
        CREATE TABLE IF NOT EXISTS team_post_members (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            team_post_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            FOREIGN KEY (team_post_id) REFERENCES team_posts(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE (team_post_id, user_id)
        )
    ");

    // Переносим существующие направления проектов
    $db->exec("
        INSERT OR IGNORE INTO project_directions (project_id, direction_id)
        SELECT id, direction_id
        FROM projects
    ");

    // Переносим существующие направления объявлений
    $db->exec("
        INSERT OR IGNORE INTO team_post_directions (team_post_id, direction_id)
        SELECT id, direction_id
        FROM team_posts
    ");

    // Индексы для быстрого поиска связей
    $db->exec("
        CREATE INDEX IF NOT EXISTS idx_project_directions_direction
        ON project_directions(direction_id)
    ");

    $db->exec("
        CREATE INDEX IF NOT EXISTS idx_team_post_directions_direction
        ON team_post_directions(direction_id)
    ");

    $db->commit();

    echo '<h2>Структура базы данных успешно обновлена!</h2>';
    echo '<p>Новые таблицы созданы, существующие направления перенесены.</p>';

} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }

    echo '<h2>Ошибка при обновлении базы данных</h2>';
    echo '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
}
