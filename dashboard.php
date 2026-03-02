<?php
require_once 'functions.php';
requireLogin();

if (isAdmin()) {
    header('Location: admin.php');
    exit;
}

// === Сохранение отзыва ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_id'], $_POST['review_text'])) {
    $stmt = $pdo->prepare("UPDATE `entities` SET `review` = ? WHERE `id` = ? AND `user_id` = ?");
    $stmt->execute([trim($_POST['review_text']), (int)$_POST['review_id'], $_SESSION['user_id']]);
    setFlash('success', 'Отзыв сохранён!');
    header('Location: dashboard.php');
    exit;
}

// === Удаление (мягкое) ===
if (isset($_GET['delete']) && $CONFIG['allow_delete']) {
    $stmt = $pdo->prepare("UPDATE `entities` SET `is_deleted` = 1 WHERE `id` = ? AND `user_id` = ?");
    $stmt->execute([(int)$_GET['delete'], $_SESSION['user_id']]);
    setFlash('success', 'Удалено');
    header('Location: dashboard.php');
    exit;
}

// === Получение записей ===
$stmt = $pdo->prepare("SELECT * FROM `entities` WHERE `user_id` = ? AND `is_deleted` = 0 ORDER BY `created_at` DESC");
$stmt->execute([$_SESSION['user_id']]);
$entities = $stmt->fetchAll();

// === Архив ===
$archived = [];
if ($CONFIG['show_archive']) {
    $stmt = $pdo->prepare("SELECT * FROM `entities` WHERE `user_id` = ? AND `is_deleted` = 1 ORDER BY `created_at` DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $archived = $stmt->fetchAll();
}

require_once 'header.php';
?>

<div class="animate-fadein">
    <div class="section-header">
        <h2 class="section-title">📋 Мои <?= htmlspecialchars($CONFIG['entity']['plural']) ?></h2>
        <a href="create.php" class="btn btn--primary"><?= htmlspecialchars($CONFIG['entity']['create_btn']) ?></a>
    </div>

    <?php if (empty($entities)): ?>
        <div class="empty-state">
            <div class="empty-icon">📭</div>
            <p>У вас пока нет <?= htmlspecialchars($CONFIG['entity']['plural_gen']) ?></p>
            <a href="create.php" class="btn btn--primary mt-2"><?= htmlspecialchars($CONFIG['entity']['create_btn']) ?></a>
        </div>
    <?php else: ?>
        <div class="cards-grid">
            <?php foreach ($entities as $i => $ent): ?>
                <?php $data = getEntityData($ent); ?>
                <div class="entity-card animate-slideup" style="animation-delay: <?= $i * 0.08 ?>s">
                    <div class="entity-card__header">
                        <span class="entity-card__id">#<?= $ent['id'] ?></span>
                        <span class="status-badge <?= statusClass($ent['status']) ?>">
                            <?= htmlspecialchars($ent['status']) ?>
                        </span>
                    </div>

                    <div class="entity-card__body">
                        <?php foreach ($CONFIG['entity_fields'] as $field): ?>
                            <?php if (isset($data[$field['name']]) && $data[$field['name']] !== ''): ?>
                                <div class="entity-card__row">
                                    <span class="entity-card__label"><?= htmlspecialchars($field['label']) ?>:</span>
                                    <span><?= htmlspecialchars($data[$field['name']]) ?></span>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>

                        <div class="entity-card__row">
                            <span class="entity-card__label">Дата создания:</span>
                            <span><?= date('d.m.Y H:i', strtotime($ent['created_at'])) ?></span>
                        </div>
                    </div>

                    <?php if (!empty($ent['reject_reason'])): ?>
                        <div class="entity-card__reason">
                            <strong>Причина отклонения:</strong> <?= htmlspecialchars($ent['reject_reason']) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($ent['review'])): ?>
                        <div class="entity-card__review">
                            💬 <?= htmlspecialchars($ent['review']) ?>
                        </div>
                    <?php endif; ?>

                    <div class="entity-card__footer">
                        <small class="text-muted"><?= date('d.m.Y H:i', strtotime($ent['created_at'])) ?></small>
                        <div class="entity-card__actions">
                            <?php if ($CONFIG['allow_delete']): ?>
                                <a href="dashboard.php?delete=<?= $ent['id'] ?>" class="btn btn--sm btn--danger"
                                   onclick="return confirm('Удалить?')">Удалить</a>
                            <?php endif; ?>

                            <?php if ($CONFIG['allow_reviews']
                                      && in_array($ent['status'], $CONFIG['completed_statuses'])
                                      && empty($ent['review'])): ?>
                                <button class="btn btn--sm btn--outline" onclick="showReviewModal(<?= $ent['id'] ?>)">
                                    Оставить отзыв
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($CONFIG['show_archive'] && !empty($archived)): ?>
        <h3 class="section-title mt-2">🗄 Архив</h3>
        <div class="cards-grid">
            <?php foreach ($archived as $ent): ?>
                <?php $data = getEntityData($ent); ?>
                <div class="entity-card entity-card--archived">
                    <div class="entity-card__header">
                        <span class="entity-card__id">#<?= $ent['id'] ?></span>
                        <span class="status-badge status--archived">Архив</span>
                    </div>
                    <div class="entity-card__body">
                        <?php foreach ($CONFIG['entity_fields'] as $field): ?>
                            <?php if (isset($data[$field['name']]) && $data[$field['name']] !== ''): ?>
                                <div class="entity-card__row">
                                    <span class="entity-card__label"><?= htmlspecialchars($field['label']) ?>:</span>
                                    <span><?= htmlspecialchars($data[$field['name']]) ?></span>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function showReviewModal(id) {
    var html = '<h3>💬 Оставить отзыв</h3>'
        + '<form method="POST">'
        + '<input type="hidden" name="review_id" value="' + id + '">'
        + '<textarea name="review_text" class="modal-textarea" rows="4" placeholder="Ваш отзыв..." required></textarea>'
        + '<br><br><button type="submit" class="btn btn--primary btn--block">Отправить</button>'
        + '</form>';
    openModal(html);
}
</script>

<?php require_once 'footer.php'; ?>
