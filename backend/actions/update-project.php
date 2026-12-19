
<?php

require_once __DIR__ . '/../config/auth_check.php';
require_once __DIR__ . '/../config/database.php';

$database = new Database();
$db = $database->connect();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /index.php');
    exit;
}

$projectId = (int)($_POST['project_id'] ?? 0);
$uploadedFiles = [];
$oldFilesToDelete = [];
$uploadDirectory = __DIR__ . '/../../uploads/projects/';

try {
    $db->beginTransaction();

    // Получаем проект. Редактировать может только его автор.
    $projectQuery = $db->prepare("
        SELECT id, author_id
        FROM projects
        WHERE id = ? AND author_id = ?
    ");

    $projectQuery->execute([
        $projectId,
        (int)$_SESSION['user_id']
    ]);

    $project = $projectQuery->fetch(PDO::FETCH_ASSOC);

    if (!$project) {
        throw new Exception('Проект не найден или у тебя нет прав на его редактирование.');
    }

    // Получаем данные формы
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $creatorId = (int)($_POST['creator_id'] ?? 0);
    $categories = $_POST['categories'] ?? [];
    $memberRoles = $_POST['member_roles'] ?? [];
    $imageOrder = $_POST['image_order'] ?? [];

    if ($title === '') {
        throw new Exception('Укажи название проекта.');
    }

    if ($description === '') {
        throw new Exception('Добавь описание проекта.');
    }

    if ($creatorId <= 0) {
        throw new Exception('Выбери создателя проекта.');
    }

    if (!is_array($categories) || !is_array($memberRoles) || !is_array($imageOrder)) {
        throw new Exception('Некорректные данные формы.');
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
        WHERE id = ? AND is_blocked = 0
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

    // Получаем существующие фотографии
    $existingQuery = $db->prepare("
        SELECT id, image_path
        FROM project_images
        WHERE project_id = ?
    ");

    $existingQuery->execute([$projectId]);
    $existingImages = $existingQuery->fetchAll(PDO::FETCH_ASSOC);

    $existingById = [];

    foreach ($existingImages as $image) {
        $existingById[(int)$image['id']] = $image;
    }

    // Проверяем и загружаем новые фотографии
    $newFiles = [];

    if (
        isset($_FILES['new_images']) &&
        is_array($_FILES['new_images']['name'])
    ) {
        $imageCount = count($_FILES['new_images']['name']);

        if ($imageCount > 10) {
            throw new Exception('Можно выбрать не более 10 новых фотографий.');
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
            $error = $_FILES['new_images']['error'][$i];

            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            if ($error !== UPLOAD_ERR_OK) {
                throw new Exception('Не удалось загрузить одну из фотографий.');
            }

            $tmpName = $_FILES['new_images']['tmp_name'][$i];
            $size = $_FILES['new_images']['size'][$i];

            if ($size > 8 * 1024 * 1024) {
                throw new Exception('Размер одной фотографии не должен превышать 8 МБ.');
            }

            $mimeType = $finfo->file($tmpName);

            if (!isset($allowedTypes[$mimeType])) {
                throw new Exception('Допустимы только JPG, PNG, WEBP и GIF.');
            }

            $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];
            $destination = $uploadDirectory . $fileName;

            if (!move_uploaded_file($tmpName, $destination)) {
                throw new Exception('Не удалось сохранить фотографию.');
            }

            $uploadedFiles[] = $destination;

            $newFiles[] = [
                'path' => $destination,
                'relative' => 'uploads/projects/' . $fileName
            ];
        }
    }

    // Проверяем порядок фотографий
    $orderedImages = [];
    $usedExisting = [];
    $usedNew = [];

    foreach ($imageOrder as $item) {
        if (!is_string($item) || !preg_match('/^(existing|new):(\d+)$/', $item, $matches)) {
            throw new Exception('Некорректный порядок фотографий.');
        }

        $type = $matches[1];
        $id = (int)$matches[2];

        if ($type === 'existing') {
            if (!isset($existingById[$id]) || isset($usedExisting[$id])) {
                throw new Exception('Некорректный список существующих фотографий.');
            }

            $usedExisting[$id] = true;

            $orderedImages[] = [
                'type' => 'existing',
                'id' => $id,
                'path' => $existingById[$id]['image_path']
            ];
        } else {
            if (!isset($newFiles[$id]) || isset($usedNew[$id])) {
                throw new Exception('Некорректный список новых фотографий.');
            }

            $usedNew[$id] = true;

            $orderedImages[] = [
                'type' => 'new',
                'path' => $newFiles[$id]['relative']
            ];
        }
    }

    if (count($orderedImages) > 10) {
        throw new Exception('В проекте может быть не более 10 фотографий.');
    }

    if (count($usedNew) !== count($newFiles)) {
        throw new Exception('Не все новые фотографии добавлены в порядок.');
    }

    // Обновляем основные данные проекта.
    // author_id не меняем.
    // После любого изменения отправляем проект на модерацию.
    $updateProject = $db->prepare("
        UPDATE projects
        SET title = ?,
            description = ?,
            status = 'pending',
            is_edited = 1
        WHERE id = ? AND author_id = ?
    ");

    $updateProject->execute([
        $title,
        $description,
        $projectId,
        (int)$_SESSION['user_id']
    ]);

    // Обновляем категории
    $db->prepare("
        DELETE FROM project_categories
        WHERE project_id = ?
    ")->execute([$projectId]);

    $categoryInsert = $db->prepare("
        INSERT INTO project_categories (project_id, category_id)
        VALUES (?, ?)
    ");

    foreach ($categories as $categoryId) {
        $categoryInsert->execute([$projectId, $categoryId]);
    }

    // Обновляем создателя
    $db->prepare("
        DELETE FROM project_creators
        WHERE project_id = ?
    ")->execute([$projectId]);

    $creatorInsert = $db->prepare("
        INSERT INTO project_creators (project_id, user_id)
        VALUES (?, ?)
    ");

    $creatorInsert->execute([$projectId, $creatorId]);

    // Обновляем участников
    $db->prepare("
        DELETE FROM project_members
        WHERE project_id = ?
    ")->execute([$projectId]);

    $memberInsert = $db->prepare("
        INSERT INTO project_members (project_id, user_id, project_role)
        VALUES (?, ?, ?)
    ");

    foreach ($members as $userId => $role) {
        $memberInsert->execute([$projectId, $userId, $role]);
    }

    // Обновляем фотографии в нужном порядке
    $deleteImages = $db->prepare("
        DELETE FROM project_images
        WHERE project_id = ?
    ");

    $deleteImages->execute([$projectId]);

    $imageInsert = $db->prepare("
        INSERT INTO project_images (project_id, image_path, sort_order)
        VALUES (?, ?, ?)
    ");

    foreach ($orderedImages as $index => $image) {
        $imageInsert->execute([
            $projectId,
            $image['path'],
            $index + 1
        ]);
    }

    // Фиксируем изменения в базе
    $db->commit();

    // Удаляем фотографии, которые автор убрал из проекта
    foreach ($existingImages as $image) {
        if (!isset($usedExisting[(int)$image['id']])) {
            $oldFilesToDelete[] = $image['image_path'];
        }
    }

    foreach ($oldFilesToDelete as $path) {
        $fullPath = __DIR__ . '/../../' . ltrim($path, '/');

        if (is_file($fullPath)) {
            unlink($fullPath);
        }
    }

    $_SESSION['project_success'] = 'Изменения сохранены. Проект отправлен на повторную модерацию.';

    header('Location: /frontend/pages/project.php?id=' . $projectId);
    exit;

} catch (Throwable $e) {

    if ($db->inTransaction()) {
        $db->rollBack();
    }

    // Удаляем только новые файлы, загруженные в этой попытке
    foreach ($uploadedFiles as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }

    error_log('ОШИБКА РЕДАКТИРОВАНИЯ ПРОЕКТА: ' . $e->getMessage());

    $_SESSION['project_error'] = $e->getMessage();

    header('Location: /frontend/pages/edit-project.php?id=' . $projectId);
    exit;
}
