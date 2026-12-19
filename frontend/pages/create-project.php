
<?php

require_once __DIR__ . '/../../backend/config/auth_check.php';
require_once __DIR__ . '/../../backend/config/database.php';

$database = new Database();
$db = $database->connect();

// Получаем категории
$stmt = $db->query("
    SELECT id, name
    FROM categories
    ORDER BY name
");

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Безопасный вывод
function escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Создать проект — Портфолио НКПиИТ</title>

    <link rel="stylesheet" href="/frontend/assets/css/style.css">
</head>

<body>

    <!-- Верхний градиентный блок -->
    <div class="project-top">

        <?php require_once __DIR__ . '/../partials/header.php'; ?>

        <div class="project-decoration">
            <img
                src="/frontend/assets/images/create.svg"
                alt="Create your own future"
            >
        </div>

    </div>

    <main class="create-project-page">

        <!-- Сообщения -->
        <?php if (!empty($_SESSION['success'])): ?>

            <div class="create-project-message create-project-success">
                <?= escape($_SESSION['success']) ?>
            </div>

            <?php unset($_SESSION['success']); ?>

        <?php endif; ?>

        <?php if (!empty($_SESSION['error'])): ?>

            <div class="create-project-message create-project-error">
                <?= escape($_SESSION['error']) ?>
            </div>

            <?php unset($_SESSION['error']); ?>

        <?php endif; ?>

        <form
            action="/backend/actions/create-project.php"
            method="POST"
            enctype="multipart/form-data"
            class="create-project-form"
            id="create-project-form"
        >

            <!-- Название -->
            <div class="create-project-field">

                <label for="title">
                    Название проекта
                </label>

                <input
                    type="text"
                    id="title"
                    name="title"
                    placeholder="Введите название проекта"
                    required
                    maxlength="255"
                >

            </div>

            <!-- Описание -->
            <div class="create-project-field">

                <label for="description">
                    Описание проекта
                </label>

                <textarea
                    id="description"
                    name="description"
                    placeholder="Расскажите о своём проекте..."
                    required
                ></textarea>

            </div>

            <!-- Категории -->
            <div class="create-project-field">

                <label>
                    Категории проекта
                </label>

                <div class="create-project-categories">

                    <?php foreach ($categories as $category): ?>

                        <label class="create-project-category">

                            <input
                                type="checkbox"
                                name="categories[]"
                                value="<?= (int) $category['id'] ?>"
                            >

                            <span>
                                <?= escape($category['name']) ?>
                            </span>

                        </label>

                    <?php endforeach; ?>

                </div>

            </div>

            <!-- Создатель -->
            <div class="create-project-field">

                <label for="creator-search">
                    Кто создал проект
                </label>

                <input
                    type="text"
                    id="creator-search"
                    placeholder="Начните вводить имя или фамилию"
                    autocomplete="off"
                >

                <div
                    id="creator-results"
                    class="create-project-search-results"
                ></div>

                <input
                    type="hidden"
                    name="creator_id"
                    id="creator_id"
                    required
                >

                <div
                    id="selected-creator"
                    class="create-project-selected-creator"
                ></div>

            </div>

            <!-- Участники -->
            <div class="create-project-field">

                <label for="member-search">
                    Участники проекта
                </label>

                <input
                    type="text"
                    id="member-search"
                    placeholder="Найдите участника по имени или фамилии"
                    autocomplete="off"
                >

                <div
                    id="member-results"
                    class="create-project-search-results"
                ></div>

                <div
                    id="selected-members"
                    class="create-project-selected-members"
                ></div>

            </div>

            <!-- Фотографии -->
            <div class="create-project-field">

                <label>
                    Фотографии проекта
                </label>

                <label
                    for="images"
                    class="create-project-upload"
                >
                    <span class="create-project-upload-title">
                        Добавить фотографии
                    </span>

                    <span class="create-project-upload-description">
                        Можно загрузить до 10 изображений.
                        Первое изображение будет обложкой проекта.
                    </span>

                    <span class="create-project-upload-hint">
                        JPG, PNG, WEBP или GIF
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
            <button
                type="submit"
                class="create-project-submit"
            >
                <span>Опубликовать проект</span>
                <span class="create-project-submit-arrow">⟶</span>
            </button>

        </form>

    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function () {

        const searchUrl = '/backend/actions/search-users.php';

        // ==========================================
        // ПОИСК СОЗДАТЕЛЯ
        // ==========================================

        const creatorSearch = document.getElementById('creator-search');
        const creatorResults = document.getElementById('creator-results');
        const creatorId = document.getElementById('creator_id');
        const selectedCreator = document.getElementById('selected-creator');

        let creatorSearchTimeout;

        creatorSearch.addEventListener('input', function () {

            clearTimeout(creatorSearchTimeout);

            const query = this.value.trim();

            creatorId.value = '';
            selectedCreator.innerHTML = '';
            creatorResults.innerHTML = '';

            if (query.length < 2) {
                return;
            }

            creatorSearchTimeout = setTimeout(async function () {

                try {

                    const response = await fetch(
                        searchUrl + '?q=' + encodeURIComponent(query)
                    );

                    if (!response.ok) {
                        throw new Error('Ошибка поиска');
                    }

                    const data = await response.json();

                    const users = Array.isArray(data)
                        ? data
                        : (data.users || []);

                    creatorResults.innerHTML = '';

                    users.forEach(function (user) {

                        const button = document.createElement('button');

                        button.type = 'button';
                        button.className = 'create-project-search-result';

                        button.textContent =
                            user.first_name + ' ' + user.last_name +
                            (user.specialty ? ' — ' + user.specialty : '');

                        button.addEventListener('click', function () {

                            creatorId.value = user.id;

                            selectedCreator.textContent =
                                user.first_name + ' ' + user.last_name;

                            creatorSearch.value = '';
                            creatorResults.innerHTML = '';

                        });

                        creatorResults.appendChild(button);

                    });

                    if (users.length === 0) {

                        creatorResults.textContent =
                            'Пользователи не найдены.';

                    }

                } catch (error) {

                    creatorResults.textContent =
                        'Не удалось выполнить поиск.';

                }

            }, 250);

        });


        // ==========================================
        // ПОИСК И ВЫБОР УЧАСТНИКОВ
        // ==========================================

        const memberSearch = document.getElementById('member-search');
        const memberResults = document.getElementById('member-results');
        const selectedMembers = document.getElementById('selected-members');

        const members = new Map();

        let memberSearchTimeout;

        function renderMembers() {

            selectedMembers.innerHTML = '';

            members.forEach(function (member, id) {

                const item = document.createElement('div');

                item.className = 'create-project-member';

                const name = document.createElement('span');

                name.className = 'create-project-member-name';

                name.textContent =
                    member.first_name + ' ' + member.last_name;

                const role = document.createElement('input');

                role.type = 'text';
                role.name = 'member_roles[' + id + ']';
                role.placeholder = 'Роль в проекте';
                role.value = member.role || '';
                role.className = 'create-project-member-role';

                role.addEventListener('input', function () {
                    member.role = this.value;
                });

                const hidden = document.createElement('input');

                hidden.type = 'hidden';
                hidden.name = 'members[]';
                hidden.value = id;

                const removeButton = document.createElement('button');

                removeButton.type = 'button';
                removeButton.className = 'create-project-member-remove';
                removeButton.textContent = '×';
                removeButton.setAttribute('aria-label', 'Удалить участника');

                removeButton.addEventListener('click', function () {

                    members.delete(id);
                    renderMembers();

                });

                item.appendChild(name);
                item.appendChild(role);
                item.appendChild(hidden);
                item.appendChild(removeButton);

                selectedMembers.appendChild(item);

            });

        }

        memberSearch.addEventListener('input', function () {

            clearTimeout(memberSearchTimeout);

            const query = this.value.trim();

            memberResults.innerHTML = '';

            if (query.length < 2) {
                return;
            }

            memberSearchTimeout = setTimeout(async function () {

                try {

                    const response = await fetch(
                        searchUrl + '?q=' + encodeURIComponent(query)
                    );

                    if (!response.ok) {
                        throw new Error('Ошибка поиска');
                    }

                    const data = await response.json();

                    const users = Array.isArray(data)
                        ? data
                        : (data.users || []);

                    memberResults.innerHTML = '';

                    users.forEach(function (user) {

                        if (members.has(String(user.id))) {
                            return;
                        }

                        const button = document.createElement('button');

                        button.type = 'button';
                        button.className = 'create-project-search-result';

                        button.textContent =
                            user.first_name + ' ' + user.last_name +
                            (user.specialty ? ' — ' + user.specialty : '');

                        button.addEventListener('click', function () {

                            members.set(String(user.id), {
                                id: user.id,
                                first_name: user.first_name,
                                last_name: user.last_name,
                                specialty: user.specialty || '',
                                role: ''
                            });

                            memberSearch.value = '';
                            memberResults.innerHTML = '';

                            renderMembers();

                        });

                        memberResults.appendChild(button);

                    });

                    if (memberResults.children.length === 0) {

                        memberResults.textContent =
                            'Пользователи не найдены.';

                    }

                } catch (error) {

                    memberResults.textContent =
                        'Не удалось выполнить поиск.';

                }

            }, 250);

        });


        // ==========================================
        // ЗАГРУЗКА ИЗОБРАЖЕНИЙ
        // ==========================================

        const imageInput = document.getElementById('images');
        const imagePreview = document.getElementById('image-preview');

        let imageFiles = [];

        const allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif'
        ];

        function updateImageInput() {

            const transfer = new DataTransfer();

            imageFiles.forEach(function (file) {
                transfer.items.add(file);
            });

            imageInput.files = transfer.files;

        }

        function renderImages() {

            imagePreview.innerHTML = '';

            imageFiles.forEach(function (file, index) {

                const container = document.createElement('div');

                container.className = 'create-project-image-item';
                container.draggable = true;
                container.dataset.index = index;

                const image = document.createElement('img');

                image.src = URL.createObjectURL(file);
                image.alt = 'Фотография проекта';

                // Метка обложки только для первой фотографии
                const cover = document.createElement('span');

                cover.className = 'create-project-image-cover';

                if (index === 0) {
                    cover.textContent = 'Обложка';
                }

                // Кнопка удаления
                const removeButton = document.createElement('button');

                removeButton.type = 'button';
                removeButton.className = 'create-project-image-remove';
                removeButton.textContent = '×';
                removeButton.setAttribute('aria-label', 'Удалить фотографию');

                removeButton.addEventListener('click', function () {

                    imageFiles.splice(index, 1);

                    updateImageInput();
                    renderImages();

                });

                container.appendChild(image);
                container.appendChild(cover);
                container.appendChild(removeButton);

                // Перетаскивание для изменения порядка
                container.addEventListener('dragstart', function (event) {

                    container.classList.add('dragging');

                    event.dataTransfer.setData(
                        'text/plain',
                        String(index)
                    );

                });

                container.addEventListener('dragend', function () {

                    container.classList.remove('dragging');

                    imagePreview.querySelectorAll('.drag-over').forEach(
                        function (element) {
                            element.classList.remove('drag-over');
                        }
                    );

                });

                container.addEventListener('dragover', function (event) {

                    event.preventDefault();

                });

                container.addEventListener('drop', function (event) {

                    event.preventDefault();

                    const oldIndex = Number(
                        event.dataTransfer.getData('text/plain')
                    );

                    const newIndex = index;

                    if (
                        Number.isNaN(oldIndex) ||
                        oldIndex === newIndex ||
                        oldIndex < 0 ||
                        oldIndex >= imageFiles.length
                    ) {
                        return;
                    }

                    const movedFile = imageFiles.splice(oldIndex, 1)[0];

                    imageFiles.splice(newIndex, 0, movedFile);

                    updateImageInput();
                    renderImages();

                });

                imagePreview.appendChild(container);

            });

            updateImageInput();

        }

        imageInput.addEventListener('change', function () {

            const newFiles = Array.from(this.files);

            newFiles.forEach(function (file) {

                if (!allowedTypes.includes(file.type)) {
                    return;
                }

                if (imageFiles.length >= 10) {
                    return;
                }

                const duplicate = imageFiles.some(function (existingFile) {

                    return (
                        existingFile.name === file.name &&
                        existingFile.size === file.size &&
                        existingFile.lastModified === file.lastModified
                    );

                });

                if (!duplicate) {
                    imageFiles.push(file);
                }

            });

            renderImages();

        });


        // ==========================================
        // ПРОВЕРКА ФОРМЫ
        // ==========================================

        const form = document.getElementById('create-project-form');

        form.addEventListener('submit', function (event) {

            if (!creatorId.value) {

                event.preventDefault();

                alert('Выберите создателя проекта.');

                creatorSearch.focus();

                return;

            }

            const checkedCategories = form.querySelectorAll(
                'input[name="categories[]"]:checked'
            );

            if (checkedCategories.length === 0) {

                event.preventDefault();

                alert('Выберите хотя бы одну категорию проекта.');

                return;

            }

            updateImageInput();

        });

    });
    </script>

    <?php require_once __DIR__ . '/../partials/footer.php'; ?>

</body>
</html>
