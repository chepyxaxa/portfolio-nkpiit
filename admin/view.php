
<?php

require_once __DIR__ . '/../backend/config/admin_check.php';
require_once __DIR__ . '/../backend/config/database.php';

$type = $_GET['type'] ?? '';
$id = (int) ($_GET['id'] ?? 0);
$source = ($_GET['from'] ?? '') === 'edited' ? 'edited' : 'regular';

if (!in_array($type, ['project', 'announcement'], true) || $id <= 0) {
    http_response_code(404);
    exit('Публикация не найдена.');
}

$database = new Database();
$db = $database->connect();

if ($type === 'project') {
    $table = 'projects';
    $foreignKey = 'project_id';
    $creatorsTable = 'project_creators';
    $membersTable = 'project_members';
    $imagesTable = 'project_images';
    $categoriesTable = 'project_categories';
} else {
    $table = 'team_posts';
    $foreignKey = 'team_post_id';
    $creatorsTable = 'team_post_creators';
    $membersTable = 'team_post_members';
    $imagesTable = 'team_post_images';
    $categoriesTable = 'team_post_categories';
}

// Получаем публикацию и данные автора
$stmt = $db->prepare("
    SELECT
        p.*,
        u.first_name AS author_first_name,
        u.last_name AS author_last_name,
        u.email AS author_email
    FROM {$table} p
    JOIN users u ON u.id = p.author_id
    WHERE p.id = :id
    LIMIT 1
");

$stmt->execute([':id' => $id]);
$publication = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$publication) {
    http_response_code(404);
    exit('Публикация не найдена.');
}

