
<?php

require_once __DIR__ . '/../backend/config/admin_check.php';
require_once __DIR__ . '/../backend/config/database.php';

$database = new Database();
$db = $database->connect();

// Получаем поисковый запрос
$search = trim($_GET['search'] ?? '');

// Получаем заблокированных пользователей
if ($search !== '') {
    $stmt = $db->prepare("
        SELECT
            id,
            first_name,
            last_name,
            specialty,
            email
        FROM users
        WHERE is_blocked = 1
          AND role != 'admin'
          AND (
              UNICODE_LOWER(first_name) LIKE UNICODE_LOWER(:search)
              OR UNICODE_LOWER(last_name) LIKE UNICODE_LOWER(:search)
              OR UNICODE_LOWER(specialty) LIKE UNICODE_LOWER(:search)
          )
        ORDER BY last_name ASC, first_name ASC
    ");

    $stmt->execute([
        ':search' => '%' . $search . '%'
    ]);
} else {
    $stmt = $db->query("
        SELECT
            id,
            first_name,
            last_name,
            specialty,
            email
        FROM users
        WHERE is_blocked = 1
          AND role != 'admin'
        ORDER BY last_name ASC, first_name ASC
    ");
}

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

    <title>Заблокированные пользователи — Портфолио НКПиИТ</title>

    <link rel="stylesheet" href="/frontend/assets/css/style.css">
</head>
<body>

    <main class="admin-moderation-page admin-blocked-page">

        <!-- Заголовок -->

        <div class="admin-moderation-header">

            <div class="admin-moderation-heading">

                <p class="admin-moderation-overline">
                    АДМИНИСТРИРОВАНИЕ
                </p>

                <h1 class="admin-moderation-title">
                    Заблокированные <span>пользователи</span>
                </h1>

                <p class="admin-moderation-subtitle">
                    Управление пользователями, доступ которых ограничен.
                </p>

            </div>

            <a href="/admin/index.php" class="admin-moderation-back">
                <span>←</span>
                Назад в админ-панель
            </a>

        </div>

        <div class="admin-moderation-divider"></div>

        <!-- Поиск -->

        <section class="admin-blocked-search-section">

            <div class="admin-moderation-list-heading">
                <h2>Поиск пользователей</h2>
            </div>

            <form
                action="/admin/blocked-users.php"
                method="GET"
                class="admin-blocked-search-form"
            >

                <div class="admin-blocked-search-input-wrap">

                    <input
                        type="text"
                        name="search"
                        placeholder="Введите имя, фамилию или специальность"
                        value="<?= escape($search) ?>"
                        class="admin-blocked-search-input"
                    >

                </div>

                <button type="submit" class="admin-blocked-search-button">
                    Найти
                    <span>→</span>
                </button>

                <?php if ($search !== ''): ?>

                    <a
                        href="/admin/blocked-users.php"
                        class="admin-blocked-reset"
                    >
                        Сбросить поиск
                    </a>

                <?php endif; ?>

            </form>

        </section>

        <!-- Список пользователей -->

        <section class="admin-blocked-users-section">

            <div class="admin-moderation-list-heading">

                <h2>Список пользователей</h2>

                <?php if (!empty($users)): ?>
                    <span class="admin-moderation-count">
                        <?= count($users) ?>
                    </span>
                <?php endif; ?>

            </div>

            <?php if (!empty($users)): ?>

                <div class="admin-blocked-users-list">

                    <?php foreach ($users as $user): ?>

                        <article class="admin-blocked-user-card">

                            <div class="admin-blocked-user-top">

                                <div class="admin-blocked-user-identity">

                                    <div class="admin-blocked-user-avatar">
                                        <?= escape(mb_substr($user['first_name'], 0, 1, 'UTF-8')) ?>
                                    </div>

                                    <div class="admin-blocked-user-name">
                                        <h3>
                                            <?= escape($user['first_name'] . ' ' . $user['last_name']) ?>
                                        </h3>

                                        <span class="admin-blocked-user-status">
                                            Заблокирован
                                        </span>
                                    </div>

                                </div>

                                <span class="admin-blocked-user-id">
                                    ID <?= (int) $user['id'] ?>
                                </span>

                            </div>

                            <div class="admin-blocked-user-info">

                                <?php if (!empty($user['specialty'])): ?>

                                    <div class="admin-blocked-user-info-item">

                                        <span class="admin-blocked-user-info-label">
                                            Специальность
                                        </span>

                                        <span class="admin-blocked-user-info-value">
                                            <?= escape($user['specialty']) ?>
                                        </span>

                                    </div>

                                <?php endif; ?>

                                <div class="admin-blocked-user-info-item">

                                    <span class="admin-blocked-user-info-label">
                                        Электронная почта
                                    </span>

                                    <span class="admin-blocked-user-info-value">
                                        <?= escape($user['email']) ?>
                                    </span>

                                </div>

                            </div>

                            <div class="admin-blocked-user-bottom">

                                <a
                                    href="/frontend/pages/user-profile.php?id=<?= (int) $user['id'] ?>"
                                    class="admin-announcement-open"
                                >
                                    Открыть профиль
                                    <span>→</span>
                                </a>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="admin-moderation-empty admin-blocked-empty">

                    <div class="admin-moderation-empty-icon">
                        <?php if ($search !== ''): ?>
                            ?
                        <?php else: ?>
                            ✓
                        <?php endif; ?>
                    </div>

                    <?php if ($search !== ''): ?>

                        <h2>Ничего не найдено</h2>

                        <p>
                            По вашему запросу пользователи не найдены.
                        </p>

                    <?php else: ?>

                        <h2>Всё спокойно!</h2>

                        <p>
                            Заблокированных пользователей пока нет.
                        </p>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </section>

    </main>

</body>
</html>
