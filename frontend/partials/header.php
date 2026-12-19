<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<header class="site-header">
    <a href="/index.php" class="site-logo" aria-label="НКПиИТ — главная">
        <span>НКП</span>
        <span>и</span>
        <span>ИТ</span>
    </a>

    <nav class="main-navigation">
        <a
            href="/index.php"
            class="navigation-link <?= $currentPage === 'index.php' ? 'active' : '' ?>"
        >
            Проекты
        </a>

        <a
            href="/frontend/pages/announcements.php"
            class="navigation-link <?= $currentPage === 'announcements.php' ? 'active' : '' ?>"
        >
            Объявления
        </a>
    </nav>

    <a href="/frontend/pages/profile.php" class="profile-link" aria-label="Личный кабинет">
        <svg width="28" height="28" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <circle cx="12" cy="7" r="5" fill="#000000"/>
            <path d="M12 14C7.58 14 4 17.58 4 22H20C20 17.58 16.42 14 12 14H12Z" fill="#000000"/>
        </svg>
    </a>
</header>

