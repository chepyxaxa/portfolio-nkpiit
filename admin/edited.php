
<?php

require_once __DIR__ . '/../backend/config/admin_check.php';
require_once __DIR__ . '/../backend/config/database.php';

$database = new Database();
$db = $database->connect();

// Изменённые проекты
$projectsQuery = $db->query("
    SELECT
        p.id,
        p.title,
        p.description,
        p.created_at,
        u.first_name,
        u.last_name,
        u.email
    FROM projects p
    JOIN users u ON u.id = p.author_id
    WHERE p.status = 'pending'
      AND p.is_edited = 1
    ORDER BY p.created_at ASC, p.id ASC
");

$projects = $projectsQuery->fetchAll(PDO::FETCH_ASSOC);

// Изменённые объявления
$announcementsQuery = $db->query("
    SELECT
        tp.id,
        tp.title,
        tp.description,
        tp.created_at,
        u.first_name,
        u.last_name,
        u.email
    FROM team_posts tp
    JOIN users u ON u.id = tp.author_id
    WHERE tp.status = 'pending'
      AND tp.is_edited = 1
    ORDER BY tp.created_at ASC, tp.id ASC
");

$announcements = $announcementsQuery->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Модерация изменений — Портфолио НКПиИТ</title>

    <link rel="stylesheet" href="/frontend/assets/css/style.css">
</head>
<body>

    <main class="admin-moderation-page">

        <!-- Заголовок -->

        <div class="admin-moderation-header">

            <div class="admin-moderation-heading">

                <p class="admin-moderation-overline">
                    АДМИНИСТРИРОВАНИЕ
                </p>

                <h1 class="admin-moderation-title">
                    Модерация <span>изменений</span>
                </h1>

                <p class="admin-moderation-subtitle">
                    Проверка обновлённых проектов и объявлений.
                </p>

            </div>

            <a href="/admin/index.php" class="admin-moderation-back">
                <span>←</span>
                Назад в админ-панель
            </a>

        </div>

        <div class="admin-moderation-divider"></div>

        <!-- Изменённые проекты -->

        <section class="admin-edited-section">

            <div class="admin-moderation-list-heading">

                <h2>Изменённые проекты</h2>

                <span class="admin-moderation-count">
                    <?= count($projects) ?>
                </span>

            </div>

            <?php if (empty($projects)): ?>

                <div class="admin-moderation-empty admin-edited-empty">

                    <div class="admin-moderation-empty-icon">
                        ✓
                    </div>

                    <h2>Нет изменений</h2>

                    <p>
                        Нет проектов, ожидающих повторной модерации.
                    </p>

                </div>

            <?php else: ?>

                <div class="admin-moderation-list">

                    <?php foreach ($projects as $project): ?>

                        <article class="admin-announcement-card">

                            <div class="admin-announcement-card-top">

                                <span class="admin-announcement-status">
                                    Изменено · Ожидает проверки
                                </span>

                                <span class="admin-announcement-date">
                                    <?= htmlspecialchars($project['created_at'], ENT_QUOTES, 'UTF-8') ?>
                                </span>

                            </div>

                            <h3 class="admin-announcement-title">
                                <?= htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8') ?>
                            </h3>

                            <p class="admin-announcement-description">
                                <?= nl2br(htmlspecialchars($project['description'], ENT_QUOTES, 'UTF-8')) ?>
                            </p>

                            <div class="admin-announcement-info">

                                <div class="admin-announcement-info-item">

                                    <span class="admin-announcement-info-label">
                                        Автор
                                    </span>

                                    <span class="admin-announcement-info-value">
                                        <?= htmlspecialchars(
                                            $project['first_name'] . ' ' . $project['last_name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </span>

                                </div>

                                <div class="admin-announcement-info-item">

                                    <span class="admin-announcement-info-label">
                                        Электронная почта
                                    </span>

                                    <span class="admin-announcement-info-value">
                                        <?= htmlspecialchars($project['email'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>

                                </div>

                            </div>

                            <div class="admin-announcement-card-bottom">

                                <span class="admin-announcement-number">
                                    ПРОЕКТ №<?= (int) $project['id'] ?>
                                </span>

                                <a
                                    href="/admin/view.php?type=project&id=<?= (int) $project['id'] ?>&from=edited"
                                    class="admin-announcement-open"
                                >
                                    Открыть проект
                                    <span>→</span>
                                </a>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

        <!-- Изменённые объявления -->

        <section class="admin-edited-section">

            <div class="admin-moderation-list-heading">

                <h2>Изменённые объявления</h2>

                <span class="admin-moderation-count">
                    <?= count($announcements) ?>
                </span>

            </div>

            <?php if (empty($announcements)): ?>

                <div class="admin-moderation-empty admin-edited-empty">

                    <div class="admin-moderation-empty-icon">
                        ✓
                    </div>

                    <h2>Нет изменений</h2>

                    <p>
                        Нет объявлений, ожидающих повторной модерации.
                    </p>

                </div>

            <?php else: ?>

                <div class="admin-moderation-list">

                    <?php foreach ($announcements as $announcement): ?>

                        <article class="admin-announcement-card">

                            <div class="admin-announcement-card-top">

                                <span class="admin-announcement-status">
                                    Изменено · Ожидает проверки
                                </span>

                                <span class="admin-announcement-date">
                                    <?= htmlspecialchars($announcement['created_at'], ENT_QUOTES, 'UTF-8') ?>
                                </span>

                            </div>

                            <h3 class="admin-announcement-title">
                                <?= htmlspecialchars($announcement['title'], ENT_QUOTES, 'UTF-8') ?>
                            </h3>

                            <p class="admin-announcement-description">
                                <?= nl2br(htmlspecialchars($announcement['description'], ENT_QUOTES, 'UTF-8')) ?>
                            </p>

                            <div class="admin-announcement-info">

                                <div class="admin-announcement-info-item">

                                    <span class="admin-announcement-info-label">
                                        Автор
                                    </span>

                                    <span class="admin-announcement-info-value">
                                        <?= htmlspecialchars(
                                            $announcement['first_name'] . ' ' . $announcement['last_name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </span>

                                </div>

                                <div class="admin-announcement-info-item">

                                    <span class="admin-announcement-info-label">
                                        Электронная почта
                                    </span>

                                    <span class="admin-announcement-info-value">
                                        <?= htmlspecialchars($announcement['email'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>

                                </div>

                            </div>

                            <div class="admin-announcement-card-bottom">

                                <span class="admin-announcement-number">
                                    ОБЪЯВЛЕНИЕ №<?= (int) $announcement['id'] ?>
                                </span>

                                <a
                                    href="/admin/view.php?type=announcement&id=<?= (int) $announcement['id'] ?>&from=edited"
                                    class="admin-announcement-open"
                                >
                                    Открыть объявление
                                    <span>→</span>
                                </a>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    </main>

</body>
</html>
