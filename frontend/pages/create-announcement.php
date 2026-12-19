<?php

require_once __DIR__ . '/../../backend/config/auth_check.php';
require_once __DIR__ . '/../../backend/config/database.php';

$database = new Database();
$db = $database->connect();

// Получаем категории
$categories = $db->query("
    SELECT id, name
    FROM categories
    ORDER BY name
")->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Создать объявление</title>
    <link rel="stylesheet" href="/frontend/assets/css/style.css">
</head>
<body>

<div class="project-top create-project-top">
    <?php require_once __DIR__ . '/../partials/header.php'; ?>

    <div class="project-decoration">
        <img src="/frontend/assets/images/create.svg" alt="Create your own future">
    </div>
</div>

<main class="create-project-page create-announcement-page">

    <!-- Сообщения -->
    <?php if (!empty($_SESSION['announcement_success'])): ?>
        <p class="create-project-message success">
            <?= htmlspecialchars($_SESSION['announcement_success']) ?>
        </p>
        <?php unset($_SESSION['announcement_success']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['announcement_error'])): ?>
        <p class="create-project-message error">
            <?= htmlspecialchars($_SESSION['announcement_error']) ?>
        </p>
        <?php unset($_SESSION['announcement_error']); ?>
    <?php endif; ?>

    <!-- Форма -->
    <form
        class="create-project-form"
        action="/backend/actions/create-announcement.php"
        method="POST"
        enctype="multipart/form-data"
    >

        <!-- Название объявления -->
        <div class="create-project-field">
            <label for="title">Название объявления</label>

            <input
                type="text"
                id="title"
                name="title"
                required
                maxlength="255"
                placeholder="Введите название объявления"
            >
        </div>

        <!-- Описание идеи -->
        <div class="create-project-field">
            <label for="description">Описание идеи</label>

            <textarea
                id="description"
                name="description"
                required
                rows="6"
                placeholder="Расскажите о своей идее"
            ></textarea>
        </div>

        <!-- Создатели объявления -->
        <div class="create-project-field">
            <label for="creator-search">Создатели объявления</label>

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
                class="create-project-selected-members"
            ></div>
        </div>

        <!-- Участники команды -->
        <div class="create-project-field">
            <label for="member-search">
                Участники команды
                <span class="create-project-optional">(необязательно)</span>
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
                class="create-project-selected-members"
            ></div>
        </div>

        <!-- Категории объявления -->
        <div class="create-project-field">
            <p class="create-project-label">Категории объявления</p>

            <div class="create-project-categories">
                <?php foreach ($categories as $category): ?>
                    <label class="create-project-category">
                        <input
                            type="checkbox"
                            name="categories[]"
                            value="<?= (int) $category['id'] ?>"
                        >

                        <span>
                            <?= htmlspecialchars($category['name']) ?>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Кого ищет команда -->
        <div class="create-project-field">
            <label for="needed_people">Кого ищет команда</label>

            <textarea
                id="needed_people"
                name="needed_people"
                required
                rows="4"
                placeholder="Например: нужен дизайнер и два программиста"
            ></textarea>
        </div>

        <!-- Изображения объявления -->
        <div class="create-project-field">
            <label for="images">Изображения объявления</label>

            <label for="images" class="create-project-upload">
                <span class="create-project-upload-icon">+</span>

                <span class="create-project-upload-title">
                    Добавить изображения
                </span>

                <span class="create-project-upload-description">
                    Выберите фотографии для своего объявления.
                    Первое изображение станет обложкой.
                </span>

                <span class="create-project-upload-hint">
                    Можно добавить до 10 изображений.
                </span>
            </label>

            <input
                type="file"
                id="images"
                name="images[]"
                class="create-project-file-input"
                accept="image/jpeg,image/png,image/webp,image/gif"
                multiple
            >

            <div
                id="image-preview"
                class="create-project-image-preview"
            ></div>
        </div>

        <!-- Отправка -->
        <button type="submit" class="create-project-submit">
            Отправить на модерацию
            <span>→</span>
        </button>

    </form>

