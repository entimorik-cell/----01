<?php
require_once 'functions.php';
requireLogin();

if (isAdmin()) {
    header('Location: admin.php');
    exit;
}

$errors = [];
$values = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Собираем значения
    foreach ($CONFIG['entity_fields'] as $field) {
        $values[$field['name']] = trim($_POST[$field['name']] ?? '');
    }

    // Валидация
    foreach ($CONFIG['entity_fields'] as $field) {
        $val = $values[$field['name']];
        $err = validateField($field, $val);
        if ($err) {
            $errors[] = $err;
        }
    }

    // Чекбокс согласия
    if ($CONFIG['require_agreement'] && empty($_POST['agreement'])) {
        $errors[] = 'Необходимо подтвердить согласие';
    }

    if (empty($errors)) {
        $data = json_encode($values, JSON_UNESCAPED_UNICODE);
        $stmt = $pdo->prepare("INSERT INTO `entities` (`user_id`, `status`, `data`) VALUES (?,?,?)");
        $stmt->execute([$_SESSION['user_id'], $CONFIG['default_status'], $data]);

        setFlash('success', ucfirst($CONFIG['entity']['singular']) . ' успешно создана!');
        header('Location: dashboard.php');
        exit;
    }
}

require_once 'header.php';
?>

<div class="form-page animate-slideup">
    <div class="form-card">
        <h2 class="form-title">➕ <?= htmlspecialchars($CONFIG['entity']['create_btn']) ?></h2>

        <?php if (!empty($errors)): ?>
            <div class="alert alert--danger">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" class="form" id="createForm" novalidate>
            <?php foreach ($CONFIG['entity_fields'] as $field): ?>
                <?= renderField($field, '', isset($values[$field['name']]) ? $values[$field['name']] : '') ?>
            <?php endforeach; ?>

            <?php if ($CONFIG['require_agreement']): ?>
                <div class="form-field">
                    <label class="checkbox-label">
                        <input type="checkbox" name="agreement" id="agreementCheck" value="1">
                        <?= htmlspecialchars($CONFIG['agreement_text']) ?>
                    </label>
                </div>
            <?php endif; ?>

            <button type="submit" class="btn btn--primary btn--block btn--lg" id="submitBtn"
                <?= $CONFIG['require_agreement'] ? 'disabled' : '' ?>>
                <?= htmlspecialchars($CONFIG['entity']['submit_btn']) ?>
            </button>
        </form>

        <div class="form-footer">
            <a href="dashboard.php">← Назад к моим <?= htmlspecialchars($CONFIG['entity']['plural']) ?></a>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
