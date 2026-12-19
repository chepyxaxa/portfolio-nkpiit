
<?php

require_once __DIR__ . '/../config/auth_check.php';
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /frontend/pages/profile.php');
    exit;
}

$firstName = trim($_POST['first_name'] ?? '');
$lastName = trim($_POST['last_name'] ?? '');
$specialty = trim($_POST['specialty'] ?? '');
$skills = trim($_POST['skills'] ?? '');
$interests = trim($_POST['interests'] ?? '');
$telegram = trim($_POST['telegram'] ?? '');
$vk = trim($_POST['vk'] ?? '');
$isOpenToCollaboration = isset($_POST['is_open_to_collaboration']) ? 1 : 0;

if ($firstName === '' || $lastName === '') {
    exit('Имя и фамилия обязательны для заполнения.');
}

try {
    $database = new Database();
    $db = $database->connect();

    $statement = $db->prepare("
        UPDATE users
        SET
            first_name = :first_name,
            last_name = :last_name,
            specialty = :specialty,
            skills = :skills,
            interests = :interests,
            telegram = :telegram,
            vk = :vk,
            is_open_to_collaboration = :is_open_to_collaboration
        WHERE id = :id
    ");

    $statement->execute([
        ':first_name' => $firstName,
        ':last_name' => $lastName,
        ':specialty' => $specialty,
        ':skills' => $skills,
        ':interests' => $interests,
        ':telegram' => $telegram,
        ':vk' => $vk,
        ':is_open_to_collaboration' => $isOpenToCollaboration,
        ':id' => $_SESSION['user_id']
    ]);

    header('Location: /frontend/pages/profile.php');
    exit;

} catch (PDOException $e) {
    exit('Не удалось сохранить изменения профиля.');
}
