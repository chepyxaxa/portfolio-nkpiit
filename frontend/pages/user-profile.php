
<?php

require_once __DIR__ . '/../../backend/config/auth_check.php';
require_once __DIR__ . '/../../backend/config/database.php';

$userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$userId || $userId <= 0) {
    header('Location: /index.php');
    exit;
}

$database = new Database();
$db = $database->connect();

// Информация о пользователе
$stmt = $db->prepare("
    SELECT
        id,
        first_name,
        last_name,
        specialty,
        skills,
        interests,
        telegram,
        vk,
        is_open_to_collaboration,
        is_blocked,
        role
    FROM users
    WHERE id = :id
    LIMIT 1
");

$stmt->execute([':id' => $userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    exit('Пользователь не найден.');
}

// CSRF-токен администратора
if (($_SESSION['user_role'] ?? '') === 'admin') {
    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

// Проекты, созданные пользователем
$stmt = $db->prepare("
    SELECT DISTINCT
        p.id,
        p.title,
        p.description,
        p.created_at,
        (
            SELECT pi.image_path
            FROM project_images pi
            WHERE pi.project_id = p.id
            ORDER BY pi.sort_order ASC
            LIMIT 1
        ) AS cover_image
    FROM projects p
    WHERE p.status = 'published'
      AND (
          p.author_id = :author_id
          OR EXISTS (
              SELECT 1
              FROM project_creators pc
              WHERE pc.project_id = p.id
                AND pc.user_id = :creator_id
          )
      )
    ORDER BY p.created_at DESC
");

$stmt->execute([
    ':author_id' => $userId,
    ':creator_id' => $userId
]);

$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Объявления, созданные пользователем
$stmt = $db->prepare("
    SELECT DISTINCT
        tp.id,
        tp.title,
        tp.description,
        tp.needed_people,
        tp.created_at
    FROM team_posts tp
    WHERE tp.status = 'published'
      AND (
          tp.author_id = :author_id
          OR EXISTS (
              SELECT 1
              FROM team_post_creators tpc
              WHERE tpc.team_post_id = tp.id
                AND tpc.user_id = :creator_id
          )
      )
    ORDER BY tp.created_at DESC
");

$stmt->execute([
    ':author_id' => $userId,
    ':creator_id' => $userId
]);

$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Безопасный вывод
function escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Ссылка Telegram
function getTelegramLink(?string $value): ?string
{
    $value = trim($value ?? '');

    if ($value === '') {
        return null;
    }

    $value = preg_replace('/^@/', '', $value);

    if (preg_match('/^https?:\/\//i', $value)) {
        $url = $value;
    } else {
        $value = preg_replace('/^(www\.)?t\.me\//i', '', $value);
        $url = 'https://t.me/' . $value;
    }

    $host = strtolower(parse_url($url, PHP_URL_HOST) ?? '');

    if (!in_array($host, ['t.me', 'www.t.me'], true)) {
        return null;
    }

    return $url;
}

// Ссылка VK
function getVkLink(?string $value): ?string
{
    $value = trim($value ?? '');

    if ($value === '') {
        return null;
    }

    if (preg_match('/^https?:\/\//i', $value)) {
        $url = $value;
    } else {
        $value = preg_replace('/^(www\.)?vk\.com\//i', '', $value);
        $url = 'https://vk.com/' . $value;
    }

    $host = strtolower(parse_url($url, PHP_URL_HOST) ?? '');

    if (!in_array($host, ['vk.com', 'www.vk.com'], true)) {
        return null;
    }

    return $url;
}

// Инициалы
$firstNameParts = preg_split(
    '//u',
    trim((string) $user['first_name']),
    -1,
    PREG_SPLIT_NO_EMPTY
);

$lastNameParts = preg_split(
    '//u',
    trim((string) $user['last_name']),
    -1,
    PREG_SPLIT_NO_EMPTY
);

$initials = ($firstNameParts[0] ?? '') . '.' . ($lastNameParts[0] ?? '') . '.';

// Навыки
$skills = [];

if (!empty($user['skills'])) {
    $skills = preg_split('/[,;\r\n]+/u', $user['skills']);
    $skills = array_filter(array_map('trim', $skills));
}

// Необходимые участники объявления
function getPeopleTags($value): array
{
    if (empty($value)) {
        return [];
    }

    $items = preg_split('/[,;\r\n]+/u', $value);

    return array_filter(array_map('trim', $items));
}

$telegramLink = getTelegramLink($user['telegram']);
$vkLink = getVkLink($user['vk']);

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= escape($user['first_name'] . ' ' . $user['last_name']) ?> — Портфолио НКПиИТ
    </title>

    <link rel="stylesheet" href="/frontend/assets/css/style.css">
</head>

<body>

<!-- Верхняя часть с градиентом -->
<div class="project-top profile-top">

    <?php require_once __DIR__ . '/../partials/header.php'; ?>

    <div class="project-decoration">
        <img
            src="/frontend/assets/images/create.svg"
            alt="Create your own future"
        >
    </div>

</div>

<main class="profile-page">

    <div class="profile-layout">

        <!-- Информация о пользователе -->
        <aside class="profile-sidebar">

            <div class="profile-avatar">
                <?= escape($initials) ?>
            </div>

            <h1 class="profile-name">
                <?= escape($user['first_name'] . ' ' . $user['last_name']) ?>
            </h1>

            <?php if ((int) $user['is_open_to_collaboration'] === 1): ?>
                <div class="profile-status">
                    Открыт к сотрудничеству
                </div>
            <?php endif; ?>

            <?php if (!empty($user['specialty'])): ?>
                <div class="profile-info-block">
                    <span class="profile-info-label">Специальность:</span>
                    <span><?= escape($user['specialty']) ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($skills)): ?>
                <div class="profile-info-block">
                    <span class="profile-info-label">Навыки:</span>

                    <div class="profile-tags">
                        <?php foreach ($skills as $skill): ?>
                            <span class="profile-tag">
                                <?= escape($skill) ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($user['interests'])): ?>
                <div class="profile-info-block">
                    <span class="profile-info-label">Интересы:</span>
                    <p><?= nl2br(escape($user['interests'])) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($telegramLink || $vkLink): ?>
                <div class="profile-info-block">
                    <span class="profile-info-label">Связаться:</span>

                    <?php if ($telegramLink): ?>
                        <p>
                            <a
                                href="<?= escape($telegramLink) ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="profile-contact-link"
                            >
                                Telegram
                            </a>
                        </p>
                    <?php endif; ?>

                    <?php if ($vkLink): ?>
                        <p>
                            <a
                                href="<?= escape($vkLink) ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="profile-contact-link"
                            >
                                ВКонтакте
                            </a>
                        </p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>

                <?php if ((int) $user['role'] !== 1 && $user['role'] !== 'admin'): ?>

                    <div class="profile-admin-actions">

                        <form
                            action="/admin/toggle-user-block.php"
                            method="POST"
                            onsubmit="return confirm('Вы действительно хотите изменить статус блокировки этого пользователя?');"
                        >
                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= escape($_SESSION['csrf_token']) ?>"
                            >

                            <input
                                type="hidden"
                                name="user_id"
                                value="<?= (int) $user['id'] ?>"
                            >

                            <?php if ((int) $user['is_blocked'] === 1): ?>
                                <button
                                    type="submit"
                                    name="action"
                                    value="unblock"
                                    class="profile-admin-button"
                                >
                                    Разблокировать пользователя
                                </button>
                            <?php else: ?>
                                <button
                                    type="submit"
                                    name="action"
                                    value="block"
                                    class="profile-admin-button"
                                >
                                    Заблокировать пользователя
                                </button>
                            <?php endif; ?>
                        </form>

                    </div>

                <?php endif; ?>

                <?php if ((int) $user['is_blocked'] === 1): ?>
                    <p class="profile-blocked-message">
                        Пользователь заблокирован.
                    </p>
                <?php endif; ?>

            <?php endif; ?>

        </aside>

        <!-- Публикации пользователя -->
        <section class="profile-content">

            <div class="profile-tabs">

                <button
                    type="button"
                    class="profile-tab active"
                    data-profile-tab="projects"
                    aria-selected="true"
                >
                    Проекты
                </button>

                <button
                    type="button"
                    class="profile-tab"
                    data-profile-tab="announcements"
                    aria-selected="false"
                >
                    Объявления
                </button>

            </div>

            <!-- Проекты -->
            <div
                class="profile-tab-content active"
                id="profile-projects"
            >

                <?php if (!empty($projects)): ?>

                    <div class="profile-projects-grid">

                        <?php foreach ($projects as $project): ?>

                            <a
                                href="/frontend/pages/project.php?id=<?= (int) $project['id'] ?>"
                                class="profile-project-card"
                            >

                                <div class="profile-project-image">

                                    <?php if (!empty($project['cover_image'])): ?>
                                        <img
                                            src="/<?= escape(ltrim($project['cover_image'], '/')) ?>"
                                            alt="<?= escape($project['title']) ?>"
                                        >
                                    <?php endif; ?>

                                </div>

                                <div class="profile-project-description">

                                    <h3>
                                        <?= escape($project['title']) ?>
                                    </h3>

                                    <p>
                                        <?= escape($project['description']) ?>
                                    </p>

                                </div>

                            </a>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <p class="profile-empty-message">
                        Пока нет опубликованных проектов.
                    </p>

                <?php endif; ?>

            </div>

            <!-- Объявления -->
            <div
                class="profile-tab-content"
                id="profile-announcements"
                hidden
            >

                <?php if (!empty($announcements)): ?>

                    <div class="profile-announcements-grid">

                        <?php foreach ($announcements as $announcement): ?>

                            <a
                                href="/frontend/pages/announcement.php?id=<?= (int) $announcement['id'] ?>"
                                class="profile-announcement-card"
                            >

                                <div class="profile-announcement-heading">

                                    <h3>
                                        <?= escape($announcement['title']) ?>
                                    </h3>

                                </div>

                                <?php
                                $peopleTags = getPeopleTags(
                                    $announcement['needed_people']
                                );
                                ?>

                                <?php if (!empty($peopleTags)): ?>

                                    <div class="profile-info-block">
                                        <span class="profile-info-label">
                                            Нужны:
                                        </span>

                                        <div class="profile-tags profile-people-tags">
                                            <?php foreach ($peopleTags as $person): ?>
                                                <span class="profile-tag">
                                                    <?= escape($person) ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                <?php endif; ?>

                                <div class="profile-announcement-description">

                                    <span class="profile-info-label">
                                        Описание проекта:
                                    </span>

                                    <p>
                                        <?= nl2br(escape($announcement['description'])) ?>
                                    </p>

                                </div>

                            </a>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <p class="profile-empty-message">
                        Пока нет опубликованных объявлений.
                    </p>

                <?php endif; ?>

            </div>

        </section>

    </div>

</main>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>

<script src="/frontend/assets/js/profile-tabs.js"></script>

</body>
</html>
