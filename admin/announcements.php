
<?php

require_once __DIR__ . '/../backend/config/admin_check.php';
require_once __DIR__ . '/../backend/config/database.php';

$database = new Database();
$db = $database->connect();

$stmt = $db->query("
    SELECT
        tp.id,
        tp.title,
        tp.description,
        tp.status,
        tp.rejection_reason,
        tp.created_at,
        u.first_name,
        u.last_name,
        u.email
    FROM team_posts tp
    JOIN users u ON u.id = tp.author_id
    WHERE tp.status = 'pending'
        AND tp.is_edited = 0
    ORDER BY tp.created_at ASC, tp.id ASC
");

$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Модерация объявлений — Портфолио НКПиИТ</title>

    <link rel="stylesheet" href="/frontend/assets/css/style.css">
</head>
<body>

    <main class="admin-moderation-page">

        <div class="admin-moderation-header">

            <div class="admin-moderation-heading">
                <p class="admin-moderation-overline">
                    АДМИНИСТРИРОВАНИЕ
                </p>

                <h1 class="admin-moderation-title">
                    Модерация <span>объявлений</span>
                </h1>

                <p class="admin-moderation-subtitle">
                    Публикации, ожидающие проверки и подтверждения.
                </p>
            </div>

            <a href="/admin/index.php" class="admin-moderation-back">
                <span>←</span>
                Назад в админ-панель
            </a>

        </div>

        <div class="admin-moderation-divider"></div>

        <div class="admin-moderation-list-heading">
            <h2>Очередь модерации</h2>

            <span class="admin-moderation-count">
                <?= count($announcements) ?>
            </span>
        </div>

        <?php if (empty($announcements)): ?>

            <div class="admin-moderation-empty">

                <div class="admin-moderation-empty-icon">
                    ✓
                </div>

                <h2>Всё проверено!</h2>

                <p>
                    Нет объявлений, ожидающих модерации.
                </p>

            </div>

        <?php else: ?>

            <div class="admin-moderation-list">

                <?php foreach ($announcements as $announcement): ?>

                    <article class="admin-announcement-card">

                        <div class="admin-announcement-card-top">

                            <span class="admin-announcement-status">
                                Ожидает модерации
                            </span>

                            <span class="admin-announcement-date">
                                <?= htmlspecialchars($announcement['created_at'], ENT_QUOTES, 'UTF-8') ?>
                            </span>

                        </div>

                        <h2 class="admin-announcement-title">
                            <?= htmlspecialchars($announcement['title'], ENT_QUOTES, 'UTF-8') ?>
                        </h2>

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
                                href="/admin/view.php?type=announcement&id=<?= (int) $announcement['id'] ?>"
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

    </main>

</body>
</html>
