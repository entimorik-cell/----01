<?php
require_once 'config.php';
require_once 'db.php';
require_once 'functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!$CONFIG['has_catalog'] || !isLoggedIn() || isAdmin()) {
    header('Location: index.php');
    exit;
}

// Карта каталога
$catalogMap = [];
foreach ($CONFIG['catalog_items'] as $ci) {
    $catalogMap[$ci['id']] = $ci;
}

// Получение заказов
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();

require_once 'header.php';
?>

<div class="page-wrapper">
    <h1 class="section-title">📜 Мои заказы</h1>

    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <div class="empty-icon">📦</div>
            <h3>У вас пока нет заказов</h3>
            <a href="catalog.php" class="btn btn--primary mt-2">Перейти в каталог</a>
        </div>
    <?php else: ?>
        <div class="cards-grid">
            <?php foreach ($orders as $order): ?>
                <div class="entity-card animate-slideup">
                    <div class="entity-card__header">
                        <span class="entity-card__id">Заказ #<?php echo $order['id']; ?></span>
                        <span class="status-badge <?php echo statusClass($order['status']); ?>">
                            <?php echo htmlspecialchars($order['status']); ?>
                        </span>
                    </div>

                    <div class="entity-card__body">
                        <!-- Товары заказа -->
                        <?php
                        $oItems = $pdo->prepare("SELECT oi.*, c.name as item_name, c.image as item_image
                                                 FROM order_items oi
                                                 JOIN catalog c ON oi.catalog_id = c.id
                                                 WHERE oi.order_id = ?");
                        $oItems->execute([$order['id']]);
                        $orderItems = $oItems->fetchAll();
                        ?>

                        <?php foreach ($orderItems as $oi): ?>
                            <div class="order-history-item">
                                <?php if (!empty($oi['item_image']) && file_exists($oi['item_image'])): ?>
                                    <img src="<?php echo htmlspecialchars($oi['item_image']); ?>"
                                         alt="" class="order-history-item__img">
                                <?php else: ?>
                                    <div class="order-history-item__img order-history-item__placeholder">📦</div>
                                <?php endif; ?>

                                <div class="order-history-item__info">
                                    <strong><?php echo htmlspecialchars($oi['item_name']); ?></strong>
                                    <span class="text-muted"> × <?php echo $oi['quantity']; ?></span>
                                    <?php
                                    $oiParams = json_decode($oi['params'], true) ?: [];
                                    foreach ($oiParams as $pk => $pv): ?>
                                        <span class="cart-item__param"><?php echo htmlspecialchars($pk); ?>: <?php echo htmlspecialchars($pv); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <?php if (!empty($order['delivery_address'])): ?>
                            <div class="entity-card__row">
                                <span class="entity-card__label">Адрес:</span>
                                <span><?php echo htmlspecialchars($order['delivery_address']); ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="entity-card__row">
                            <span class="entity-card__label">Дата:</span>
                            <span><?php echo date('d.m.Y H:i', strtotime($order['created_at'])); ?></span>
                        </div>

                        <?php if (!empty($order['reject_reason'])): ?>
                            <div class="entity-card__reason">
                                Причина отклонения: <?php echo htmlspecialchars($order['reject_reason']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>
