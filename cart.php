<?php
require_once 'functions.php';
requireLogin();

if (!$CONFIG['has_catalog']) {
    header('Location: index.php');
    exit;
}

$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];

// Удаление из корзины
if (isset($_GET['remove'])) {
    $idx = (int)$_GET['remove'];
    if (isset($cart[$idx])) {
        array_splice($cart, $idx, 1);
        $_SESSION['cart'] = $cart;
    }
    header('Location: cart.php');
    exit;
}

// Оформление заказа
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $address = trim($_POST['delivery_address'] ?? '');
    if ($address !== '' && !empty($cart)) {
        $stmt = $pdo->prepare("INSERT INTO `orders` (`user_id`, `status`, `delivery_address`) VALUES (?,?,?)");
        $stmt->execute([$_SESSION['user_id'], $CONFIG['default_status'], $address]);
        $orderId = $pdo->lastInsertId();

        $ins = $pdo->prepare("INSERT INTO `order_items` (`order_id`, `catalog_id`, `quantity`, `params`) VALUES (?,?,?,?)");
        foreach ($cart as $item) {
            $ins->execute([
                $orderId,
                $item['catalog_id'],
                $item['quantity'],
                json_encode(isset($item['params']) ? $item['params'] : [], JSON_UNESCAPED_UNICODE),
            ]);
        }

        $_SESSION['cart'] = [];
        setFlash('success', 'Заказ оформлен!');
        header('Location: dashboard.php');
        exit;
    }
}

// Карта каталога id => item
$catalogMap = [];
foreach ($CONFIG['catalog_items'] as $ci) {
    $catalogMap[$ci['id']] = $ci;
}

require_once 'header.php';
?>

<div class="animate-fadein">
    <h2 class="section-title">🛒 Корзина</h2>

    <?php if (empty($cart)): ?>
        <div class="empty-state">
            <div class="empty-icon">🛒</div>
            <p>Корзина пуста</p>
            <a href="catalog.php" class="btn btn--primary mt-2">Перейти в каталог</a>
        </div>
    <?php else: ?>
        <div class="cart-items">
            <?php foreach ($cart as $idx => $item): ?>
                <?php
                    $ci = isset($catalogMap[$item['catalog_id']]) ? $catalogMap[$item['catalog_id']] : null;
                    if (!$ci) continue;
                ?>
                <div class="cart-item animate-slidein">
                    <?php if (!empty($ci['image']) && file_exists($ci['image'])): ?>
                        <img src="<?= htmlspecialchars($ci['image']) ?>" class="cart-item__img" alt="">
                    <?php endif; ?>

                    <div class="cart-item__info">
                        <h4><?= htmlspecialchars($ci['name']) ?></h4>
                        <?php if (!empty($item['params'])): ?>
                            <?php foreach ($item['params'] as $pn => $pv): ?>
                                <span class="cart-item__param"><?= htmlspecialchars($pn) ?>: <?= htmlspecialchars($pv) ?></span>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <div>Кол-во: <?= (int)$item['quantity'] ?></div>
                    </div>

                    <a href="cart.php?remove=<?= $idx ?>" class="btn btn--sm btn--danger">✕</a>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="checkout-form">
            <form method="POST">
                <input type="hidden" name="checkout" value="1">
                <div class="form-field">
                    <label for="delivery_address">Адрес доставки <span class="req">*</span></label>
                    <input type="text" name="delivery_address" id="delivery_address" required
                           placeholder="г. Москва, ул. ...">
                </div>
                <button type="submit" class="btn btn--primary btn--block btn--lg">Оформить заказ</button>
            </form>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'footer.php'; ?>
