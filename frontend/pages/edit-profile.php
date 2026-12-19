
<?php

require_once __DIR__ . '/../../backend/config/auth_check.php';
require_once __DIR__ . '/../../backend/config/database.php';

$database = new Database();
$db = $database->connect();

$statement = $db->prepare("
    SELECT *
    FROM users
    WHERE id = :id
    LIMIT 1
");

$statement->execute([
    ':id' => $_SESSION['user_id']
]);

$user = $statement->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header('Location: /index.php');
    exit;
}

function escape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактирование профиля — Портфолио НКПиИТ</title>
    <link rel="stylesheet" href="/frontend/assets/css/style.css">
</head>
<body>

<div class="project-top profile-edit-top">

    <?php require_once __DIR__ . '/../partials/header.php'; ?>

    <div class="profile-edit-decoration">
        <img
            src="/frontend/assets/images/create.svg"
            alt=""
        >
    </div>

</div>

<main class="profile-edit-page">

    <div class="profile-edit-avatar">
        <span>—</span>
    </div>

    <form
        action="/backend/actions/update-profile.php"
        method="POST"
        class="profile-edit-form"
    >

        <div class="profile-edit-field">
            <label class="visually-hidden" for="first_name">Имя</label>
            <input
                type="text"
                id="first_name"
                name="first_name"
                placeholder="Имя"
                value="<?= escape($user['first_name']) ?>"
                required
            >
        </div>

        <div class="profile-edit-field">
            <label class="visually-hidden" for="last_name">Фамилия</label>
            <input
                type="text"
                id="last_name"
                name="last_name"
                placeholder="Фамилия"
                value="<?= escape($user['last_name']) ?>"
                required
            >
        </div>

        <div class="profile-edit-field">
            <label class="visually-hidden" for="specialty">Специальность</label>
            <input
                type="text"
                id="specialty"
                name="specialty"
                placeholder="Специальность"
                value="<?= escape($user['specialty'] ?? '') ?>"
            >
        </div>

        <div class="profile-edit-field">
            <label class="visually-hidden" for="skills">Навыки</label>
            <textarea
                id="skills"
                name="skills"
                placeholder="Навыки"
            ><?= escape($user['skills'] ?? '') ?></textarea>
        </div>

        <div class="profile-edit-field">
            <label class="visually-hidden" for="interests">Интересы</label>
            <textarea
                id="interests"
                name="interests"
                placeholder="Интересы"
            ><?= escape($user['interests'] ?? '') ?></textarea>
        </div>

        <div class="profile-edit-field">
            <label class="visually-hidden" for="telegram">Telegram</label>
            <input
                type="text"
                id="telegram"
                name="telegram"
                placeholder="Telegram"
                value="<?= escape($user['telegram'] ?? '') ?>"
            >
        </div>

        <div class="profile-edit-field">
            <label class="visually-hidden" for="vk">ВКонтакте</label>
            <input
                type="text"
                id="vk"
                name="vk"
                placeholder="ВКонтакте"
                value="<?= escape($user['vk'] ?? '') ?>"
            >
        </div>

        <label class="profile-edit-collaboration">
            <input
                type="checkbox"
                name="is_open_to_collaboration"
                value="1"
                <?= (int) $user['is_open_to_collaboration'] === 1 ? 'checked' : '' ?>
            >
            <span class="profile-edit-checkbox"></span>
            <span>Открыт(а) к сотрудничеству</span>
        </label>

        <button type="submit" class="profile-edit-submit">
            Сохранить изменения
        </button>

    </form>

    <a href="/frontend/pages/profile.php" class="profile-edit-back">
        Вернуться в профиль
    </a>

</main>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>

</body>
</html>
