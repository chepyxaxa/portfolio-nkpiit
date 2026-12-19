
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
        tp.id,
        tp.title,
        tp.description,
        tp.created_at,

        (
            SELECT tpi.image_path
            FROM team_post_images tpi
            WHERE tpi.team_post_id = tp.id
            ORDER BY tpi.sort_order ASC, tpi.id ASC
            LIMIT 1
        ) AS cover_image,

        (
            SELECT u.first_name || ' ' || u.last_name
            FROM team_post_creators tpc
            JOIN users u ON u.id = tpc.user_id
            WHERE tpc.team_post_id = tp.id
            ORDER BY tpc.id ASC
            LIMIT 1
        ) AS creator_name

    FROM team_posts tp

    WHERE tp.status = 'published'
";

$params = [];

if ($search !== '') {
    $sql .= "
        AND (
            tp.title LIKE :search_title
            OR tp.description LIKE :search_description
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
            FROM team_post_categories tpc
            WHERE tpc.team_post_id = tp.id
              AND tpc.category_id IN (" . implode(', ', $placeholders) . ")
        )
    ";
}

$sql .= "
    ORDER BY tp.created_at DESC, tp.id DESC
";

$stmt = $db->prepare($sql);
$stmt->execute($params);

$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(
    $announcements,
    JSON_UNESCAPED_UNICODE
);
