document.addEventListener('DOMContentLoaded', () => {
    const announcementsGrid = document.getElementById('announcements-grid');
    const searchInput = document.getElementById('announcement-search');
    const searchButton = document.querySelector('.search-button');
    const categoryButtons = document.querySelectorAll(
        '#announcement-categories .category-filter'
    );

    if (!announcementsGrid) {
        return;
    }

    const selectedCategories = new Set();
    let searchQuery = '';

    // Загружаем объявления
    async function loadAnnouncements() {
        announcementsGrid.innerHTML = '';

        const params = new URLSearchParams();

        if (searchQuery) {
            params.set('search', searchQuery);
        }

        selectedCategories.forEach(categoryId => {
            params.append('category_ids[]', categoryId);
        });

        try {
            const response = await fetch(
                '/backend/actions/get-announcements.php?' + params.toString()
            );

            if (!response.ok) {
                throw new Error('Не удалось загрузить объявления');
            }

            const announcements = await response.json();

            renderAnnouncements(announcements);

        } catch (error) {
            announcementsGrid.textContent = 'Не удалось загрузить объявления.';
            console.error(error);
        }
    }

    // Отображаем карточки объявлений
    function renderAnnouncements(announcements) {
        announcementsGrid.innerHTML = '';

        if (announcements.length === 0) {
            announcementsGrid.textContent = 'Объявления не найдены.';
            return;
        }

        announcements.forEach(announcement => {
            const card = document.createElement('a');

            card.className = 'project-card';
            card.href = `/frontend/pages/announcement.php?id=${announcement.id}`;

            const image = document.createElement('img');

            image.className = 'project-card-image';
            image.alt = announcement.title;

            if (announcement.cover_image) {
                image.src = '/' + announcement.cover_image;
            } else {
                image.src = '/frontend/assets/images/hero-decoration.svg';
            }

            const info = document.createElement('div');
            info.className = 'project-card-info';

            const title = document.createElement('h3');
            title.textContent = announcement.title;

            const creator = document.createElement('p');
            creator.textContent = announcement.creator_name || 'Создатель не указан';

            info.append(title, creator);
            card.append(image, info);

            announcementsGrid.appendChild(card);
        });
    }

    // Поиск
    function searchAnnouncements() {
        searchQuery = searchInput.value.trim();
        loadAnnouncements();
    }

    if (searchButton) {
        searchButton.addEventListener('click', searchAnnouncements);
    }

    if (searchInput) {
        searchInput.addEventListener('keydown', event => {
            if (event.key === 'Enter') {
                searchAnnouncements();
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

            loadAnnouncements();
        });
    });

    // Первоначальная загрузка
    loadAnnouncements();
});