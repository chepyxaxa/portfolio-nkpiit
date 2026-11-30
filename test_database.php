<?php

require_once __DIR__ . '/backend/config/database.php';

$database = new Database();
$db = $database->connect();

$directions = $db->query('SELECT * FROM directions')->fetchAll();
$categories = $db->query('SELECT * FROM categories')->fetchAll();

echo '<h2>Направления</h2>';

foreach ($directions as $direction) {
    echo '<p>' . htmlspecialchars($direction['name']) . '</p>';
}

echo '<h2>Категории</h2>';

foreach ($categories as $category) {
    echo '<p>' . htmlspecialchars($category['name']) . '</p>';
}