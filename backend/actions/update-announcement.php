<?php

require_once __DIR__ . '/../config/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /frontend/pages/announcements.php');
    exit;
}

$database = new Database();
$db = $database->connect();

$uploadedFiles = [];
$oldFilesToDelete = [];

function getIds($value): array
{
    if (!is_array($value)) {
        return [];
    }

    $ids = array_map('intval', $value);
    $ids = array_filter($ids, fn($id) => $id > 0);

    return array_values(array_unique($ids));
}

$announcementId = (int) ($_POST['announcement_id'] ?? 0);

try {

    // ========================================
    // 1. ПРОВЕРЯЕМ ОБЪЯВЛЕНИЕ И АВТОРА
    // ========================================

    if ($announcementId <= 0) {
        throw new Exception('Некорректный идентификатор объявления.');
    }

    $stmt = $db->prepare("
        SELECT id, author_id
        FROM team_posts
        WHERE id = :id
          AND author_id = :author_id
        LIMIT 1
    ");

    $stmt->execute([
        ':id' => $announcementId,
        ':author_id' => $_SESSION['user_id']
    ]);

    $announcement = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$announcement) {
        throw new Exception(
            'Объявление не найдено или у вас нет прав на его редактирование.'
        );
    }


    // ========================================
    // 2. ПРОВЕРЯЕМ БЛОКИРОВКУ ПОЛЬЗОВАТЕЛЯ
    // ========================================

    $stmt = $db->prepare("
        SELECT is_blocked
        FROM users
        WHERE id = :id
        LIMIT 1
    ");

    $stmt->execute([
        ':id' => $_SESSION['user_id']
    ]);

    $currentUser = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$currentUser || (int) $currentUser['is_blocked'] === 1) {
        throw new Exception(
            'Ваша возможность редактировать публикации ограничена.'
        );
    }


    // ========================================
    // 3. ПОЛУЧАЕМ ДАННЫЕ ФОРМЫ
    // ========================================

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $neededPeople = trim($_POST['needed_people'] ?? '');

    $creators = getIds($_POST['creators'] ?? []);
    $members = getIds($_POST['members'] ?? []);
    $categoryIds = getIds($_POST['categories'] ?? []);

    $imageOrder = $_POST['image_order'] ?? [];

    if (!is_array($imageOrder)) {
        throw new Exception('Некорректный порядок фотографий.');
    }


    // ========================================
    // 4. ПРОВЕРЯЕМ ОБЯЗАТЕЛЬНЫЕ ПОЛЯ
    // ========================================

    if ($title === '') {
        throw new Exception('Укажите название объявления.');
    }

    if ($description === '') {
        throw new Exception('Заполните описание объявления.');
    }

    if ($neededPeople === '') {
        throw new Exception('Укажите, кого ищет команда.');
    }

    if (empty($creators)) {
        throw new Exception(
            'Выберите хотя бы одного создателя объявления.'
        );
    }

    if (empty($categoryIds)) {
        throw new Exception(
            'Выберите хотя бы одну категорию объявления.'
        );
    }


    // ========================================
    // 5. ПРОВЕРЯЕМ КАТЕГОРИИ
    // ========================================

    $placeholders = implode(
        ',',
        array_fill(0, count($categoryIds), '?')
    );

    $stmt = $db->prepare("
        SELECT id
        FROM categories
        WHERE id IN ($placeholders)
    ");

    $stmt->execute($categoryIds);

    $existingCategories = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (count($existingCategories) !== count($categoryIds)) {
        throw new Exception(
            'Одна из выбранных категорий не найдена.'
        );
    }


    // ========================================
    // 6. ПРОВЕРЯЕМ СОЗДАТЕЛЕЙ И УЧАСТНИКОВ
    // ========================================

    $userIds = array_values(array_unique(
        array_merge($creators, $members)
    ));

    $placeholders = implode(
        ',',
        array_fill(0, count($userIds), '?')
    );

    $stmt = $db->prepare("
        SELECT id
        FROM users
        WHERE id IN ($placeholders)
          AND is_blocked = 0
    ");

    $stmt->execute($userIds);

    $existingUsers = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (count($existingUsers) !== count($userIds)) {
        throw new Exception(
            'Один из выбранных пользователей не найден или заблокирован.'
        );
    }


    // ========================================
    // 7. ПОЛУЧАЕМ СУЩЕСТВУЮЩИЕ ФОТОГРАФИИ
    // ========================================

    $stmt = $db->prepare("
        SELECT id, image_path
        FROM team_post_images
        WHERE team_post_id = :id
    ");

    $stmt->execute([':id' => $announcementId]);

    $existingImages = [];

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $image) {
        $existingImages[(int) $image['id']] = $image;
    }


    // ========================================
    // 8. ПРОВЕРЯЕМ НОВЫЕ ФОТОГРАФИИ
    // ========================================

    $newImages = [];

    if (isset($_FILES['new_images'])) {

        $files = $_FILES['new_images'];

        if (!is_array($files['name'])) {
            throw new Exception(
                'Некорректный формат загруженных фотографий.'
            );
        }

        $fileCount = count($files['name']);

        if ($fileCount > 10) {
            throw new Exception(
                'Можно добавить не более 10 новых фотографий.'
            );
        }

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif'
        ];

        $finfo = new finfo(FILEINFO_MIME_TYPE);

        for ($i = 0; $i < $fileCount; $i++) {

            if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                throw new Exception(
                    'Ошибка загрузки фотографии. Код: '
                    . $files['error'][$i]
                    . '. Имя файла: '
                    . $files['name'][$i]
                );
            }

            if ($files['size'][$i] > 8 * 1024 * 1024) {
                throw new Exception(
                    'Размер одной фотографии не должен превышать 8 МБ.'
                );
            }

            $mimeType = $finfo->file($files['tmp_name'][$i]);

            if (!isset($allowedTypes[$mimeType])) {
                throw new Exception(
                    'Можно загружать только JPG, PNG, WEBP и GIF.'
                );
            }

            $newImages[$i] = [
                'tmp_name' => $files['tmp_name'][$i],
                'extension' => $allowedTypes[$mimeType]
            ];
        }
    }


    // ========================================
    // 9. ПРОВЕРЯЕМ ПОРЯДОК ФОТОГРАФИЙ
    // ========================================

    if (count($imageOrder) > 10) {
        throw new Exception(
            'Можно использовать не более 10 фотографий.'
        );
    }

    $orderedImages = [];
    $usedExistingIds = [];
    $usedNewIndexes = [];

    foreach ($imageOrder as $item) {

        if (!is_string($item)) {
            throw new Exception('Некорректный порядок фотографий.');
        }

        if (!preg_match('/^(existing|new):(\d+)$/', $item, $matches)) {
            throw new Exception('Некорректный порядок фотографий.');
        }

        $type = $matches[1];
        $index = (int) $matches[2];

        if ($type === 'existing') {

            if (
                !isset($existingImages[$index]) ||
                isset($usedExistingIds[$index])
            ) {
                throw new Exception(
                    'Одна из существующих фотографий не найдена.'
                );
            }

            $usedExistingIds[$index] = true;

            $orderedImages[] = [
                'type' => 'existing',
                'id' => $index,
                'image_path' => $existingImages[$index]['image_path']
            ];

        } else {

            if (
                !isset($newImages[$index]) ||
                isset($usedNewIndexes[$index])
            ) {
                throw new Exception(
                    'Одна из новых фотографий не найдена.'
                );
            }

            $usedNewIndexes[$index] = true;

            $orderedImages[] = [
                'type' => 'new',
                'index' => $index
            ];
        }
    }

    if (count($usedNewIndexes) !== count($newImages)) {
        throw new Exception(
            'Не все новые фотографии добавлены в список.'
        );
    }

    if (count($orderedImages) > 10) {
        throw new Exception(
            'Можно использовать не более 10 фотографий.'
        );
    }


    // ========================================
    // 10. ПРОВЕРЯЕМ ПАПКУ ДЛЯ ФОТОГРАФИЙ
    // ========================================

    $uploadDirectory = __DIR__ . '/../../uploads/team_posts/';

    if (!empty($newImages) && !is_dir($uploadDirectory)) {
        throw new Exception(
            'Папка для фотографий объявлений не найдена.'
        );
    }


    // ========================================
    // 11. НАЧИНАЕМ ОБНОВЛЕНИЕ
    // ========================================

    $db->beginTransaction();

    $stmt = $db->prepare("
        UPDATE team_posts
        SET
            title = :title,
            description = :description,
            needed_people = :needed_people,
            status = 'pending',
            is_edited = 1,
            rejection_reason = NULL
        WHERE id = :id
          AND author_id = :author_id
    ");

    $stmt->execute([
        ':title' => $title,
        ':description' => $description,
        ':needed_people' => $neededPeople,
        ':id' => $announcementId,
        ':author_id' => $_SESSION['user_id']
    ]);


    // ========================================
    // 12. ОБНОВЛЯЕМ КАТЕГОРИИ
    // ========================================

    $stmt = $db->prepare("
        DELETE FROM team_post_categories
        WHERE team_post_id = ?
    ");

    $stmt->execute([$announcementId]);

    $stmt = $db->prepare("
        INSERT INTO team_post_categories (
            team_post_id,
            category_id
        )
        VALUES (?, ?)
    ");

    foreach ($categoryIds as $categoryId) {
        $stmt->execute([
            $announcementId,
            $categoryId
        ]);
    }


    // ========================================
    // 13. ОБНОВЛЯЕМ СОЗДАТЕЛЕЙ
    // ========================================

    $stmt = $db->prepare("
        DELETE FROM team_post_creators
        WHERE team_post_id = ?
    ");

    $stmt->execute([$announcementId]);

    $stmt = $db->prepare("
        INSERT INTO team_post_creators (
            team_post_id,
            user_id
        )
        VALUES (?, ?)
    ");

    foreach ($creators as $userId) {
        $stmt->execute([
            $announcementId,
            $userId
        ]);
    }


    // ========================================
    // 14. ОБНОВЛЯЕМ УЧАСТНИКОВ
    // ========================================

    $stmt = $db->prepare("
        DELETE FROM team_post_members
        WHERE team_post_id = ?
    ");

    $stmt->execute([$announcementId]);

    if (!empty($members)) {

        $stmt = $db->prepare("
            INSERT INTO team_post_members (
                team_post_id,
                user_id
            )
            VALUES (?, ?)
        ");

        foreach ($members as $userId) {
            $stmt->execute([
                $announcementId,
                $userId
            ]);
        }
    }


    // ========================================
    // 15. СОХРАНЯЕМ НОВЫЕ ФОТОГРАФИИ
    // ========================================

    foreach ($newImages as $index => $image) {

        $fileName = bin2hex(random_bytes(16))
            . '.'
            . $image['extension'];

        $destination = $uploadDirectory . $fileName;

        if (!move_uploaded_file(
            $image['tmp_name'],
            $destination
        )) {
            throw new Exception(
                'Не удалось сохранить одну из фотографий.'
            );
        }

        $uploadedFiles[] = $destination;

        $newImages[$index]['image_path'] =
            'uploads/team_posts/' . $fileName;
    }


    // ========================================
    // 16. ОБНОВЛЯЕМ ПОРЯДОК ФОТОГРАФИЙ
    // ========================================

    foreach ($existingImages as $image) {
        if (!in_array(
            $image['image_path'],
            array_column($orderedImages, 'image_path'),
            true
        )) {
            $oldFilesToDelete[] = $image['image_path'];
        }
    }

    $stmt = $db->prepare("
        DELETE FROM team_post_images
        WHERE team_post_id = ?
    ");

    $stmt->execute([$announcementId]);

    $stmt = $db->prepare("
        INSERT INTO team_post_images (
            team_post_id,
            image_path,
            sort_order
        )
        VALUES (?, ?, ?)
    ");

    $sortOrder = 1;

    foreach ($orderedImages as $image) {

        if ($image['type'] === 'existing') {
            $imagePath = $image['image_path'];
        } else {
            $imagePath = $newImages[$image['index']]['image_path'];
        }

        $stmt->execute([
            $announcementId,
            $imagePath,
            $sortOrder
        ]);

        $sortOrder++;
    }


    // ========================================
    // 17. ЗАВЕРШАЕМ СОХРАНЕНИЕ
    // ========================================

    $db->commit();

    // Удаляем фотографии, которые пользователь убрал из объявления
    foreach ($oldFilesToDelete as $imagePath) {

        $filePath = __DIR__ . '/../../' . ltrim($imagePath, '/');

        if (is_file($filePath)) {
            unlink($filePath);
        }
    }

    $_SESSION['announcement_success'] =
        'Изменения сохранены. Объявление отправлено на повторную модерацию.';

    header(
        'Location: /frontend/pages/announcement.php?id=' . $announcementId
    );
    exit;


} catch (Throwable $e) {

    error_log('ОШИБКА РЕДАКТИРОВАНИЯ ОБЪЯВЛЕНИЯ: ' . $e->getMessage());

    if ($db->inTransaction()) {
        $db->rollBack();
    }

    // Удаляем новые фотографии, если сохранение не удалось
    foreach ($uploadedFiles as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }

    $_SESSION['announcement_error'] = $e instanceof PDOException
        ? 'Не удалось сохранить объявление. Проверьте введённые данные.'
        : $e->getMessage();

    header(
        'Location: /frontend/pages/edit-announcement.php?id=' . $announcementId
    );
    exit;
}
