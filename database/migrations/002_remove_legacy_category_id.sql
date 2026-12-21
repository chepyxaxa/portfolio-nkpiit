
-- Временно отключаем проверку внешних ключей
PRAGMA foreign_keys = OFF;

BEGIN TRANSACTION;

-- =========================================
-- 1. Пересоздаём таблицу projects
-- =========================================

CREATE TABLE projects_new (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    author_id INTEGER NOT NULL,
    title TEXT NOT NULL,
    description TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'pending'
        CHECK (status IN ('pending', 'published', 'rejected')),
    rejection_reason TEXT,
    moderated_by INTEGER,
    moderated_at TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_edited INTEGER NOT NULL DEFAULT 0,

    FOREIGN KEY (author_id) REFERENCES users(id),
    FOREIGN KEY (moderated_by) REFERENCES users(id)
);

INSERT INTO projects_new (
    id,
    author_id,
    title,
    description,
    status,
    rejection_reason,
    moderated_by,
    moderated_at,
    created_at,
    updated_at,
    is_edited
)
SELECT
    id,
    author_id,
    title,
    description,
    status,
    rejection_reason,
    moderated_by,
    moderated_at,
    created_at,
    updated_at,
    is_edited
FROM projects;

DROP TABLE projects;

ALTER TABLE projects_new RENAME TO projects;


-- =========================================
-- 2. Пересоздаём таблицу team_posts
-- =========================================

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
    is_edited INTEGER NOT NULL DEFAULT 0,

    FOREIGN KEY (author_id) REFERENCES users(id),
    FOREIGN KEY (moderated_by) REFERENCES users(id)
);

INSERT INTO team_posts_new (
    id,
    author_id,
    title,
    description,
    planned_result,
    needed_people,
    status,
    rejection_reason,
    moderated_by,
    moderated_at,
    created_at,
    updated_at,
    is_edited
)
SELECT
    id,
    author_id,
    title,
    description,
    planned_result,
    needed_people,
    status,
    rejection_reason,
    moderated_by,
    moderated_at,
    created_at,
    updated_at,
    is_edited
FROM team_posts;

DROP TABLE team_posts;

ALTER TABLE team_posts_new RENAME TO team_posts;


-- Завершаем изменения
COMMIT;

-- Возвращаем проверку внешних ключей
PRAGMA foreign_keys = ON;
