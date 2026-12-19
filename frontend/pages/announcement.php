
<?php

require_once __DIR__ . '/../../backend/config/auth_check.php';
require_once __DIR__ . '/../../backend/config/database.php';

$database = new Database();
$db = $database->connect();

// Создаём CSRF-токен для администратора
if (($_SESSION['user_role'] ?? '') === 'admin') {
    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

$announcementId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$announcementId || $announcementId <= 0) {
    header('Location: /frontend/pages/announcements.php');
    exit;
}

// Получаем объявление
$stmt = $db->prepare("
    SELECT
        tp.id,
        tp.author_id,
        tp.title,
        tp.description,
        tp.status,
        tp.rejection_reason,
        tp.created_at
    FROM team_posts tp
    WHERE tp.id = :id
      AND (
          tp.status = 'published'
          OR tp.author_id = :user_id
      )
    LIMIT 1
");

$stmt->execute([
    ':id' => $announcementId,
    ':user_id' => $_SESSION['user_id']
]);

$announcement = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$announcement) {
    http_response_code(404);
    exit('Объявление не найдено или недоступно.');
}

// Получаем категории
$stmt = $db->prepare("
    SELECT c.name
    FROM team_post_categories tpc
    JOIN categories c ON c.id = tpc.category_id
    WHERE tpc.team_post_id = :id
    ORDER BY c.name
");

$stmt->execute([':id' => $announcementId]);
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Получаем создателей
$stmt = $db->prepare("
    SELECT
        u.id,
        u.first_name,
        u.last_name,
        u.specialty
    FROM team_post_creators tpc
    JOIN users u ON u.id = tpc.user_id
    WHERE tpc.team_post_id = :id
    ORDER BY u.first_name, u.last_name
");

$stmt->execute([':id' => $announcementId]);
$creators = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Получаем участников
$stmt = $db->prepare("
    SELECT
        u.id,
        u.first_name,
        u.last_name,
        u.specialty
    FROM team_post_members tpm
    JOIN users u ON u.id = tpm.user_id
    WHERE tpm.team_post_id = :id
    ORDER BY u.first_name, u.last_name
");

$stmt->execute([':id' => $announcementId]);
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Получаем фотографии
$stmt = $db->prepare("
    SELECT image_path, sort_order
    FROM team_post_images
    WHERE team_post_id = :id
    ORDER BY sort_order ASC, id ASC
");

$stmt->execute([':id' => $announcementId]);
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

    <title><?= escape($announcement['title']) ?> — Портфолио НКПиИТ</title>

    <link rel="stylesheet" href="/frontend/assets/css/style.css">
</head>
<body>

    <!-- Верхний градиентный блок -->
    <div class="project-top">

        <?php require_once __DIR__ . '/../partials/header.php'; ?>

        <div class="project-decoration">
            <img
                src="/frontend/assets/images/create.svg"
                alt="Create your own future"
            >
        </div>

    </div>

    <main class="project-page announcement-page">

        <!-- Название -->
        <h1 class="project-title">
            <?= escape($announcement['title']) ?>
        </h1>

        <!-- Причина отклонения -->
        <?php if (
            $announcement['status'] === 'rejected'
            && (int) $announcement['author_id'] === (int) $_SESSION['user_id']
            && !empty($announcement['rejection_reason'])
        ): ?>
            <section class="project-rejection">

                <h2>Публикация не прошла модерацию</h2>

                <p class="project-rejection-label">
                    Причина отклонения:
                </p>

                <p class="project-rejection-text">
                    <?= nl2br(escape($announcement['rejection_reason'])) ?>
                </p>

            </section>
        <?php endif; ?>

        <!-- Описание -->
        <section class="project-description-section">

            <h2 class="project-section-title">
                Описание объявления
            </h2>

            <p class="project-description">
                <?= nl2br(escape($announcement['description'])) ?>
            </p>

        </section>

        <!-- Категории -->
        <section class="project-categories-section">

            <h2 class="project-section-title">
                Категории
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
                    Категории не указаны.
                </p>

            <?php endif; ?>

        </section>

        <!-- Фотографии -->
        <?php if (!empty($images)): ?>

            <section class="project-gallery-section">

                <h2 class="project-section-title">
                    Фотографии объявления
                </h2>

                <div class="project-gallery announcement-gallery">

                    <?php foreach ($images as $image): ?>

                        <div class="project-gallery-item">
                            <img
                                src="/<?= escape(ltrim($image['image_path'], '/')) ?>"
                                alt="Фотография объявления"
                            >
                        </div>

                    <?php endforeach; ?>

                </div>

            </section>

        <?php endif; ?>

        <!-- Создатели -->
        <section class="project-people-section">

            <h2 class="project-section-title">
                Создатели объявления
            </h2>

            <?php if (!empty($creators)): ?>

                <div class="project-people-list">

                    <?php foreach ($creators as $creator): ?>

                        <p class="project-person">

                            <a
                                href="/frontend/pages/user-profile.php?id=<?= (int) $creator['id'] ?>"
                                class="project-person-link"
                            >
                                <?= escape($creator['first_name'] . ' ' . $creator['last_name']) ?>
                            </a>

                            <?php if (!empty($creator['specialty'])): ?>
                                <span class="project-person-specialty">
                                    — <?= escape($creator['specialty']) ?>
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

        </section>

        <!-- Участники -->
        <?php if (!empty($members)): ?>

            <section class="project-people-section">

                <h2 class="project-section-title">
                    Участники объявления
                </h2>

                <div class="project-people-list">

                    <?php foreach ($members as $member): ?>

                        <p class="project-person">

                            <a
                                href="/frontend/pages/user-profile.php?id=<?= (int) $member['id'] ?>"
                                class="project-person-link"
                            >
                                <?= escape($member['first_name'] . ' ' . $member['last_name']) ?>
                            </a>

                            <?php if (!empty($member['specialty'])): ?>
                                <span class="project-person-specialty">
                                    — <?= escape($member['specialty']) ?>
                                </span>
                            <?php endif; ?>

                        </p>

                    <?php endforeach; ?>

                </div>

            </section>

        <?php endif; ?>

        <!-- Кнопки действий -->
        <?php if (
            (int) $announcement['author_id'] === (int) $_SESSION['user_id']
            || ($_SESSION['user_role'] ?? '') === 'admin'
        ): ?>

            <div class="project-actions project-bottom-actions">

                <!-- Редактирование доступно только автору -->
                <?php if (
                    (int) $announcement['author_id'] === (int) $_SESSION['user_id']
                ): ?>

                    <a
                        href="/frontend/pages/edit-announcement.php?id=<?= (int) $announcement['id'] ?>"
                        class="project-edit-button"
                    >
                        Редактировать
                    </a>

                <?php endif; ?>

                <!-- Удаление доступно администратору -->
                <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>

                    <form
                        action="/admin/delete.php"
                        method="POST"
                        onsubmit="return confirm('Вы действительно хотите удалить это объявление? Восстановить его будет невозможно.');"
                    >
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= escape($_SESSION['csrf_token']) ?>"
                        >

                        <input type="hidden" name="type" value="announcement">

                        <input
                            type="hidden"
                            name="id"
                            value="<?= (int) $announcement['id'] ?>"
                        >

                        <button
                            type="submit"
                            name="action"
                            value="delete"
                            class="project-delete-button"
                        >
                            Удалить объявление
                        </button>
                    </form>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </main>

    <?php require_once __DIR__ . '/../partials/footer.php'; ?>

</body>
</html>
