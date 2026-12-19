
<?php

require_once __DIR__ . '/../backend/config/admin_check.php';
require_once __DIR__ . '/../backend/config/database.php';

// Проверяем метод запроса
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Метод не поддерживается.');
}

// Получаем данные
$userId = (int) ($_POST['user_id'] ?? 0);
$action = $_POST['action'] ?? '';
$csrfToken = $_POST['csrf_token'] ?? '';

// Проверяем данные
if ($userId <= 0 || !in_array($action, ['block', 'unblock'], true)) {
    exit('Некорректный запрос.');
}

// Проверяем CSRF-токен
if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrfToken)
) {
    exit('Ошибка проверки безопасности. Обновите страницу.');
}

// Запрещаем блокировать собственный аккаунт
if ($userId === (int) $_SESSION['user_id']) {
    exit('Нельзя изменить статус блокировки собственного аккаунта.');
}

try {
    $database = new Database();
    $db = $database->connect();

    // Проверяем существование пользователя и его роль
    $statement = $db->prepare("
        SELECT id, role
        FROM users
        WHERE id = :id
        LIMIT 1
    ");

    $statement->execute([':id' => $userId]);
    $user = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        exit('Пользователь не найден.');
    }

    // Запрещаем блокировать другие аккаунты администраторов
    if ($user['role'] === 'admin') {
        exit('Нельзя изменить статус блокировки администратора.');
    }

    // Определяем новый статус
    $isBlocked = $action === 'block' ? 1 : 0;

    $statement = $db->prepare("
        UPDATE users
        SET is_blocked = :is_blocked
        WHERE id = :id
    ");

    $statement->execute([
        ':is_blocked' => $isBlocked,
        ':id' => $userId
    ]);

    header('Location: /frontend/pages/user-profile.php?id=' . $userId);
    exit;

} catch (Throwable $e) {
    exit(
        'Ошибка при изменении статуса пользователя: ' .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')
    );
}
