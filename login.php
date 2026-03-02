<?php
require_once 'functions.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($login === '' || $password === '') {
        $error = 'Заполните все поля';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM `users` WHERE `login` = ?");
        $stmt->execute([$login]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['fio']     = $user['fio'] ?: ($user['first_name'] . ' ' . $user['last_name']);

            if ($user['role'] === 'admin') {
                header('Location: admin.php');
            } else {
                header('Location: dashboard.php');
            }
            exit;
        } else {
            $error = 'Неверный логин или пароль';
        }
    }
}

require_once 'header.php';
?>

<div class="form-page animate-slideup">
    <div class="form-card">
        <h2 class="form-title">🔑 Авторизация</h2>

        <?php if ($error): ?>
            <div class="alert alert--danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="form">
            <div class="form-field">
                <label for="login">Логин <span class="req">*</span></label>
                <input type="text" name="login" id="login" required
                       value="<?= htmlspecialchars($_POST['login'] ?? '') ?>"
                       placeholder="Введите логин">
            </div>

            <div class="form-field">
                <label for="password">Пароль <span class="req">*</span></label>
                <input type="password" name="password" id="password" required
                       placeholder="Введите пароль">
            </div>

            <button type="submit" class="btn btn--primary btn--block btn--lg">Войти</button>
        </form>

        <div class="form-footer">
            Нет аккаунта? <a href="register.php">Зарегистрироваться</a>
            <?php if ($CONFIG['show_password_recovery']): ?>
                <br><a href="#" onclick="showRecoveryModal(); return false;">Забыли пароль?</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
