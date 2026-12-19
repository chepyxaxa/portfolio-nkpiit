
<?php

require_once __DIR__ . '/auth_check.php';

// Проверяем, является ли пользователь администратором
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    exit('Доступ запрещён.');
}
