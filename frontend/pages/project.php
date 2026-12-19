<?php

require_once __DIR__ . '/../../backend/config/auth_check.php';
require_once __DIR__ . '/../../backend/config/database.php';

$database = new Database();
$db = $database->connect();

// Создаём CSRF-токен для всех авторизованных пользователей
$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

// Получаем ID проекта
$projectId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$projectId || $projectId <= 0) {
    header('Location: /index.php');
    exit;
}

// Получаем информацию о проекте
$stmt = $db->prepare("
    SELECT
        p.id,
        p.author_id,
        p.title,
        p.description,
        p.status,
        p.rejection_reason,
        p.created_at
    FROM projects p
    WHERE p.id = :id
      AND (
          p.status = 'published'
          OR p.author_id = :user_id
      )
    LIMIT 1
");

$stmt->execute([
    ':id' => $projectId,
    ':user_id' => $_SESSION['user_id']
]);

$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    http_response_code(404);
    exit('Проект не найден или недоступен.');
}

// Проверяем права текущего пользователя
$isOwner = (int) $project['author_id'] === (int) $_SESSION['user_id'];
$isAdmin = ($_SESSION['user_role'] ?? '') === 'admin';
$canDelete = $isOwner || $isAdmin;

// Получаем категории
$stmt = $db->prepare("
    SELECT c.name
    FROM project_categories pc
    JOIN categories c ON c.id = pc.category_id
    WHERE pc.project_id = :project_id
    ORDER BY c.name
");

$stmt->execute([':project_id' => $projectId]);
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Получаем создателей
$stmt = $db->prepare("
    SELECT
        u.id,
        u.first_name,
        u.last_name,
        u.specialty
    FROM project_creators pc
    JOIN users u ON u.id = pc.user_id
    WHERE pc.project_id = :project_id
    ORDER BY u.first_name, u.last_name
");

$stmt->execute([':project_id' => $projectId]);
$creators = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Получаем участников
$stmt = $db->prepare("
    SELECT
        u.id,
        u.first_name,
        u.last_name,
        u.specialty,
        pm.project_role
    FROM project_members pm
    JOIN users u ON u.id = pm.user_id
    WHERE pm.project_id = :project_id
    ORDER BY u.first_name, u.last_name
");

$stmt->execute([':project_id' => $projectId]);
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Получаем фотографии
$stmt = $db->prepare("
    SELECT image_path, sort_order
    FROM project_images
    WHERE project_id = :project_id
    ORDER BY sort_order ASC
");

$stmt->execute([':project_id' => $projectId]);
$images = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Безопасный вывод текста
function escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= escape($project['title']) ?> — Портфолио НКПиИТ</title>

    <link rel="stylesheet" href="/frontend/assets/css/style.css">
</head>

<body>

    <div class="project-top">

        <?php require_once __DIR__ . '/../partials/header.php'; ?>

        <div class="project-decoration">
            <img
                src="/frontend/assets/images/create.svg"
                alt="Create your own future"
            >
        </div>

    </div>

    <main class="project-page">

        <h1 class="project-title">
            <?= escape($project['title']) ?>
        </h1>

        <?php if (
            $project['status'] === 'rejected'
            && $isOwner
            && !empty($project['rejection_reason'])
        ): ?>

            <section class="project-rejection">

                <h2>Публикация не прошла модерацию</h2>

                <p class="project-rejection-label">
                    Причина отклонения:
                </p>

                <p class="project-rejection-text">
                    <?= nl2br(escape($project['rejection_reason'])) ?>
                </p>

            </section>

        <?php endif; ?>

        <section class="project-description-section">

            <h2 class="project-section-title">
                Описание проекта
            </h2>

            <p class="project-description">
                <?= nl2br(escape($project['description'])) ?>
            </p>

        </section>

        <section class="project-categories-section">

            <h2 class="project-section-title">
                Направление
            </h2>

            <?php if (!empty($categories)): ?>

                <div class="project-categories">

                    <?php foreach ($categories as $category): ?>

                        <span class="project-category">
                            <?= escape($category) ?>
                        </span>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <p class="project-empty-text">
                    Направления не указаны.
                </p>

            <?php endif; ?>

        </section>

        <?php if (!empty($images)): ?>

            <section class="project-gallery-section">

                <h2 class="project-section-title">
                    Фотографии проекта
                </h2>

                <div class="project-gallery">

                    <?php foreach ($images as $image): ?>

                        <div class="project-gallery-item">

                            <img
                                src="/<?= escape(ltrim($image['image_path'], '/')) ?>"
                                alt="Фотография проекта"
                                class="gallery-image"
                                onclick="openImageViewer(this)"
                            >

                        </div>

                    <?php endforeach; ?>

                </div>

            </section>

        <?php endif; ?>

        <section class="project-people-section">

            <h2 class="project-section-title">
                Кто участвовал в проекте?
            </h2>

            <?php if (!empty($creators)): ?>

                <div class="project-people-list">

                    <?php foreach ($creators as $creator): ?>

                        <p class="project-person">

                            <span class="project-person-role">
                                Создатель:
                            </span>

                            <a
                                href="/frontend/pages/user-profile.php?id=<?= (int) $creator['id'] ?>"
                                class="project-person-link"
                            >
                                <?= escape($creator['first_name'] . ' ' . $creator['last_name']) ?>
                            </a>

                            <?php if (!empty($creator['specialty'])): ?>

                                <span class="project-person-specialty">
                                    (<?= escape($creator['specialty']) ?>)
                                </span>

                            <?php endif; ?>

                        </p>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <p class="project-empty-text">
                    Создатели не указаны.
                </p>

            <?php endif; ?>

            <?php if (!empty($members)): ?>

                <div class="project-people-list">

                    <?php foreach ($members as $member): ?>

                        <p class="project-person">

                            <span class="project-person-role">
                                <?= escape($member['project_role']) ?>:
                            </span>

                            <a
                                href="/frontend/pages/user-profile.php?id=<?= (int) $member['id'] ?>"
                                class="project-person-link"
                            >
                                <?= escape($member['first_name'] . ' ' . $member['last_name']) ?>
                            </a>

                            <?php if (!empty($member['specialty'])): ?>

                                <span class="project-person-specialty">
                                    (<?= escape($member['specialty']) ?>)
                                </span>

                            <?php endif; ?>

                        </p>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </section>

        <?php if ($isOwner || $isAdmin): ?>

            <div class="project-actions project-bottom-actions">

                <?php if ($isOwner): ?>

                    <a
                        href="/frontend/pages/edit-project.php?id=<?= (int) $project['id'] ?>"
                        class="project-edit-button"
                    >
                        Редактировать
                    </a>

                <?php endif; ?>

                <?php if ($canDelete): ?>

                    <form
                        action="/admin/delete.php"
                        method="POST"
                        onsubmit="return confirm('Вы действительно хотите удалить этот проект? Восстановить его будет невозможно.');"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= escape($_SESSION['csrf_token']) ?>"
                        >

                        <input
                            type="hidden"
                            name="type"
                            value="project"
                        >

                        <input
                            type="hidden"
                            name="id"
                            value="<?= (int) $project['id'] ?>"
                        >

                        <button
                            type="submit"
                            name="action"
                            value="delete"
                            class="project-delete-button"
                        >
                            Удалить проект
                        </button>

                    </form>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </main>

    <div
        class="image-viewer"
        id="image-viewer"
        onclick="closeImageViewer(event)"
    >

        <button
            type="button"
            class="image-viewer-close"
            onclick="closeImageViewer()"
            aria-label="Закрыть"
        >
            &times;
        </button>

        <button
            type="button"
            class="image-viewer-arrow image-viewer-prev"
            onclick="changeViewerImage(-1, event)"
            aria-label="Предыдущее фото"
        >
            &#10094;
        </button>

        <img
            src=""
            alt="Увеличенная фотография"
            id="image-viewer-picture"
        >

        <button
            type="button"
            class="image-viewer-arrow image-viewer-next"
            onclick="changeViewerImage(1, event)"
            aria-label="Следующее фото"
        >
            &#10095;
        </button>

    </div>

    <script src="/frontend/assets/js/image-viewer.js"></script>

</body>
</html>