// Получаем категории
$stmt = $db->prepare("
    SELECT c.name
    FROM {$categoriesTable} pc
    JOIN categories c ON c.id = pc.category_id
    WHERE pc.{$foreignKey} = :id
    ORDER BY c.name
");

$stmt->execute([':id' => $id]);
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Получаем создателей
$stmt = $db->prepare("
    SELECT u.first_name, u.last_name, u.email
    FROM {$creatorsTable} pc
    JOIN users u ON u.id = pc.user_id
    WHERE pc.{$foreignKey} = :id
    ORDER BY pc.id
");

$stmt->execute([':id' => $id]);
$creators = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Получаем участников
if ($type === 'project') {
    $stmt = $db->prepare("
        SELECT u.first_name, u.last_name, pm.project_role AS member_role
        FROM project_members pm
        JOIN users u ON u.id = pm.user_id
        WHERE pm.project_id = :id
        ORDER BY pm.id
    ");
} else {
    $stmt = $db->prepare("
        SELECT u.first_name, u.last_name, NULL AS member_role
        FROM team_post_members pm
        JOIN users u ON u.id = pm.user_id
        WHERE pm.team_post_id = :id
        ORDER BY pm.id
    ");
}

$stmt->execute([':id' => $id]);
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Получаем фотографии
$stmt = $db->prepare("
    SELECT image_path
    FROM {$imagesTable}
    WHERE {$foreignKey} = :id
    ORDER BY sort_order ASC, id ASC
");

$stmt->execute([':id' => $id]);
$images = $stmt->fetchAll(PDO::FETCH_COLUMN);

// CSRF-токен
$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

$pageTitle = $type === 'project'
    ? 'Просмотр проекта'
    : 'Просмотр объявления';

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
</head>
<body>

    <h1><?= htmlspecialchars($publication['title'], ENT_QUOTES, 'UTF-8') ?></h1>

    <p>
        <a href="<?= $source === 'edited'
            ? '/admin/edited.php'
            : ($type === 'project'
                ? '/admin/projects.php'
                : '/admin/announcements.php') ?>">
            Назад к списку
        </a>
    </p>

    <h2>Описание</h2>

    <p>
        <?= nl2br(htmlspecialchars($publication['description'], ENT_QUOTES, 'UTF-8')) ?>
    </p>

    <h2>Автор публикации</h2>

    <p>
        <?= htmlspecialchars(
            $publication['author_first_name'] . ' ' . $publication['author_last_name'],
            ENT_QUOTES,
            'UTF-8'
        ) ?>
    </p>

    <p>
        <?= htmlspecialchars($publication['author_email'], ENT_QUOTES, 'UTF-8') ?>
    </p>

    <h2>Создатели</h2>

    <?php if (empty($creators)): ?>
        <p>Создатели не указаны.</p>
    <?php else: ?>
        <?php foreach ($creators as $creator): ?>
            <p>
                <?= htmlspecialchars(
                    $creator['first_name'] . ' ' . $creator['last_name'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
                (<?= htmlspecialchars($creator['email'], ENT_QUOTES, 'UTF-8') ?>)
            </p>
        <?php endforeach; ?>
    <?php endif; ?>

    <h2>Участники</h2>

    <?php if (empty($members)): ?>
        <p>Участники не указаны.</p>
    <?php else: ?>
        <?php foreach ($members as $member): ?>
            <p>
                <?= htmlspecialchars(
                    $member['first_name'] . ' ' . $member['last_name'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

                <?php if (!empty($member['member_role'])): ?>
                    — <?= htmlspecialchars($member['member_role'], ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
            </p>
        <?php endforeach; ?>
    <?php endif; ?>

    <h2>Категории</h2>

    <?php if (empty($categories)): ?>
        <p>Категории не указаны.</p>
    <?php else: ?>
        <?php foreach ($categories as $category): ?>
            <p><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endforeach; ?>
    <?php endif; ?>

    <h2>Фотографии</h2>

    <?php if (empty($images)): ?>
        <p>Фотографии отсутствуют.</p>
    <?php else: ?>
        <?php foreach ($images as $image): ?>
            <div>
                <img
                    src="/<?= htmlspecialchars(ltrim($image, '/'), ENT_QUOTES, 'UTF-8') ?>"
                    alt="Изображение публикации"
                    style="max-width: 400px; height: auto;"
                >
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <h2>Информация о публикации</h2>

    <p>
        Дата создания:
        <?= htmlspecialchars($publication['created_at'], ENT_QUOTES, 'UTF-8') ?>
    </p>

    <p>
        Статус:
        <?= htmlspecialchars($publication['status'], ENT_QUOTES, 'UTF-8') ?>
    </p>

    <?php if ($publication['status'] === 'pending'): ?>

        <hr>

        <h2>Модерация</h2>

        <form action="/admin/moderate.php" method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <input type="hidden" name="type"
                   value="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>">

            <input type="hidden" name="id" value="<?= $id ?>">

            <input type="hidden" name="source"
                   value="<?= htmlspecialchars($source, ENT_QUOTES, 'UTF-8') ?>">

            <button type="submit" name="action" value="approve">
                Одобрить публикацию
            </button>

        </form>

        <form action="/admin/moderate.php" method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <input type="hidden" name="type"
                   value="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>">

            <input type="hidden" name="id" value="<?= $id ?>">

            <input type="hidden" name="source"
                   value="<?= htmlspecialchars($source, ENT_QUOTES, 'UTF-8') ?>">

            <label for="rejection-reason">Причина отклонения:</label>

            <textarea
                id="rejection-reason"
                name="rejection_reason"
                required
                rows="4"
            ></textarea>

            <button type="submit" name="action" value="reject">
                Отклонить публикацию
            </button>

        </form>

    <?php elseif ($publication['status'] === 'rejected'): ?>

        <h2>Причина отклонения</h2>

        <p>
            <?= nl2br(htmlspecialchars(
                $publication['rejection_reason'] ?? '',
                ENT_QUOTES,
                'UTF-8'
            )) ?>
        </p>

    <?php endif; ?>

    <hr>

    <h2>Удаление публикации</h2>

    <form
        action="/admin/delete.php"
        method="POST"
        onsubmit="return confirm('Вы действительно хотите удалить эту публикацию? Восстановить её будет невозможно.');"
    >
        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <input type="hidden" name="type" value="<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>">

        <input type="hidden" name="id" value="<?= $id ?>">

        <button type="submit" name="action" value="delete">
            Удалить публикацию
        </button>
    </form>

</body>
</html>