</main>

<script>
const searchUrl = '/backend/actions/search-users.php';


// ========================================
// СОЗДАТЕЛИ ОБЪЯВЛЕНИЯ
// ========================================

const creatorSearch = document.getElementById('creator-search');
const creatorResults = document.getElementById('creator-results');
const selectedCreators = document.getElementById('selected-creators');

const creators = new Map();

creatorSearch.addEventListener('input', async () => {
    const query = creatorSearch.value.trim();

    creatorResults.innerHTML = '';

    if (!query) return;

    const response = await fetch(
        searchUrl + '?q=' + encodeURIComponent(query)
    );

    const users = await response.json();

    users.forEach(user => {
        if (creators.has(user.id)) return;

        const option = document.createElement('button');

        option.type = 'button';
        option.textContent =
            user.first_name + ' ' + user.last_name;

        option.addEventListener('click', () => {
            creators.set(user.id, user);

            creatorSearch.value = '';
            creatorResults.innerHTML = '';

            renderCreators();
        });

        creatorResults.appendChild(option);
    });
});


function renderCreators() {
    selectedCreators.innerHTML = '';

    creators.forEach(user => {
        const item = document.createElement('div');

        const name = document.createElement('span');

        name.textContent =
            user.first_name + ' ' + user.last_name;

        const hidden = document.createElement('input');

        hidden.type = 'hidden';
        hidden.name = 'creators[]';
        hidden.value = user.id;

        const remove = document.createElement('button');

        remove.type = 'button';
        remove.className = 'create-project-selected-remove';
        remove.textContent = '×';
        remove.setAttribute('aria-label', 'Удалить создателя');

        remove.addEventListener('click', () => {
            creators.delete(user.id);
            renderCreators();
        });

        item.append(name, hidden, remove);

        selectedCreators.appendChild(item);
    });
}


// ========================================
// УЧАСТНИКИ КОМАНДЫ
// ========================================

const memberSearch = document.getElementById('member-search');
const memberResults = document.getElementById('member-results');
const selectedMembers = document.getElementById('selected-members');

const members = new Map();

memberSearch.addEventListener('input', async () => {
    const query = memberSearch.value.trim();

    memberResults.innerHTML = '';

    if (!query) return;

    const response = await fetch(
        searchUrl + '?q=' + encodeURIComponent(query)
    );

    const users = await response.json();

    users.forEach(user => {
        if (members.has(user.id)) return;

        const option = document.createElement('button');

        option.type = 'button';
        option.textContent =
            user.first_name + ' ' + user.last_name;

        option.addEventListener('click', () => {
            members.set(user.id, user);

            memberSearch.value = '';
            memberResults.innerHTML = '';

            renderMembers();
        });

        memberResults.appendChild(option);
    });
});


function renderMembers() {
    selectedMembers.innerHTML = '';

    members.forEach(user => {
        const item = document.createElement('div');

        const name = document.createElement('span');

        name.textContent =
            user.first_name + ' ' + user.last_name;

        const hidden = document.createElement('input');

        hidden.type = 'hidden';
        hidden.name = 'members[]';
        hidden.value = user.id;

        const remove = document.createElement('button');

        remove.type = 'button';
        remove.className = 'create-project-selected-remove';
        remove.textContent = '×';
        remove.setAttribute('aria-label', 'Удалить участника');

        remove.addEventListener('click', () => {
            members.delete(user.id);
            renderMembers();
        });

        item.append(name, hidden, remove);

        selectedMembers.appendChild(item);
    });
}


// ========================================
// ЗАГРУЗКА И УПРАВЛЕНИЕ ФОТОГРАФИЯМИ
// ========================================

const imagesInput = document.getElementById('images');
const imagePreview = document.getElementById('image-preview');

let selectedImages = new DataTransfer();
let imageObjectUrls = [];

