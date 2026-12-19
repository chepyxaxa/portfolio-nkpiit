<?php

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

$database = new Database();
$db = $database->connect();

$search = trim($_GET['search'] ?? '');

$categoryIds = $_GET['category_ids'] ?? [];

if (!is_array($categoryIds)) {
    $categoryIds = [];
}

$categoryIds = array_values(array_unique(array_filter(
    array_map('intval', $categoryIds),
    fn($id) => $id > 0
)));

$sql = "
    SELECT
        p.id,
        p.title,
        p.description,
        p.created_at,

        (
            SELECT pi.image_path
            FROM project_images pi
            WHERE pi.project_id = p.id
            ORDER BY pi.sort_order ASC, pi.id ASC
            LIMIT 1
        ) AS cover_image,

        (
            SELECT u.first_name || ' ' || u.last_name
            FROM project_creators pc
            JOIN users u ON u.id = pc.user_id
            WHERE pc.project_id = p.id
            ORDER BY pc.id ASC
            LIMIT 1
        ) AS creator_name

    FROM projects p

    WHERE p.status = 'published'
";

$params = [];

if ($search !== '') {
    $sql .= "
        AND (
            UNICODE_LOWER(p.title) LIKE UNICODE_LOWER(:search_title)
            OR UNICODE_LOWER(p.description) LIKE UNICODE_LOWER(:search_description)
        )
    ";

    $params[':search_title'] = '%' . $search . '%';
    $params[':search_description'] = '%' . $search . '%';
}

if (!empty($categoryIds)) {
    $placeholders = [];

    foreach ($categoryIds as $index => $id) {
        $placeholder = ':category_' . $index;
        $placeholders[] = $placeholder;
        $params[$placeholder] = $id;
    }

    $sql .= "
        AND EXISTS (
            SELECT 1
            FROM project_categories pc
            WHERE pc.project_id = p.id
              AND pc.category_id IN (" . implode(', ', $placeholders) . ")
        )
    ";
}

$sql .= "
    ORDER BY p.created_at DESC, p.id DESC
";

$stmt = $db->prepare($sql);
$stmt->execute($params);

$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(
    $projects,
    JSON_UNESCAPED_UNICODE
);
