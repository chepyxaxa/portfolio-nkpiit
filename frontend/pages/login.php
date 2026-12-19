
<?php

session_start();

$error = $_SESSION['login_error'] ?? '';
$success = $_SESSION['register_success'] ?? '';

unset($_SESSION['login_error']);
unset($_SESSION['register_success']);

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Авторизация — Портфолио НКПиИТ</title>
    <link rel="stylesheet" href="/frontend/assets/css/style.css">
</head>
<body class="auth-body">

    <?php require_once __DIR__ . '/../partials/header.php'; ?>

    <main class="auth-page">
        <section class="auth-card">

            <h1 class="auth-title">АВТОРИЗАЦИЯ</h1>

            <?php if ($error !== ''): ?>
                <p class="auth-message auth-message-error">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <?php if ($success !== ''): ?>
                <p class="auth-message auth-message-success">
                    <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <form class="auth-form" action="/backend/actions/login.php" method="POST">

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
                        required
                    >
                </div>

                <button class="auth-submit" type="submit">
                    Войти
                </button>

            </form>

            <p class="auth-register">
                Если у вас нет аккаунта,
                <a href="/frontend/pages/register.php">Зарегистрируйтесь</a>
            </p>

        </section>
    </main>

    <?php require_once __DIR__ . '/../partials/footer.php'; ?>

</body>
</html>
