
<?php

require_once __DIR__ . '/../config/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->connect();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /frontend/pages/create-project.php');
    exit;
}

$uploadedFiles = [];
$uploadDirectory = __DIR__ . '/../../uploads/projects/';

try {
    // Получаем данные формы
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $creatorId = (int)($_POST['creator_id'] ?? 0);

    $categories = $_POST['categories'] ?? [];
    $memberRoles = $_POST['member_roles'] ?? [];

    // Проверяем обязательные поля
    if ($title === '') {
        throw new Exception('Укажи название проекта.');
    }

    if ($description === '') {
        throw new Exception('Добавь описание проекта.');
    }

    if ($creatorId <= 0) {
        throw new Exception('Выбери создателя проекта.');
    }

    if (!is_array($categories)) {
        throw new Exception('Некорректный список категорий.');
    }

    if (!is_array($memberRoles)) {
        throw new Exception('Некорректный список участников.');
    }

    // Проверяем категории
    $categories = array_unique(array_map('intval', $categories));

    if (count($categories) === 0) {
        throw new Exception('Выбери хотя бы одну категорию.');
    }

    $placeholders = implode(',', array_fill(0, count($categories), '?'));

    $categoryQuery = $db->prepare("
        SELECT id
        FROM categories
        WHERE id IN ($placeholders)
    ");

    $categoryQuery->execute($categories);
    $foundCategories = $categoryQuery->fetchAll(PDO::FETCH_COLUMN);
    
    if (count($foundCategories) !== count($categories)) {
        throw new Exception('Выбраны некорректные категории.');
    }

    // Проверяем создателя
    $userQuery = $db->prepare("
        SELECT id
        FROM users
        WHERE id = ?
        AND is_blocked = 0
    ");

    $userQuery->execute([$creatorId]);

    if ($userQuery->fetchColumn() === false) {
        throw new Exception('Выбранный создатель недоступен.');
    }

    // Проверяем участников
    $members = [];

    foreach ($memberRoles as $userId => $role) {
        $userId = (int)$userId;
        $role = trim((string)$role);

        if ($userId <= 0 || $role === '') {
            continue;
        }

        $members[$userId] = $role;
    }

    // Создатель не должен одновременно добавляться как участник
    unset($members[$creatorId]);

    if (count($members) > 0) {
        $memberIds = array_keys($members);

        $placeholders = implode(',', array_fill(0, count($memberIds), '?'));

        $memberQuery = $db->prepare("
            SELECT id
            FROM users
            WHERE id IN ($placeholders)
            AND is_blocked = 0
        ");

        $memberQuery->execute($memberIds);
        $foundMembers = $memberQuery->fetchAll(PDO::FETCH_COLUMN);
        
        if (count($foundMembers) !== count($memberIds)) {
            throw new Exception('Один из выбранных участников недоступен.');
        }
    }

    // Проверяем фотографии
    if (isset($_FILES['images']) && is_array($_FILES['images']['name'])) {
        $imageCount = count($_FILES['images']['name']);

        if ($imageCount > 10) {
            throw new Exception('Можно загрузить не более 10 фотографий.');
        }

        if (!is_dir($uploadDirectory)) {
            mkdir($uploadDirectory, 0777, true);
        }

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif'
        ];

        $finfo = new finfo(FILEINFO_MIME_TYPE);

        for ($i = 0; $i < $imageCount; $i++) {
            $error = $_FILES['images']['error'][$i];

            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            if ($error !== UPLOAD_ERR_OK) {
                throw new Exception('Не удалось загрузить одну из фотографий.');
            }

            $tmpName = $_FILES['images']['tmp_name'][$i];
            $size = $_FILES['images']['size'][$i];

            if ($size > 8 * 1024 * 1024) {
                throw new Exception('Размер одной фотографии не должен превышать 8 МБ.');
            }

            $mimeType = $finfo->file($tmpName);

            if (!isset($allowedTypes[$mimeType])) {
                throw new Exception('Допустимы только JPG, PNG, WEBP и GIF.');
            }

            $extension = $allowedTypes[$mimeType];
            $fileName = bin2hex(random_bytes(16)) . '.' . $extension;
            $destination = $uploadDirectory . $fileName;

            if (!move_uploaded_file($tmpName, $destination)) {
                throw new Exception('Не удалось сохранить фотографию.');
            }

            $uploadedFiles[] = [
                'path' => $destination,
                'relative' => 'uploads/projects/' . $fileName
            ];
        }
    }

    // Начинаем транзакцию
    $db->beginTransaction();

    // Создаём проект
    $projectQuery = $db->prepare("
        INSERT INTO projects (
            author_id,
            title,
            description,
            status
        )
        VALUES (?, ?, ?, 'pending')
    ");

    $projectQuery->execute([
        $_SESSION['user_id'],
        $title,
        $description
    ]);

    $projectId = (int)$db->lastInsertId();

    // Сохраняем категории
    $categoryInsert = $db->prepare("
        INSERT INTO project_categories (
            project_id,
            category_id
        )
        VALUES (?, ?)
    ");

    foreach ($categories as $categoryId) {
        $categoryInsert->execute([
            $projectId,
            $categoryId
        ]);
    }

    // Сохраняем создателя
    $creatorInsert = $db->prepare("
        INSERT INTO project_creators (
            project_id,
            user_id
        )
        VALUES (?, ?)
    ");

    $creatorInsert->execute([
        $projectId,
        $creatorId
    ]);

    // Сохраняем участников
    $memberInsert = $db->prepare("
        INSERT INTO project_members (
            project_id,
            user_id,
            project_role
        )
        VALUES (?, ?, ?)
    ");

    foreach ($members as $userId => $role) {
        $memberInsert->execute([
            $projectId,
            $userId,
            $role
        ]);
    }

    // Сохраняем фотографии в том порядке,
    // в котором они расположены в форме
    $imageInsert = $db->prepare("
        INSERT INTO project_images (
            project_id,
            image_path,
            sort_order
        )
        VALUES (?, ?, ?)
    ");

    foreach ($uploadedFiles as $index => $file) {
        $imageInsert->execute([
            $projectId,
            $file['relative'],
            $index + 1
        ]);
    }

    // Завершаем транзакцию
    $db->commit();

    $_SESSION['project_success'] = 'Проект успешно отправлен на модерацию.';

    header('Location: /frontend/pages/create-project.php');
    exit;

} catch (Throwable $e) {

    if ($db->inTransaction()) {
        $db->rollBack();
    }

    // Удаляем загруженные фотографии при ошибке
    foreach ($uploadedFiles as $file) {
        if (file_exists($file['path'])) {
            unlink($file['path']);
        }
    }

    error_log('ОШИБКА СОЗДАНИЯ ПРОЕКТА: ' . $e->getMessage());

    $_SESSION['project_error'] = $e->getMessage();

    header('Location: /frontend/pages/create-project.php');
    exit;
}
