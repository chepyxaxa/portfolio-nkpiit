<?php

require_once __DIR__ . '/backend/config/database.php';

$database = new Database();
$db = $database->connect();

$categories = $db->query("
    SELECT id, name
    FROM categories
    ORDER BY CASE name
        WHEN 'Веб-сайты' THEN 1
        WHEN 'Мобильные приложения' THEN 2
        WHEN 'Дизайн и графика' THEN 3
        WHEN 'UI/UX и интерфейсы' THEN 4
        WHEN 'Фирменный стиль' THEN 5
        WHEN 'Иллюстрации' THEN 6
        WHEN 'Рисунок и живопись' THEN 7
        WHEN 'Постеры и афиши' THEN 8
        WHEN 'Дизайн упаковки' THEN 9
        WHEN 'Дизайн продуктов' THEN 10
        WHEN '3D-модели и визуализация' THEN 11
        WHEN 'Игры' THEN 12
        WHEN 'Печатная продукция' THEN 13
        WHEN 'Фотография' THEN 14
        WHEN 'Презентации и инфографика' THEN 15
        WHEN 'Другое' THEN 16
        ELSE 17
    END
")->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Портфолио НКПиИТ</title>
    <link rel="stylesheet" href="/frontend/assets/css/style.css">
</head>
<body>

    <div class="home-top">

        <?php require_once __DIR__ . '/frontend/partials/header.php'; ?>

        <section class="hero">
            <img
                src="/frontend/assets/images/hero-decoration.svg"
                class="hero-decoration"
                alt="иди к своей цели"
            >

            <div class="hero-content">
                <h1 class="hero-title">Create your own future</h1>

                <a href="/frontend/pages/create-project.php" class="hero-button">
                    <span>Создать проект</span>
                    <span class="hero-button-arrow">⟶</span>
                </a>
            </div>
        </section>

    </div>

    <main class="home-content">

        <section class="projects-section">

            <div class="search-wrapper">
                <input
                    type="search"
                    id="project-search"
                    class="project-search"
                    placeholder="Найти"
                    aria-label="Поиск проектов"
                >

                <button
                    type="button"
                    class="search-button"
                    aria-label="Найти проекты"
                >
                    <svg
                        width="22"
                        height="22"
                        viewBox="0 0 24 24"
                        fill="none"
                        xmlns="http://www.w3.org/2000/svg"
                    >
                        <circle
                            cx="10.8"
                            cy="10.8"
                            r="6.8"
                            stroke="currentColor"
                            stroke-width="1.8"
                        />
                        <path
                            d="M16 16L21 21"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                        />
                    </svg>
                </button>
            </div>

            <div class="categories-wrapper">

                <div class="categories-list" id="categories-list">

                    <?php foreach ($categories as $category): ?>
                        <button
                            type="button"
                            class="category-filter"
                            data-category-id="<?= (int) $category['id'] ?>"
                            data-category="<?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>"
                            aria-pressed="false"
                        >
                            <?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>
                        </button>
                    <?php endforeach; ?>

                </div>

            </div>

            <div class="projects-grid" id="projects-grid">
                <!-- Здесь появятся карточки проектов из базы данных -->
            </div>

        </section>

    </main>

    <script src="/frontend/assets/js/main.js"></script>

</body>
<?php require_once __DIR__ . '/frontend/partials/footer.php'; ?>
</html>