let draggedCard = null;
let activePointerId = null;


imagesInput.addEventListener('change', () => {
    const newFiles = Array.from(imagesInput.files);

    newFiles.forEach(file => {
        if (!file.type.startsWith('image/')) return;

        const alreadyAdded = Array.from(selectedImages.files).some(
            existingFile =>
                existingFile.name === file.name &&
                existingFile.size === file.size &&
                existingFile.lastModified === file.lastModified
        );

        if (!alreadyAdded && selectedImages.files.length < 10) {
            selectedImages.items.add(file);
        }
    });

    updateImagePreview();
});


function removeImage(index) {
    const files = Array.from(selectedImages.files);

    files.splice(index, 1);

    const updatedImages = new DataTransfer();

    files.forEach(file => {
        updatedImages.items.add(file);
    });

    selectedImages = updatedImages;

    updateImagePreview();
}


function updateImagePreview() {
    imageObjectUrls.forEach(url => URL.revokeObjectURL(url));

    imageObjectUrls = [];
    imagePreview.innerHTML = '';

    Array.from(selectedImages.files).forEach((file, index) => {
        const card = document.createElement('div');

        card.className = 'create-project-image-item sortable-image-card';
        card.dataset.fileIndex = String(index);

        const image = document.createElement('img');

        const objectUrl = URL.createObjectURL(file);

        imageObjectUrls.push(objectUrl);

        image.src = objectUrl;
        image.alt = 'Изображение объявления ' + (index + 1);
        image.draggable = false;

        card.appendChild(image);

        // Удаление
        const removeButton = document.createElement('button');

        removeButton.type = 'button';
        removeButton.className = 'create-project-image-remove';
        removeButton.textContent = '×';
        removeButton.setAttribute('aria-label', 'Удалить изображение');

        removeButton.addEventListener('click', () => {
            removeImage(index);
        });

        card.appendChild(removeButton);

        // Перетаскивание фотографий
        image.addEventListener('pointerdown', event => {
            if (event.button !== 0 && event.pointerType === 'mouse') {
                return;
            }

            event.preventDefault();

            draggedCard = card;
            activePointerId = event.pointerId;

            card.style.opacity = '0.35';

            image.setPointerCapture(event.pointerId);
        });

        image.addEventListener('pointermove', event => {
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
                event.clientY > rect.top + rect.height / 2 ||
                (
                    Math.abs(event.clientY - (rect.top + rect.height / 2)) < rect.height / 2 &&
                    event.clientX > rect.left + rect.width / 2
                );

            if (insertAfter) {
                imagePreview.insertBefore(
                    draggedCard,
                    targetCard.nextElementSibling
                );
            } else {
                imagePreview.insertBefore(draggedCard, targetCard);
            }
        });

        function finishDragging(event) {
            if (!draggedCard || event.pointerId !== activePointerId) {
                return;
            }

            draggedCard.style.opacity = '1';

            const files = Array.from(selectedImages.files);

            const reorderedFiles = Array.from(imagePreview.children).map(
                card => files[Number(card.dataset.fileIndex)]
            );

            const updatedImages = new DataTransfer();

            reorderedFiles.forEach(file => {
                updatedImages.items.add(file);
            });

            selectedImages = updatedImages;

            draggedCard = null;
            activePointerId = null;

            updateImagePreview();
        }

        image.addEventListener('pointerup', finishDragging);
        image.addEventListener('pointercancel', finishDragging);

        imagePreview.appendChild(card);
    });

    // Передаём серверу фотографии в новом порядке
    imagesInput.files = selectedImages.files;
}


// ========================================
// ПРОВЕРКА СОЗДАТЕЛЕЙ ПЕРЕД ОТПРАВКОЙ
// ========================================

const form = document.querySelector('.create-project-form');

form.addEventListener('submit', event => {
    if (creators.size === 0) {
        event.preventDefault();

        alert('Выберите хотя бы одного создателя объявления.');
    }
});
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>

</body>
</html>