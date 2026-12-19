
<?php

session_start();

$error = $_SESSION['register_error'] ?? '';
unset($_SESSION['register_error']);

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация — Портфолио НКПиИТ</title>
    <link rel="stylesheet" href="/frontend/assets/css/style.css">
</head>
<body class="auth-body">

    <?php require_once __DIR__ . '/../partials/header.php'; ?>

    <main class="auth-page">
        <section class="auth-card register-card">

            <h1 class="auth-title">РЕГИСТРАЦИЯ</h1>

            <?php if ($error !== ''): ?>
                <p class="auth-message auth-message-error">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <form class="auth-form register-form" action="/backend/actions/register.php" method="POST">

                <div class="auth-field">
                    <label for="first_name">Имя</label>
                    <input
                        type="text"
                        id="first_name"
                        name="first_name"
                        placeholder="Имя"
                        required
                    >
                </div>

                <div class="auth-field">
                    <label for="last_name">Фамилия</label>
                    <input
                        type="text"
                        id="last_name"
                        name="last_name"
                        placeholder="Фамилия"
                        required
                    >
                </div>

                <div class="auth-field">
                    <label for="email">Электронная почта</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Электронная почта"
                        required
                    >
                </div>

                <div class="auth-field">
                    <label for="password">Пароль</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Пароль"
                        minlength="8"
                        required
                    >
                </div>

                <div class="auth-field">
                    <label for="password_confirm">Повторите пароль</label>
                    <input
                        type="password"
                        id="password_confirm"
                        name="password_confirm"
                        placeholder="Повторите пароль"
                        minlength="8"
                        required
                    >
                </div>

                <button class="auth-submit" type="submit">
                    Зарегистрироваться
                </button>

            </form>

            <p class="auth-register">
                Уже есть аккаунт?
                <a href="/frontend/pages/login.php">Войти</a>
            </p>

        </section>
    </main>

    <?php require_once __DIR__ . '/../partials/footer.php'; ?>

</body>
</html>
