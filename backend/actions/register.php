<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /frontend/pages/register.php');
    exit;
}

$firstName = trim($_POST['first_name'] ?? '');
$lastName = trim($_POST['last_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$passwordConfirm = $_POST['password_confirm'] ?? '';

if (
    $firstName === '' ||
    $lastName === '' ||
    $email === '' ||
    $password === '' ||
    $passwordConfirm === ''
) {
    $_SESSION['register_error'] = 'Заполни все обязательные поля.';
    header('Location: /frontend/pages/register.php');
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['register_error'] = 'Введи корректный адрес электронной почты.';
    header('Location: /frontend/pages/register.php');
    exit;
}

if (strlen($password) < 8) {
    $_SESSION['register_error'] = 'Пароль должен содержать не менее 8 символов.';
    header('Location: /frontend/pages/register.php');
    exit;
}

if ($password !== $passwordConfirm) {
    $_SESSION['register_error'] = 'Пароли не совпадают.';
    header('Location: /frontend/pages/register.php');
    exit;
}

try {
    $database = new Database();
    $db = $database->connect();

    $auth = new Auth($db);

    if ($auth->findUserByEmail($email)) {
        $_SESSION['register_error'] = 'Пользователь с такой почтой уже зарегистрирован.';
        header('Location: /frontend/pages/register.php');
        exit;
    }

    $auth->register($firstName, $lastName, $email, $password);

    $_SESSION['register_success'] = 'Регистрация прошла успешно. Теперь можешь войти.';
    header('Location: /frontend/pages/login.php');
    exit;

} catch (PDOException $e) {
    $_SESSION['register_error'] = 'Не удалось выполнить регистрацию. Попробуй ещё раз.';
    header('Location: /frontend/pages/register.php');
    exit;
}