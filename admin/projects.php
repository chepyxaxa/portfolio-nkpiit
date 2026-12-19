
<?php

require_once __DIR__ . '/../backend/config/admin_check.php';
require_once __DIR__ . '/../backend/config/database.php';

$database = new Database();
$db = $database->connect();

$stmt = $db->query("
    SELECT
        p.id,
        p.title,
        p.description,
        p.status,
        p.rejection_reason,
        p.created_at,
        u.first_name,
        u.last_name,
        u.email
    FROM projects p
    JOIN users u ON u.id = p.author_id
    WHERE p.status = 'pending'
        AND p.is_edited = 0
    ORDER BY p.created_at ASC, p.id ASC
");

$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Модерация проектов</title>

    <link rel="stylesheet" href="/frontend/assets/css/style.css">
</head>

<body class="admin-body">

    <?php require_once __DIR__ . '/../frontend/partials/header.php'; ?>

    <main class="admin-page">

        <div class="admin-heading">
            <span class="admin-overline">УПРАВЛЕНИЕ ПУБЛИКАЦИЯМИ</span>


            <a href="/admin/index.php" class="admin-back-link">
                <span>←</span>
                Назад в админ-панель
            </a>
        </div>

        <section class="admin-section">

            <div class="admin-section-heading">
                <h2>Ожидают проверки</h2>

                <span class="admin-section-count">
                    <?= count($projects) ?>
                </span>
            </div>

            <?php if (empty($projects)): ?>

                <div class="admin-empty">
                    <h3>Пока всё спокойно</h3>

                    <p>
                        Нет проектов, ожидающих модерации.
                    </p>
                </div>

            <?php else: ?>

                <div class="admin-project-list">

                    <?php foreach ($projects as $project): ?>

                        <article class="admin-project-card">

                            <div class="admin-project-top">

                                <div class="admin-project-info">

                                    <span class="admin-project-label">
                                        ПРОЕКТ №<?= (int) $project['id'] ?>
                                    </span>

                                    <h3 class="admin-project-title">
                                        <?= htmlspecialchars(
                                            $project['title'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </h3>

                                </div>

                                <span class="admin-project-status">
                                    На проверке
                                </span>

                            </div>

                            <p class="admin-project-description">
                                <?= nl2br(htmlspecialchars(
                                    $project['description'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                )) ?>
                            </p>

                            <div class="admin-project-details">

                                <div class="admin-project-detail">
                                    <span>АВТОР</span>

                                    <p>
                                        <?= htmlspecialchars(
                                            $project['first_name'] . ' ' . $project['last_name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </p>
                                </div>

                                <div class="admin-project-detail">
                                    <span>ПОЧТА</span>

                                    <p>
                                        <?= htmlspecialchars(
                                            $project['email'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </p>
                                </div>

                                <div class="admin-project-detail">
                                    <span>ДАТА СОЗДАНИЯ</span>

                                    <p>
                                        <?= htmlspecialchars(
                                            $project['created_at'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </p>
                                </div>

                            </div>

                            <div class="admin-project-bottom">

                                <a
                                    href="/admin/view.php?type=project&id=<?= (int) $project['id'] ?>"
                                    class="admin-project-link"
                                >
                                    Открыть проект и проверить
                                    <span>→</span>
                                </a>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

    </main>

    <?php require_once __DIR__ . '/../frontend/partials/footer.php'; ?>

</body>
</html>
