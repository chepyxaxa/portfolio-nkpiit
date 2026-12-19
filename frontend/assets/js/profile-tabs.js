document.addEventListener('DOMContentLoaded', function() {
    const tabs = document.querySelectorAll('.profile-tab');

    const contents = {
        projects: document.getElementById('profile-projects'),
        announcements: document.getElementById('profile-announcements')
    };

    tabs.forEach(function(tab) {
        tab.addEventListener('click', function() {
            const selectedTab = tab.dataset.profileTab;

            tabs.forEach(function(item) {
                item.classList.remove('active');
                item.setAttribute('aria-selected', 'false');
            });

            tab.classList.add('active');
            tab.setAttribute('aria-selected', 'true');

            Object.keys(contents).forEach(function(key) {
                contents[key].hidden = key !== selectedTab;
                contents[key].classList.toggle('active', key === selectedTab);
            });
        });
    });
});