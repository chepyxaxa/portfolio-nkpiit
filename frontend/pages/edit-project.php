<?php

require_once __DIR__ . '/../../backend/config/auth_check.php';
require_once __DIR__ . '/../../backend/config/database.php';

$database = new Database();
$db = $database->connect();

$projectId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$userId = (int) $_SESSION['user_id'];

$projectQuery = $db->prepare("
    SELECT *
    FROM projects
    WHERE id = :id AND author_id = :author_id
");

$projectQuery->execute([
    ':id' => $projectId,
    ':author_id' => $userId
]);

$project = $projectQuery->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    header('Location: /index.php');
    exit;
}

$categories = $db->query("
    SELECT id, name
    FROM categories
    ORDER BY name
")->fetchAll(PDO::FETCH_ASSOC);

$categoryQuery = $db->prepare("
    SELECT category_id
    FROM project_categories
    WHERE project_id = :project_id
");

$categoryQuery->execute([':project_id' => $projectId]);

$selectedCategories = array_map(
    'intval',
    $categoryQuery->fetchAll(PDO::FETCH_COLUMN)
);

$creatorQuery = $db->prepare("
    SELECT u.id, u.first_name, u.last_name
    FROM project_creators pc
    JOIN users u ON u.id = pc.user_id
    WHERE pc.project_id = :project_id
    LIMIT 1
");

$creatorQuery->execute([':project_id' => $projectId]);
$creator = $creatorQuery->fetch(PDO::FETCH_ASSOC);

$membersQuery = $db->prepare("
    SELECT u.id, u.first_name, u.last_name, pm.project_role
    FROM project_members pm
    JOIN users u ON u.id = pm.user_id
    WHERE pm.project_id = :project_id
");

$membersQuery->execute([':project_id' => $projectId]);
$members = $membersQuery->fetchAll(PDO::FETCH_ASSOC);

$imagesQuery = $db->prepare("
    SELECT id, image_path, sort_order
    FROM project_images
    WHERE project_id = :project_id
    ORDER BY sort_order ASC
");

$imagesQuery->execute([':project_id' => $projectId]);
$images = $imagesQuery->fetchAll(PDO::FETCH_ASSOC);

$membersJson = json_encode(
    $members,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактировать проект</title>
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

<main class="create-project-page edit-project-page">

    <?php if (!empty($_SESSION['project_error'])): ?>
        <div class="create-project-message error">
            <?= htmlspecialchars($_SESSION['project_error']) ?>
        </div>
        <?php unset($_SESSION['project_error']); ?>
    <?php endif; ?>

    <form
        action="/backend/actions/update-project.php"
        method="POST"
        enctype="multipart/form-data"
        id="edit-project-form"
        class="create-project-form"
    >

        <input
            type="hidden"
            name="project_id"
            value="<?= (int) $project['id'] ?>"
        >

        <!-- Название проекта -->
        <div class="create-project-field">
            <label for="title">Название проекта</label>

            <input
                type="text"
                id="title"
                name="title"
                required
                maxlength="255"
                value="<?= htmlspecialchars($project['title']) ?>"
            >
        </div>

        <!-- Описание проекта -->
        <div class="create-project-field">
            <label for="description">Описание проекта</label>

            <textarea
                id="description"
                name="description"
                required
                rows="6"
            ><?= htmlspecialchars($project['description']) ?></textarea>
        </div>

        <!-- Категории проекта -->
        <div class="create-project-field">
            <p class="edit-project-field-title">Категории проекта</p>

            <div class="create-project-categories">
                <?php foreach ($categories as $category): ?>
                    <label class="create-project-category">
                        <input
                            type="checkbox"
                            name="categories[]"
                            value="<?= (int) $category['id'] ?>"
                            <?= in_array(
                                (int) $category['id'],
                                $selectedCategories,
                                true
                            ) ? 'checked' : '' ?>
                        >

                        <span><?= htmlspecialchars($category['name']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Создатель проекта -->
        <div class="create-project-field">
            <label for="creator-search">Кто создал проект</label>

            <input
                type="text"
                id="creator-search"
                placeholder="Начните вводить имя или фамилию"
                autocomplete="off"
                required
                value="<?= htmlspecialchars(
                    $creator
                        ? $creator['first_name'] . ' ' . $creator['last_name']
                        : ''
                ) ?>"
            >

            <input
                type="hidden"
                name="creator_id"
                id="creator_id"
                value="<?= $creator ? (int) $creator['id'] : '' ?>"
            >

            <div id="creator-results" class="create-project-results"></div>

            <div id="selected-creator" class="create-project-selected-members">
                <?php if ($creator): ?>
                    <div>
                        <span>
                            <?= htmlspecialchars(
                                $creator['first_name'] . ' ' . $creator['last_name']
                            ) ?>
                        </span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Участники проекта -->
        <div class="create-project-field">
            <label for="member-search">
                Участники проекта
                <span class="edit-project-optional">(необязательно)</span>
            </label>

            <input
                type="text"
                id="member-search"
                placeholder="Найдите участника"
                autocomplete="off"
            >

            <div id="member-results" class="create-project-results"></div>

            <div id="selected-members" class="create-project-selected-members"></div>
        </div>

        <!-- Изображения проекта -->
        <div class="create-project-field">
            <p class="edit-project-field-title">Изображения проекта</p>

            <label for="images" class="create-project-upload">
                Добавить фотографии
            </label>

            <input
                type="file"
                id="images"
                name="new_images[]"
                class="create-project-file-input"
                accept="image/jpeg,image/png,image/webp,image/gif"
                multiple
            >

            <div
                id="image-preview"
                class="create-project-image-preview"
            ></div>

            <div id="image-order-fields"></div>
        </div>

        <button type="submit" class="create-project-submit">
            Сохранить
        </button>

    </form>

</main>

<script>
const searchUrl = '/backend/actions/search-users.php';


// ========================================
// ПОИСК СОЗДАТЕЛЯ
// ========================================

const creatorSearch = document.getElementById('creator-search');
const creatorResults = document.getElementById('creator-results');
const creatorId = document.getElementById('creator_id');
const selectedCreator = document.getElementById('selected-creator');

creatorSearch.addEventListener('input', async () => {
    const query = creatorSearch.value.trim();

    creatorId.value = '';
    selectedCreator.innerHTML = '';
    creatorResults.innerHTML = '';

    if (!query) return;

    const response = await fetch(
        searchUrl + '?q=' + encodeURIComponent(query)
    );

    const users = await response.json();

    users.forEach(user => {
        const option = document.createElement('button');

        option.type = 'button';
        option.textContent =
            user.first_name + ' ' + user.last_name;

        option.addEventListener('click', () => {
            creatorId.value = user.id;

            creatorSearch.value =
                user.first_name + ' ' + user.last_name;

            const item = document.createElement('div');
            const name = document.createElement('span');

            name.textContent =
                user.first_name + ' ' + user.last_name;

            item.appendChild(name);

            selectedCreator.innerHTML = '';
            selectedCreator.appendChild(item);

            creatorResults.innerHTML = '';
        });

        creatorResults.appendChild(option);
    });
});


// ========================================
// ПОИСК И ОТОБРАЖЕНИЕ УЧАСТНИКОВ
// ========================================

const memberSearch = document.getElementById('member-search');
const memberResults = document.getElementById('member-results');
const selectedMembers = document.getElementById('selected-members');

const members = new Map();

const initialMembers = <?= $membersJson ?: '[]' ?>;

initialMembers.forEach(user => {
    members.set(String(user.id), user);
});


function renderMembers() {
    selectedMembers.innerHTML = '';

    members.forEach(user => {
        const item = document.createElement('div');

        const name = document.createElement('span');

        name.textContent =
            user.first_name + ' ' + user.last_name;

        const role = document.createElement('input');

        role.type = 'text';
        role.name = 'member_roles[' + user.id + ']';
        role.placeholder = 'Роль участника';
        role.required = true;
        role.value = user.project_role || '';

        const remove = document.createElement('button');

        remove.type = 'button';
        remove.className = 'create-project-selected-remove';
        remove.textContent = '×';
        remove.setAttribute('aria-label', 'Удалить участника');

        remove.addEventListener('click', () => {
            members.delete(String(user.id));
            renderMembers();
        });

        item.append(name, role, remove);

        selectedMembers.appendChild(item);
    });
}

renderMembers();


memberSearch.addEventListener('input', async () => {
    const query = memberSearch.value.trim();

    memberResults.innerHTML = '';

    if (!query) return;

    const response = await fetch(
        searchUrl + '?q=' + encodeURIComponent(query)
    );

    const users = await response.json();

    users.forEach(user => {
        if (members.has(String(user.id))) return;

        const option = document.createElement('button');

        option.type = 'button';
        option.textContent =
            user.first_name + ' ' + user.last_name;

        option.addEventListener('click', () => {
            members.set(String(user.id), user);

            memberSearch.value = '';
            memberResults.innerHTML = '';

            renderMembers();
        });

        memberResults.appendChild(option);
    });
});


// ========================================
// ИЗОБРАЖЕНИЯ: СТАРЫЕ И НОВЫЕ
// ========================================

const imagesInput = document.getElementById('images');
const imagePreview = document.getElementById('image-preview');

const imageItems = <?= json_encode(
    array_map(
        fn($image) => [
            'type' => 'existing',
            'id' => (int) $image['id'],
            'src' => $image['image_path'],
            'name' => basename($image['image_path'])
        ],
        $images
    ),
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

let draggedItem = null;
let imageObjectUrls = [];


imagesInput.addEventListener('change', () => {
    const newFiles = Array.from(imagesInput.files);

    newFiles.forEach(file => {
        if (!file.type.startsWith('image/')) {
            return;
        }

        if (imageItems.length >= 10) {
            return;
        }

        const alreadyAdded = imageItems.some(item =>
            item.type === 'new' &&
            item.file.name === file.name &&
            item.file.size === file.size &&
            item.file.lastModified === file.lastModified
        );

        if (!alreadyAdded) {
            imageItems.push({
                type: 'new',
                file: file
            });
        }
    });

    updateImagePreview();
});


// ========================================
// ОТОБРАЖЕНИЕ И ПОРЯДОК ФОТОГРАФИЙ
// ========================================

function updateImagePreview() {
    imageObjectUrls.forEach(url => URL.revokeObjectURL(url));
    imageObjectUrls = [];

    imagePreview.innerHTML = '';

    const dataTransfer = new DataTransfer();

    const newFiles = imageItems.filter(
        item => item.type === 'new'
    );

    newFiles.forEach(item => {
        dataTransfer.items.add(item.file);
    });

    imagesInput.files = dataTransfer.files;

    const imageOrderFields = document.getElementById('image-order-fields');
    imageOrderFields.innerHTML = '';

    imageItems.forEach(item => {
        const hidden = document.createElement('input');

        hidden.type = 'hidden';
        hidden.name = 'image_order[]';

        if (item.type === 'existing') {
            hidden.value = 'existing:' + item.id;
        } else {
            const newIndex = newFiles.indexOf(item);
            hidden.value = 'new:' + newIndex;
        }

        imageOrderFields.appendChild(hidden);
    });


    imageItems.forEach((item, index) => {
        const container = document.createElement('div');

        container.className = 'create-project-image-item sortable-image-card';
        container.draggable = true;

        container.addEventListener('dragstart', event => {
            draggedItem = item;

            event.dataTransfer.effectAllowed = 'move';

            container.classList.add('dragging');
        });

        container.addEventListener('dragend', () => {
            container.classList.remove('dragging');
            draggedItem = null;
        });

        container.addEventListener('dragover', event => {
            event.preventDefault();

            event.dataTransfer.dropEffect = 'move';
        });

        container.addEventListener('drop', event => {
            event.preventDefault();

            if (!draggedItem || draggedItem === item) {
                return;
            }

            const fromIndex = imageItems.indexOf(draggedItem);
            const toIndex = imageItems.indexOf(item);

            imageItems.splice(fromIndex, 1);
            imageItems.splice(toIndex, 0, draggedItem);

            updateImagePreview();
        });


        const image = document.createElement('img');

        let imageUrl;

        if (item.type === 'existing') {
            imageUrl = '/' + item.src.replace(/^\/+/, '');
        } else {
            imageUrl = URL.createObjectURL(item.file);
            imageObjectUrls.push(imageUrl);
        }

        image.src = imageUrl;
        image.alt = 'Изображение проекта ' + (index + 1);
        image.draggable = false;

        container.appendChild(image);


        // Обложка
        if (index === 0) {
            const coverLabel = document.createElement('strong');
            coverLabel.textContent = 'Обложка';

            container.appendChild(coverLabel);
        }


        // Номер изображения
        const number = document.createElement('span');

        number.textContent = 'Фото ' + (index + 1);

        container.appendChild(number);


        // Название файла
        const name = document.createElement('span');

        name.textContent = item.type === 'existing'
            ? item.name
            : item.file.name;

        container.appendChild(name);


        // Удаление фотографии
        const removeButton = document.createElement('button');

        removeButton.type = 'button';
        removeButton.className = 'create-project-image-remove';
        removeButton.textContent = '×';
        removeButton.setAttribute('aria-label', 'Удалить изображение');

        removeButton.addEventListener('click', () => {
            const itemIndex = imageItems.indexOf(item);

            if (itemIndex !== -1) {
                imageItems.splice(itemIndex, 1);
            }

            updateImagePreview();
        });

        container.appendChild(removeButton);

        imagePreview.appendChild(container);
    });
}

updateImagePreview();
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>

</body>
</html>