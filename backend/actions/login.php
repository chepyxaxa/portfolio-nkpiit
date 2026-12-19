<?php

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /frontend/pages/login.php');
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    $_SESSION['login_error'] = 'Заполни все поля.';
    header('Location: /frontend/pages/login.php');
    exit;
}

try {
    $database = new Database();
    $db = $database->connect();

    $auth = new Auth($db);

    $user = $auth->login($email, $password);

    if (!$user) {
        $_SESSION['login_error'] = 'Неверная почта или пароль либо аккаунт заблокирован.';
        header('Location: /frontend/pages/login.php');
        exit;
    }

    session_regenerate_id(true);

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['first_name'];

    header('Location: /index.php');
    exit;

} catch (PDOException $e) {
    $_SESSION['login_error'] = 'Не удалось выполнить вход. Попробуй ещё раз.';
    header('Location: /frontend/pages/login.php');
    exit;
}