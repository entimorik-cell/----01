<?php
require_once 'functions.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$errors = [];
$values = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Собираем значения
    foreach ($CONFIG['user_fields'] as $field) {
        $values[$field['name']] = trim($_POST[$field['name']] ?? '');
    }
    if ($CONFIG['confirm_password']) {
        $values['password2'] = trim($_POST['password2'] ?? '');
    }

    // Валидация
    foreach ($CONFIG['user_fields'] as $field) {
        $val = $values[$field['name']];
        $err = validateField($field, $val);
        if ($err) {
            $errors[] = $err;
        }
        // Уникальность
        if (!$err && !empty($field['unique']) && !isUnique($field['name'], $val)) {
            $errors[] = "«{$field['label']}» уже занят(о)";
        }
    }

    // Подтверждение пароля
    if ($CONFIG['confirm_password'] && $values['password'] !== $values['password2']) {
        $errors[] = 'Пароли не совпадают';
    }

    if (empty($errors)) {
        // Сохраняем
        $columns = [];
        $placeholders = [];
        $params = [];
        foreach ($CONFIG['user_fields'] as $field) {
            $col = $field['name'];
            $val = $values[$col];
            if ($col === 'password') {
                $val = password_hash($val, PASSWORD_DEFAULT);
            }
            $columns[] = "`{$col}`";
            $placeholders[] = '?';
            $params[] = $val;
        }
        $columns[] = '`role`';
        $placeholders[] = '?';
        $params[] = 'user';

        $sql = "INSERT INTO `users` (" . implode(',', $columns) . ") VALUES (" . implode(',', $placeholders) . ")";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        setFlash('success', 'Регистрация прошла успешно! Войдите в систему.');
        header('Location: login.php');
        exit;
    }
}

require_once 'header.php';
?>

<div class="form-page animate-slideup">
    <div class="form-card">
        <h2 class="form-title">📝 Регистрация</h2>

        <?php if (!empty($errors)): ?>
            <div class="alert alert--danger">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" class="form" novalidate>
            <?php foreach ($CONFIG['user_fields'] as $field): ?>
                <?= renderField($field, '', isset($values[$field['name']]) ? $values[$field['name']] : '') ?>
            <?php endforeach; ?>

            <?php if ($CONFIG['confirm_password']): ?>
                <div class="form-field">
                    <label for="field_password2">Повторите пароль <span class="req">*</span></label>
                    <input type="password" name="password2" id="field_password2" placeholder="Повторите пароль" required>
                    <span class="field-error" id="err_field_password2"></span>
                </div>
            <?php endif; ?>

            <button type="submit" class="btn btn--primary btn--block btn--lg">Зарегистрироваться</button>
        </form>

        <div class="form-footer">
            Уже есть аккаунт? <a href="login.php">Войти</a>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
