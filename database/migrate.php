
<?php

require_once __DIR__ . '/../backend/config/database.php';

$database = new Database();
$db = $database->connect();

try {
    $db->beginTransaction();

    // ========================================
    // 1. УБИРАЕМ direction_id ИЗ projects
    // ========================================

    $columns = $db->query("PRAGMA table_info(projects)")
        ->fetchAll(PDO::FETCH_ASSOC);

    $hasDirectionId = false;

    foreach ($columns as $column) {
        if ($column['name'] === 'direction_id') {
            $hasDirectionId = true;
            break;
        }
    }

    if ($hasDirectionId) {

        $db->exec("
            CREATE TABLE projects_new (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                author_id INTEGER NOT NULL,
                category_id INTEGER NOT NULL,
                title TEXT NOT NULL,
                description TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT 'pending'
                    CHECK (status IN ('pending', 'published', 'rejected')),
                rejection_reason TEXT,
                moderated_by INTEGER,
                moderated_at TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

                FOREIGN KEY (author_id) REFERENCES users(id),
                FOREIGN KEY (category_id) REFERENCES categories(id),
                FOREIGN KEY (moderated_by) REFERENCES users(id)
            )
        ");

        $db->exec("
            INSERT INTO projects_new (
                id,
                author_id,
                category_id,
                title,
                description,
                status,
                rejection_reason,
                moderated_by,
                moderated_at,
                created_at,
                updated_at
            )
            SELECT
                id,
                author_id,
                category_id,
                title,
                description,
                status,
                rejection_reason,
                moderated_by,
                moderated_at,
                created_at,
                updated_at
            FROM projects
        ");

        $db->exec("DROP TABLE projects");

        $db->exec("
            ALTER TABLE projects_new
            RENAME TO projects
        ");
    }

    // ========================================
    // 2. УБИРАЕМ direction_id ИЗ team_posts
    // ========================================

    $columns = $db->query("PRAGMA table_info(team_posts)")
        ->fetchAll(PDO::FETCH_ASSOC);

    $hasDirectionId = false;

    foreach ($columns as $column) {
        if ($column['name'] === 'direction_id') {
            $hasDirectionId = true;
            break;
        }
    }

    if ($hasDirectionId) {

        $db->exec("
            CREATE TABLE team_posts_new (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                author_id INTEGER NOT NULL,
                title TEXT NOT NULL,
                description TEXT NOT NULL,
                planned_result TEXT,
                needed_people TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT 'pending'
                    CHECK (status IN ('pending', 'published', 'rejected')),
                rejection_reason TEXT,
                moderated_by INTEGER,
                moderated_at TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

                FOREIGN KEY (author_id) REFERENCES users(id),
                FOREIGN KEY (moderated_by) REFERENCES users(id)
            )
        ");

        $db->exec("DROP TABLE team_posts");

        $db->exec("
            ALTER TABLE team_posts_new
            RENAME TO team_posts
        ");
    }

    // ========================================
    // 3. ЗАВЕРШАЕМ МИГРАЦИЮ
    // ========================================

    $db->commit();

    echo '<h2>Структура базы данных успешно обновлена!</h2>';

} catch (Throwable $e) {

    if ($db->inTransaction()) {
        $db->rollBack();
    }

    echo '<h2>Ошибка при обновлении базы данных</h2>';
    echo '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
}
