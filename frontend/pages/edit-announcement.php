<?php

require_once __DIR__ . '/../../backend/config/auth_check.php';
require_once __DIR__ . '/../../backend/config/database.php';

$database = new Database();
$db = $database->connect();

$announcementId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$announcementId || $announcementId <= 0) {
    header('Location: /frontend/pages/announcements.php');
    exit;
}

// Получаем объявление. Редактировать может только его автор.
$stmt = $db->prepare("
    SELECT *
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
    http_response_code(404);
    exit('Объявление не найдено или у вас нет доступа к его редактированию.');
}


// ========================================
// ПОЛУЧЕНИЕ ДАННЫХ
// ========================================

// Категории
$categories = $db->query("
    SELECT id, name
    FROM categories
    ORDER BY name
")->fetchAll(PDO::FETCH_ASSOC);


// Выбранные категории
$stmt = $db->prepare("
    SELECT category_id
    FROM team_post_categories
    WHERE team_post_id = :id
");

$stmt->execute([':id' => $announcementId]);

$selectedCategories = $stmt->fetchAll(PDO::FETCH_COLUMN);


// Создатели
$stmt = $db->prepare("
    SELECT
        u.id,
        u.first_name,
        u.last_name,
        u.specialty
    FROM team_post_creators tpc
    JOIN users u ON u.id = tpc.user_id
    WHERE tpc.team_post_id = :id
    ORDER BY u.first_name, u.last_name
");

$stmt->execute([':id' => $announcementId]);

$creators = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Участники
$stmt = $db->prepare("
    SELECT
        u.id,
        u.first_name,
        u.last_name,
        u.specialty
    FROM team_post_members tpm
    JOIN users u ON u.id = tpm.user_id
    WHERE tpm.team_post_id = :id
    ORDER BY u.first_name, u.last_name
");

$stmt->execute([':id' => $announcementId]);

$members = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Фотографии
$stmt = $db->prepare("
    SELECT id, image_path, sort_order
    FROM team_post_images
    WHERE team_post_id = :id
    ORDER BY sort_order ASC, id ASC
");

$stmt->execute([':id' => $announcementId]);

$images = $stmt->fetchAll(PDO::FETCH_ASSOC);


// ========================================
// ПОДГОТОВКА ДАННЫХ ДЛЯ JAVASCRIPT
// ========================================

function escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$jsonFlags = (
    JSON_UNESCAPED_UNICODE |
    JSON_HEX_TAG |
    JSON_HEX_APOS |
    JSON_HEX_QUOT |
    JSON_HEX_AMP
);

$initialCreators = array_map(
    fn($user) => [
        'id' => (int) $user['id'],
        'first_name' => $user['first_name'],
        'last_name' => $user['last_name'],
        'specialty' => $user['specialty']
    ],
    $creators
);

$initialMembers = array_map(
    fn($user) => [
        'id' => (int) $user['id'],
        'first_name' => $user['first_name'],
        'last_name' => $user['last_name'],
        'specialty' => $user['specialty']
    ],
    $members
);

$initialImages = array_map(
    fn($image) => [
        'type' => 'existing',
        'id' => (int) $image['id'],
        'src' => '/' . ltrim($image['image_path'], '/'),
        'name' => basename($image['image_path'])
    ],
    $images
);

?>

<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Редактирование объявления</title>

    <link rel="stylesheet" href="/frontend/assets/css/style.css">
</head>

<body>

<div class="project-top">

    <?php require_once __DIR__ . '/../partials/header.php'; ?>

    <div class="project-decoration">
        <img
            src="/frontend/assets/images/create.svg"
            alt=""
        >
    </div>

</div>


<main class="create-project-page create-announcement-page edit-announcement-page">

    <?php if (!empty($_SESSION['announcement_error'])): ?>

        <div class="create-project-message error">
            <?= escape($_SESSION['announcement_error']) ?>
        </div>

        <?php unset($_SESSION['announcement_error']); ?>

    <?php endif; ?>


    <div class="edit-announcement-top">

        <a
            href="/frontend/pages/announcement.php?id=<?= (int) $announcementId ?>"
            class="project-back-link"
        >
            <span>←</span>
            Назад к объявлению
        </a>

    </div>


    <form
        id="edit-announcement-form"
        class="create-project-form edit-announcement-form"
        action="/backend/actions/update-announcement.php"
        method="POST"
        enctype="multipart/form-data"
    >

        <input
            type="hidden"
            name="announcement_id"
            value="<?= (int) $announcementId ?>"
        >


        <!-- Название -->

        <div class="create-project-field">

            <label for="title">
                Название объявления
            </label>

            <input
                type="text"
                id="title"
                name="title"
                value="<?= escape($announcement['title']) ?>"
                required
                maxlength="255"
            >

        </div>


        <!-- Описание -->

        <div class="create-project-field">

            <label for="description">
                Описание идеи
            </label>

            <textarea
                id="description"
                name="description"
                required
                rows="6"
            ><?= escape($announcement['description']) ?></textarea>

        </div>


        <!-- Создатели -->

        <div class="create-project-field">

            <label for="creator-search">
                Создатели объявления
            </label>

            <input
                type="text"
                id="creator-search"
                placeholder="Начните вводить имя или фамилию"
                autocomplete="off"
            >

            <div
                id="creator-results"
                class="create-project-results"
            ></div>

            <div
                id="selected-creators"
                class="create-project-selected-members edit-announcement-selected"
            ></div>

        </div>


        <!-- Участники -->

        <div class="create-project-field">

            <label for="member-search">
                Участники команды
                <span class="edit-project-optional">(необязательно)</span>
            </label>

            <input
                type="text"
                id="member-search"
                placeholder="Найдите участника"
                autocomplete="off"
            >

            <div
                id="member-results"
                class="create-project-results"
            ></div>

            <div
                id="selected-members"
                class="create-project-selected-members edit-announcement-selected"
            ></div>

        </div>


        <!-- Категории -->

        <div class="create-project-field">

            <p class="create-project-label">
                Категории объявления
            </p>

            <div class="create-project-categories">

                <?php foreach ($categories as $category): ?>

                    <label class="create-project-category">

                        <input
                            type="checkbox"
                            name="categories[]"
                            value="<?= (int) $category['id'] ?>"
                            <?= in_array($category['id'], $selectedCategories) ? 'checked' : '' ?>
                        >

                        <span>
                            <?= escape($category['name']) ?>
                        </span>

                    </label>

                <?php endforeach; ?>

            </div>

        </div>


        <!-- Кого ищет команда -->

        <div class="create-project-field">

            <label for="needed_people">
                Кого ищет команда
            </label>

            <textarea
                id="needed_people"
                name="needed_people"
                required
                rows="4"
            ><?= escape($announcement['needed_people']) ?></textarea>

        </div>


        <!-- Фотографии -->

        <div class="create-project-field edit-announcement-images">

            <p class="create-project-label">
                Фотографии объявления
            </p>

            <p class="create-project-hint">
                Первое изображение станет обложкой объявления.
                Можно добавить до 10 изображений.
                Перетаскивайте фотографии, чтобы изменить их порядок.
            </p>

            <label
                for="new-images"
                class="create-project-upload edit-announcement-upload"
            >

                <span class="create-project-upload-icon">+</span>

                <span class="create-project-upload-title">
                    Добавить фотографии
                </span>

                <span class="create-project-upload-description">
                    Выберите изображения с устройства.
                </span>

                <span class="create-project-upload-hint">
                    JPG, PNG, WEBP, GIF
                </span>

                <input
                    type="file"
                    id="new-images"
                    class="create-project-file-input"
                    name="new_images[]"
                    accept="image/jpeg,image/png,image/webp,image/gif"
                    multiple
                >

            </label>


            <div
                id="image-preview"
                class="create-project-image-preview"
            ></div>

            <div id="image-order-fields"></div>

        </div>


        <!-- Сохранение -->

        <button
            type="submit"
            class="create-project-submit"
        >
            Сохранить изменения
        </button>

    </form>

</main>


<script>

// ========================================
// ОБЩИЕ НАСТРОЙКИ
// ========================================

const searchUrl = '/backend/actions/search-users.php';

const form = document.getElementById('edit-announcement-form');


// ========================================
// ПОИСК И ВЫБОР ПОЛЬЗОВАТЕЛЕЙ
// ========================================

function createUserPicker({
    searchId,
    resultsId,
    selectedId,
    inputName,
    initialUsers,
    removeLabel
}) {
    const searchInput = document.getElementById(searchId);
    const resultsContainer = document.getElementById(resultsId);
    const selectedContainer = document.getElementById(selectedId);

    const users = new Map(
        initialUsers.map(user => [String(user.id), user])
    );


    // Отображение выбранных пользователей

    function render() {
        selectedContainer.innerHTML = '';

        users.forEach(user => {
            const item = document.createElement('div');

            const name = document.createElement('span');

            name.className = 'create-project-member-name';
            name.textContent = user.first_name + ' ' + user.last_name;


            const hidden = document.createElement('input');

            hidden.type = 'hidden';
            hidden.name = inputName;
            hidden.value = user.id;


            const remove = document.createElement('button');

            remove.type = 'button';
            remove.className = 'create-project-member-remove';
            remove.textContent = '×';
            remove.setAttribute('aria-label', removeLabel);

            remove.addEventListener('click', () => {
                users.delete(String(user.id));
                render();
            });


            item.append(name, hidden, remove);

            selectedContainer.appendChild(item);
        });
    }


    // Поиск пользователей

    searchInput.addEventListener('input', async () => {
        const query = searchInput.value.trim();

        resultsContainer.innerHTML = '';

        if (!query) {
            return;
        }

        try {
            const response = await fetch(
                searchUrl + '?q=' + encodeURIComponent(query)
            );

            if (!response.ok) {
                throw new Error('Ошибка поиска пользователей');
            }

            const foundUsers = await response.json();

            // Не показываем результаты устаревшего запроса.
            if (searchInput.value.trim() !== query) {
                return;
            }

            foundUsers.forEach(user => {
                if (users.has(String(user.id))) {
                    return;
                }

                const option = document.createElement('button');

                option.type = 'button';
                option.textContent =
                    user.first_name + ' ' + user.last_name;

                option.addEventListener('click', () => {
                    users.set(String(user.id), user);

                    searchInput.value = '';
                    resultsContainer.innerHTML = '';

                    render();
                });

                resultsContainer.appendChild(option);
            });

        } catch (error) {
            console.error(error);
        }
    });


    render();

    return users;
}


// Создатели

const creators = createUserPicker({
    searchId: 'creator-search',
    resultsId: 'creator-results',
    selectedId: 'selected-creators',
    inputName: 'creators[]',
    initialUsers: <?= json_encode($initialCreators, $jsonFlags) ?>,
    removeLabel: 'Удалить создателя'
});


// Участники

const members = createUserPicker({
    searchId: 'member-search',
    resultsId: 'member-results',
    selectedId: 'selected-members',
    inputName: 'members[]',
    initialUsers: <?= json_encode($initialMembers, $jsonFlags) ?>,
    removeLabel: 'Удалить участника'
});


// ========================================
// ФОТОГРАФИИ
// ========================================

const imagesInput = document.getElementById('new-images');
const imagePreview = document.getElementById('image-preview');
const imageOrderFields = document.getElementById('image-order-fields');


// Существующие фотографии и новые файлы

let imageItems = <?= json_encode($initialImages, $jsonFlags) ?>;

let draggedCard = null;
let activePointerId = null;

let imageObjectUrls = [];


// ========================================
// ДОБАВЛЕНИЕ ФОТОГРАФИЙ
// ========================================

imagesInput.addEventListener('change', () => {
    const files = Array.from(imagesInput.files);

    files.forEach(file => {
        if (!file.type.startsWith('image/')) {
            return;
        }

        if (imageItems.length >= 10) {
            return;
        }

        imageItems.push({
            type: 'new',
            file: file,
            name: file.name
        });
    });

    renderImages();

    imagesInput.value = '';
});


// ========================================
// УДАЛЕНИЕ ФОТОГРАФИИ
// ========================================

function removeImage(index) {
    imageItems.splice(index, 1);

    renderImages();
}


// ========================================
// ПЕРЕТАСКИВАНИЕ ФОТОГРАФИЙ
// ========================================

function startDragging(event, card, image) {
    if (event.button !== 0 && event.pointerType === 'mouse') {
        return;
    }

    event.preventDefault();

    draggedCard = card;
    activePointerId = event.pointerId;

    card.style.opacity = '0.35';

    image.setPointerCapture(event.pointerId);
}


function moveDragging(event) {
    if (!draggedCard || event.pointerId !== activePointerId) {
        return;
    }

    const element = document.elementFromPoint(
        event.clientX,
        event.clientY
    );

    const targetCard = element
        ? element.closest('.sortable-image-card')
        : null;

    if (
        !targetCard ||
        targetCard === draggedCard ||
        !imagePreview.contains(targetCard)
    ) {
        return;
    }

    const rect = targetCard.getBoundingClientRect();

    const insertAfter =
        event.clientY > rect.top + rect.height / 2;

    if (insertAfter) {
        imagePreview.insertBefore(
            draggedCard,
            targetCard.nextElementSibling
        );
    } else {
        imagePreview.insertBefore(
            draggedCard,
            targetCard
        );
    }
}


function finishDragging(event) {
    if (!draggedCard || event.pointerId !== activePointerId) {
        return;
    }

    draggedCard.style.opacity = '1';

    // Получаем новый порядок фотографий из DOM.
    const reorderedItems = Array.from(imagePreview.children).map(card => {
        return imageItems[Number(card.dataset.itemIndex)];
    });

    imageItems = reorderedItems;

    draggedCard = null;
    activePointerId = null;

    renderImages();
}


// ========================================
// ОТОБРАЖЕНИЕ ФОТОГРАФИЙ
// ========================================

function renderImages() {

    // Освобождаем предыдущие временные адреса изображений.

    imageObjectUrls.forEach(url => {
        URL.revokeObjectURL(url);
    });

    imageObjectUrls = [];


    imagePreview.innerHTML = '';
    imageOrderFields.innerHTML = '';

    const dataTransfer = new DataTransfer();

    let newFileIndex = 0;


    imageItems.forEach((item, index) => {

        // Карточка

        const card = document.createElement('div');

        card.className = 'create-project-image-item sortable-image-card';
        card.dataset.itemIndex = String(index);


        // Изображение

        const image = document.createElement('img');

        if (item.type === 'existing') {
            image.src = item.src;
        } else {
            const objectUrl = URL.createObjectURL(item.file);

            imageObjectUrls.push(objectUrl);

            image.src = objectUrl;
        }

        image.alt = 'Фотография объявления';
        image.draggable = false;

        card.appendChild(image);


        // Кнопка удаления

        const removeButton = document.createElement('button');

        removeButton.type = 'button';
        removeButton.className = 'create-project-image-remove';
        removeButton.textContent = '×';
        removeButton.setAttribute('aria-label', 'Удалить фотографию');

        removeButton.addEventListener('click', () => {
            removeImage(index);
        });

        card.appendChild(removeButton);


        // Скрытое поле с порядком фотографии

        const hidden = document.createElement('input');

        hidden.type = 'hidden';
        hidden.name = 'image_order[]';

        if (item.type === 'existing') {
            hidden.value = 'existing:' + item.id;
        } else {
            hidden.value = 'new:' + newFileIndex;

            dataTransfer.items.add(item.file);

            newFileIndex++;
        }

        imageOrderFields.appendChild(hidden);


        // Обработчики перетаскивания

        image.addEventListener('pointerdown', event => {
            startDragging(event, card, image);
        });

        image.addEventListener('pointermove', moveDragging);

        image.addEventListener('pointerup', finishDragging);

        image.addEventListener('pointercancel', finishDragging);


        imagePreview.appendChild(card);
    });


    // Передаём новые фотографии в форму.

    imagesInput.files = dataTransfer.files;
}


// Первоначальное отображение фотографий.

renderImages();


// ========================================
// ПРОВЕРКА ПЕРЕД ОТПРАВКОЙ
// ========================================

form.addEventListener('submit', event => {

    if (creators.size === 0) {
        event.preventDefault();

        alert('Выберите хотя бы одного создателя объявления.');

        return;
    }

    if (imageItems.length > 10) {
        event.preventDefault();

        alert('Можно добавить не более 10 изображений.');
    }

});

</script>


<?php require_once __DIR__ . '/../partials/footer.php'; ?>

</body>
</html>