<?php
require_once 'functions.php';

if (!$CONFIG['has_catalog']) {
    header('Location: index.php');
    exit;
}

// Добавление в корзину
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (!isLoggedIn()) {
        setFlash('danger', 'Войдите для добавления в корзину');
        header('Location: login.php');
        exit;
    }

    $itemId   = (int)$_POST['catalog_id'];
    $quantity = max(1, (int)($_POST['quantity'] ?? 1));

    // Собираем параметры (цвет, размер и т.д.)
    $params = [];
    foreach ($_POST as $k => $v) {
        if (strpos($k, 'param_') === 0) {
            $paramName = str_replace('param_', '', $k);
            $params[$paramName] = $v;
        }
    }

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $_SESSION['cart'][] = [
        'catalog_id' => $itemId,
        'quantity'    => $quantity,
        'params'      => $params,
    ];

    setFlash('success', 'Товар добавлен в корзину!');
    header('Location: catalog.php');
    exit;
}

$catalogItems = $CONFIG['catalog_items'];

require_once 'header.php';
?>

<div class="animate-fadein">
    <h2 class="section-title"><?= htmlspecialchars($CONFIG['catalog_title']) ?></h2>

    <div class="catalog-search">
        <input type="text" id="catalogSearch" class="search-input" placeholder="🔍 Поиск по названию...">
    </div>

    <div class="catalog-grid">
        <?php foreach ($catalogItems as $item): ?>
            <div class="catalog-card animate-slideup"
                 data-name="<?= htmlspecialchars(mb_strtolower($item['name'])) ?>">

                <div class="catalog-card__image">
                    <?php if (!empty($item['image']) && file_exists($item['image'])): ?>
                        <img src="<?= htmlspecialchars($item['image']) ?>"
                             alt="<?= htmlspecialchars($item['name']) ?>">
                    <?php else: ?>
                        <span class="catalog-card__image--placeholder">📦</span>
                    <?php endif; ?>
                </div>

                <div class="catalog-card__body">
                    <h3><?= htmlspecialchars($item['name']) ?></h3>

                    <?php if (!empty($item['price'])): ?>
                        <div class="catalog-card__price"><?= number_format($item['price'], 0, '.', ' ') ?> ₽</div>
                    <?php endif; ?>

                    <?php if (isLoggedIn() && !isAdmin()): ?>
                        <form method="POST" class="catalog-card__form">
                            <input type="hidden" name="catalog_id" value="<?= $item['id'] ?>">
                            <input type="hidden" name="add_to_cart" value="1">

                            <?php if (!empty($item['params'])): ?>
                                <?php foreach ($item['params'] as $pName => $pOptions): ?>
                                    <div class="mini-field">
                                        <label><?= htmlspecialchars($pName) ?></label>
                                        <select name="param_<?= htmlspecialchars($pName) ?>" required>
                                            <?php foreach ($pOptions as $opt): ?>
                                                <option value="<?= htmlspecialchars($opt) ?>"><?= htmlspecialchars($opt) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>

                            <div class="mini-field">
                                <label>Кол-во</label>
                                <input type="number" name="quantity" value="1" min="1" max="99">
                            </div>

                            <button type="submit" class="btn btn--primary btn--sm">🛒 В корзину</button>
                        </form>
                    <?php elseif (!isLoggedIn()): ?>
                        <p class="text-muted" style="font-size:.85rem; margin-top:.5rem;">
                            <a href="login.php">Войдите</a> для покупки
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
document.getElementById('catalogSearch').addEventListener('input', function() {
    var q = this.value.toLowerCase();
    document.querySelectorAll('.catalog-card').forEach(function(card) {
        card.style.display = card.dataset.name.indexOf(q) !== -1 ? '' : 'none';
    });
});
</script>

<?php require_once 'footer.php'; ?>
