<?php

require_once __DIR__ . '/../config/auth_check.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

$database = new Database();
$db = $database->connect();

$search = trim($_GET['q'] ?? '');

if (strlen($search) < 1) {
    echo json_encode([]);
    exit;
}

$stmt = $db->prepare("
    SELECT id, first_name, last_name, specialty
    FROM users
    WHERE is_blocked = 0
      AND (
          UNICODE_LOWER(first_name) LIKE UNICODE_LOWER(:search)
          OR UNICODE_LOWER(last_name) LIKE UNICODE_LOWER(:search)
          OR UNICODE_LOWER(first_name || ' ' || last_name) LIKE UNICODE_LOWER(:search)
      )
    ORDER BY first_name, last_name
    LIMIT 10
");

$stmt->execute([
    'search' => '%' . $search . '%'
]);

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(
    $users,
    JSON_UNESCAPED_UNICODE
);
