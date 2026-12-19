<?php

require_once __DIR__ . '/../backend/config/auth_check.php';
require_once __DIR__ . '/../backend/config/database.php';

// Удаление разрешено только методом POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Метод не поддерживается.');
}

// Получаем данные формы
$type = $_POST['type'] ?? '';
$id = (int) ($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';
$csrfToken = $_POST['csrf_token'] ?? '';

if (!in_array($type, ['project', 'announcement'], true) || $id <= 0 || $action !== 'delete') {
    exit('Некорректный запрос.');
}

// Проверяем CSRF-токен
if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrfToken)
) {
    exit('Ошибка проверки безопасности. Обновите страницу и попробуйте снова.');
}

$isAdmin = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';

// Определяем таблицы
if ($type === 'project') {
    $table = 'projects';
    $imagesTable = 'project_images';
    $foreignKey = 'project_id';
    $uploadFolder = 'projects';
    $adminRedirect = '/admin/projects.php';
} else {
    $table = 'team_posts';
    $imagesTable = 'team_post_images';
    $foreignKey = 'team_post_id';
    $uploadFolder = 'team_posts';
    $adminRedirect = '/admin/announcements.php';
}

try {
    $database = new Database();
    $db = $database->connect();

    // Получаем автора публикации
    $checkStatement = $db->prepare("
        SELECT author_id
        FROM {$table}
        WHERE id = :id
    ");

    $checkStatement->execute(['id' => $id]);
    $publication = $checkStatement->fetch(PDO::FETCH_ASSOC);

    if (!$publication) {
        exit('Публикация не найдена.');
    }

    $isOwner = (int) $publication['author_id'] === (int) $_SESSION['user_id'];

    // Удалять может автор публикации или администратор
    if (!$isOwner && !$isAdmin) {
        http_response_code(403);
        exit('У вас нет прав на удаление этой публикации.');
    }

    // Получаем изображения публикации
    $imageStatement = $db->prepare("
        SELECT image_path
        FROM {$imagesTable}
        WHERE {$foreignKey} = :id
    ");

    $imageStatement->execute(['id' => $id]);
    $images = $imageStatement->fetchAll(PDO::FETCH_COLUMN);

    // Удаляем публикацию и связанные записи
    $deleteStatement = $db->prepare("
        DELETE FROM {$table}
        WHERE id = :id
    ");

    $deleteStatement->execute(['id' => $id]);

    // Удаляем физические файлы изображений
    $uploadDirectory = __DIR__ . '/../uploads/' . $uploadFolder . '/';
    $prefix = 'uploads/' . $uploadFolder . '/';

    foreach ($images as $imagePath) {
        if (strpos($imagePath, $prefix) !== 0) {
            continue;
        }

        $fileName = substr($imagePath, strlen($prefix));

        // Разрешаем только имя файла без вложенных путей
        if (
            $fileName === '' ||
            basename($fileName) !== $fileName
        ) {
            continue;
        }

        $fullPath = $uploadDirectory . $fileName;

        if (is_file($fullPath)) {
            unlink($fullPath);
        }
    }

    // После удаления своей публикации возвращаемся в профиль.
    // При удалении чужой публикации администратором — в админ-панель.
    if ($isOwner) {
        header('Location: /frontend/pages/profile.php');
    } else {
        header('Location: ' . $adminRedirect);
    }

    exit;

} catch (Throwable $e) {
    exit('Ошибка при удалении публикации: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}