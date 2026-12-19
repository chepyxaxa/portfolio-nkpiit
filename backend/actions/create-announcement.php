
<?php

require_once __DIR__ . '/../config/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /frontend/pages/create-announcement.php');
    exit;
}

$database = new Database();
$db = $database->connect();

$uploadedFiles = [];

// ========================================
// ПРЕОБРАЗОВАНИЕ ID В МАССИВ
// ========================================

function getIds($value): array
{
    if (!is_array($value)) {
        return [];
    }

    $ids = array_map('intval', $value);
    $ids = array_filter($ids, fn($id) => $id > 0);

    return array_values(array_unique($ids));
}

try {

    // ========================================
    // 0. ПРОВЕРЯЕМ БЛОКИРОВКУ ПОЛЬЗОВАТЕЛЯ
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
            'Ваша возможность создавать публикации ограничена.'
        );
    }


    // ========================================
    // 1. ПОЛУЧАЕМ ДАННЫЕ ФОРМЫ
    // ========================================

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $neededPeople = trim($_POST['needed_people'] ?? '');

    $authorId = (int) $_SESSION['user_id'];

    $creators = getIds($_POST['creators'] ?? []);
    $members = getIds($_POST['members'] ?? []);
    $categoryIds = getIds($_POST['categories'] ?? []);


    // ========================================
    // 2. ПРОВЕРЯЕМ ОБЯЗАТЕЛЬНЫЕ ПОЛЯ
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
        throw new Exception('Выберите хотя бы одного создателя объявления.');
    }

    if (empty($categoryIds)) {
        throw new Exception('Выберите хотя бы одну категорию объявления.');
    }


    // ========================================
    // 3. ПРОВЕРЯЕМ КАТЕГОРИИ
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
        throw new Exception('Одна из выбранных категорий не найдена.');
    }


    // ========================================
    // 4. ПРОВЕРЯЕМ СОЗДАТЕЛЕЙ И УЧАСТНИКОВ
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
    // 5. ПРОВЕРЯЕМ ФОТОГРАФИИ
    // ========================================

    $images = [];

    if (isset($_FILES['images'])) {

        $files = $_FILES['images'];

        if (!is_array($files['name'])) {
            throw new Exception(
                'Некорректный формат загруженных фотографий.'
            );
        }

        $fileCount = count($files['name']);

        if ($fileCount > 10) {
            throw new Exception(
                'Можно добавить не более 10 фотографий.'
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
                    'Не удалось загрузить одну из фотографий.'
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

            $images[] = [
                'tmp_name' => $files['tmp_name'][$i],
                'extension' => $allowedTypes[$mimeType]
            ];
        }
    }


    // ========================================
    // 6. ПРОВЕРЯЕМ ПАПКУ ДЛЯ ФОТОГРАФИЙ
    // ========================================

    $uploadDirectory = __DIR__ . '/../../uploads/team_posts/';

    if (!empty($images) && !is_dir($uploadDirectory)) {
        throw new Exception(
            'Папка для фотографий объявлений не найдена.'
        );
    }


    // ========================================
    // 7. СОХРАНЯЕМ ОБЪЯВЛЕНИЕ
    // ========================================

    $db->beginTransaction();

    $stmt = $db->prepare("
        INSERT INTO team_posts (
            author_id,
            title,
            description,
            needed_people,
            status
        )
        VALUES (?, ?, ?, ?, 'pending')
    ");

    $stmt->execute([
        $authorId,
        $title,
        $description,
        $neededPeople
    ]);

    $teamPostId = (int) $db->lastInsertId();


    // ========================================
    // 8. СОХРАНЯЕМ КАТЕГОРИИ
    // ========================================

    $stmt = $db->prepare("
        INSERT INTO team_post_categories (
            team_post_id,
            category_id
        )
        VALUES (?, ?)
    ");

    foreach ($categoryIds as $categoryId) {
        $stmt->execute([
            $teamPostId,
            $categoryId
        ]);
    }


    // ========================================
    // 9. СОХРАНЯЕМ СОЗДАТЕЛЕЙ
    // ========================================

    $stmt = $db->prepare("
        INSERT INTO team_post_creators (
            team_post_id,
            user_id
        )
        VALUES (?, ?)
    ");

    foreach ($creators as $userId) {
        $stmt->execute([
            $teamPostId,
            $userId
        ]);
    }


    // ========================================
    // 10. СОХРАНЯЕМ УЧАСТНИКОВ КОМАНДЫ
    // ========================================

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
                $teamPostId,
                $userId
            ]);
        }
    }


    // ========================================
    // 11. СОХРАНЯЕМ ФОТОГРАФИИ
    // ========================================

    if (!empty($images)) {

        $stmt = $db->prepare("
            INSERT INTO team_post_images (
                team_post_id,
                image_path,
                sort_order
            )
            VALUES (?, ?, ?)
        ");

        $sortOrder = 1;

        foreach ($images as $image) {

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

            $imagePath = 'uploads/team_posts/' . $fileName;

            $stmt->execute([
                $teamPostId,
                $imagePath,
                $sortOrder
            ]);

            $sortOrder++;
        }
    }


    // ========================================
    // 12. ЗАВЕРШАЕМ СОХРАНЕНИЕ
    // ========================================

    $db->commit();

    $_SESSION['announcement_success'] =
        'Объявление успешно отправлено на модерацию!';

    header('Location: /frontend/pages/create-announcement.php');
    exit;


} catch (Throwable $e) {

    error_log('ОШИБКА СОЗДАНИЯ ОБЪЯВЛЕНИЯ: ' . $e->getMessage());

    if ($db->inTransaction()) {
        $db->rollBack();
    }

    // Удаляем фотографии, если сохранение не удалось
    foreach ($uploadedFiles as $file) {
        if (file_exists($file)) {
            unlink($file);
        }
    }

    $_SESSION['announcement_error'] = $e instanceof PDOException
        ? 'Не удалось сохранить объявление. Проверьте введённые данные.'
        : $e->getMessage();

    header('Location: /frontend/pages/create-announcement.php');
    exit;
}
