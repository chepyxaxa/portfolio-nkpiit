document.addEventListener('DOMContentLoaded', () => {
    const projectsGrid = document.getElementById('projects-grid');
    const searchInput = document.getElementById('project-search');
    const searchButton = document.querySelector('.search-button');
    const categoryButtons = document.querySelectorAll('.category-filter');

    if (!projectsGrid) {
        return;
    }

    const selectedCategories = new Set();
    let searchQuery = '';

    // Загружаем проекты
    async function loadProjects() {
        projectsGrid.innerHTML = '';

        const params = new URLSearchParams();

        if (searchQuery) {
            params.set('search', searchQuery);
        }

        selectedCategories.forEach(categoryId => {
            params.append('category_ids[]', categoryId);
        });

        try {
            const response = await fetch(
                '/backend/actions/get-projects.php?' + params.toString()
            );

            if (!response.ok) {
                throw new Error('Не удалось загрузить проекты');
            }

            const projects = await response.json();

            renderProjects(projects);

        } catch (error) {
            projectsGrid.textContent = 'Не удалось загрузить проекты.';
            console.error(error);
        }
    }

    // Отображаем карточки
    function renderProjects(projects) {
        projectsGrid.innerHTML = '';

        if (projects.length === 0) {
            projectsGrid.textContent = 'Проекты не найдены.';
            return;
        }

        projects.forEach(project => {
            const card = document.createElement('a');

            card.className = 'project-card';
            card.href = `/frontend/pages/project.php?id=${project.id}`;

            const image = document.createElement('img');

            image.className = 'project-card-image';
            image.alt = project.title;

            if (project.cover_image) {
                image.src = '/' + project.cover_image;
            } else {
                image.src = '/frontend/assets/images/hero-decoration.svg';
            }

            const info = document.createElement('div');
            info.className = 'project-card-info';

            const title = document.createElement('h3');
            title.textContent = project.title;

            const creator = document.createElement('p');
            creator.textContent = project.creator_name || 'Создатель не указан';

            info.append(title, creator);
            card.append(image, info);

            projectsGrid.appendChild(card);
        });
    }

    // Поиск
    function searchProjects() {
        searchQuery = searchInput.value.trim();
        loadProjects();
    }

    if (searchButton) {
        searchButton.addEventListener('click', searchProjects);
    }

    if (searchInput) {
        searchInput.addEventListener('keydown', function(event) {
            if (event.key === 'Enter') {
                searchProjects();
            }
        });
    }

    // Множественный выбор категорий
    categoryButtons.forEach(button => {
        button.addEventListener('click', () => {
            const categoryId = Number(button.dataset.categoryId);

            if (selectedCategories.has(categoryId)) {
                selectedCategories.delete(categoryId);
                button.classList.remove('active');
                button.setAttribute('aria-pressed', 'false');
            } else {
                selectedCategories.add(categoryId);
                button.classList.add('active');
                button.setAttribute('aria-pressed', 'true');
            }

            loadProjects();
        });
    });

    // Первоначальная загрузка
    loadProjects();
});