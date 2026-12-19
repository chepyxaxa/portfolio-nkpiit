
<?php

require_once __DIR__ . '/../backend/config/admin_check.php';
require_once __DIR__ . '/../backend/config/database.php';

$database = new Database();
$db = $database->connect();

// Количество новых проектов на модерации
$projectsCount = $db->query("
    SELECT COUNT(*)
    FROM projects
    WHERE status = 'pending'
      AND is_edited = 0
")->fetchColumn();

// Количество новых объявлений на модерации
$announcementsCount = $db->query("
    SELECT COUNT(*)
    FROM team_posts
    WHERE status = 'pending'
      AND is_edited = 0
")->fetchColumn();

// Количество изменённых проектов и объявлений
$editedCount = $db->query("
    SELECT
        (SELECT COUNT(*) FROM projects
         WHERE status = 'pending' AND is_edited = 1)
        +
        (SELECT COUNT(*) FROM team_posts
         WHERE status = 'pending' AND is_edited = 1)
")->fetchColumn();

// Количество заблокированных пользователей
$blockedUsersCount = $db->query("
    SELECT COUNT(*)
    FROM users
    WHERE is_blocked = 1
      AND role != 'admin'
")->fetchColumn();

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель — Портфолио НКПиИТ</title>
    <link rel="stylesheet" href="/frontend/assets/css/style.css">
</head>
<body class="admin-body">

    <?php require_once __DIR__ . '/../frontend/partials/header.php'; ?>

    <main class="admin-page">

        <div class="admin-heading">
            <div>
                <p class="admin-overline">УПРАВЛЕНИЕ САЙТОМ</p>
                <h1 class="admin-title">Панель администратора</h1>
                <p class="admin-description">
                    Управление публикациями и пользователями
                </p>
            </div>

            <a href="/index.php" class="admin-back-link">
                <span>←</span>
                На главную
            </a>
        </div>

        <section class="admin-section">

            <div class="admin-section-heading">
                <h2>Модерация публикаций</h2>
                <span class="admin-section-line"></span>
            </div>

            <div class="admin-cards">

                <article class="admin-card">
                    <div class="admin-card-top">
                        <span class="admin-card-label">ПУБЛИКАЦИИ</span>
                        <span class="admin-card-number">
                            <?= (int) $projectsCount ?>
                        </span>
                    </div>

                    <h3>Проекты</h3>

                    <a href="/admin/projects.php" class="admin-card-link">
                        Перейти к проектам
                        <span>↗</span>
                    </a>
                </article>

                <article class="admin-card">
                    <div class="admin-card-top">
                        <span class="admin-card-label">ПУБЛИКАЦИИ</span>
                        <span class="admin-card-number">
                            <?= (int) $announcementsCount ?>
                        </span>
                    </div>

                    <h3>Объявления</h3>

                    <a href="/admin/announcements.php" class="admin-card-link">
                        Перейти к объявлениям
                        <span>↗</span>
                    </a>
                </article>

                <article class="admin-card">
                    <div class="admin-card-top">
                        <span class="admin-card-label">ПОВТОРНАЯ ПРОВЕРКА</span>
                        <span class="admin-card-number">
                            <?= (int) $editedCount ?>
                        </span>
                    </div>

                    <h3>Изменённые публикации</h3>


                    <a href="/admin/edited.php" class="admin-card-link">
                        Перейти к публикациям
                        <span>↗</span>
                    </a>
                </article>

            </div>

        </section>

        <section class="admin-section admin-users-section">

            <div class="admin-section-heading">
                <h2>Пользователи</h2>
                <span class="admin-section-line"></span>
            </div>

            <article class="admin-users-card">

                <div class="admin-users-info">
                    <span class="admin-card-label">УПРАВЛЕНИЕ ДОСТУПОМ</span>
                    <h3>Заблокированные пользователи</h3>
                </div>

                <div class="admin-users-action">
                    <span class="admin-users-number">
                        <?= (int) $blockedUsersCount ?>
                    </span>

                    <a href="/admin/blocked-users.php" class="admin-card-link">
                        Перейти к пользователям
                        <span>↗</span>
                    </a>
                </div>

            </article>

        </section>

    </main>

    <?php require_once __DIR__ . '/../frontend/partials/footer.php'; ?>

</body>
</html>
