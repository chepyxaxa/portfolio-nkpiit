
<?php

require_once __DIR__ . '/../backend/config/admin_check.php';
require_once __DIR__ . '/../backend/config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /admin/');
    exit;
}

// Проверяем защитный токен
$csrfToken = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrfToken)
) {
    http_response_code(403);
    exit('Ошибка проверки безопасности.');
}

$type = $_POST['type'] ?? '';
$id = (int) ($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';
$reason = trim($_POST['rejection_reason'] ?? '');
$source = $_POST['source'] ?? 'regular';

if (!in_array($type, ['project', 'announcement'], true) || $id <= 0) {
    http_response_code(400);
    exit('Некорректные данные.');
}

if (!in_array($action, ['approve', 'reject'], true)) {
    http_response_code(400);
    exit('Неизвестное действие.');
}

if (!in_array($source, ['regular', 'edited'], true)) {
    http_response_code(400);
    exit('Некорректный источник модерации.');
}

if ($action === 'reject' && $reason === '') {
    exit('Укажи причину отклонения.');
}

$table = $type === 'project' ? 'projects' : 'team_posts';

$database = new Database();
$db = $database->connect();

$status = $action === 'approve' ? 'published' : 'rejected';
$rejectionReason = $action === 'reject' ? $reason : null;

// Определяем, из какой очереди пришла публикация
$editedFlag = $source === 'edited' ? 1 : 0;

$stmt = $db->prepare("
    UPDATE {$table}
    SET
        status = :status,
        rejection_reason = :rejection_reason,
        moderated_by = :moderated_by,
        moderated_at = CURRENT_TIMESTAMP,
        updated_at = CURRENT_TIMESTAMP,
        is_edited = 0
    WHERE id = :id
      AND status = 'pending'
      AND is_edited = :is_edited
");

$stmt->execute([
    ':status' => $status,
    ':rejection_reason' => $rejectionReason,
    ':moderated_by' => $_SESSION['user_id'],
    ':id' => $id,
    ':is_edited' => $editedFlag
]);

if ($stmt->rowCount() === 0) {
    exit('Публикация не найдена или уже прошла модерацию.');
}

// Возвращаемся в ту очередь, из которой открыли публикацию
if ($source === 'edited') {
    $redirect = '/admin/edited.php';
} else {
    $redirect = $type === 'project'
        ? '/admin/projects.php'
        : '/admin/announcements.php';
}

header('Location: ' . $redirect);
exit;
