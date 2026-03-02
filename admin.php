<?php
require_once 'functions.php';
requireAdmin();

// ====== Смена статуса ======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_status'])) {
    $entId     = (int)$_POST['entity_id'];
    $newStatus = trim($_POST['new_status']);
    $reason    = trim($_POST['reason'] ?? '');

    // Проверяем что статус валидный
    if (in_array($newStatus, $CONFIG['statuses'])) {
        $table = $CONFIG['has_catalog'] ? 'orders' : 'entities';
        $stmt = $pdo->prepare("UPDATE `{$table}` SET `status` = ?, `reject_reason` = ? WHERE `id` = ?");
        $stmt->execute([$newStatus, $reason ?: null, $entId]);
        setFlash('success', 'Статус обновлён!');
    }

    // Сохраняем GET-параметры (фильтры) при редиректе
    $queryParams = $_GET;
    header('Location: admin.php?' . http_build_query($queryParams));
    exit;
}

// ====== Удаление ======
if (isset($_GET['delete_id']) && $CONFIG['admin_can_delete']) {
    $table = $CONFIG['has_catalog'] ? 'orders' : 'entities';
    $pdo->prepare("DELETE FROM `{$table}` WHERE `id` = ?")->execute([(int)$_GET['delete_id']]);
    setFlash('success', 'Запись удалена');
    header('Location: admin.php');
    exit;
}

// ====== Фильтрация и пагинация ======
$filterStatus = isset($_GET['status']) ? $_GET['status'] : '';
$filterSearch = trim(isset($_GET['search']) ? $_GET['search'] : '');
$page         = max(1, (int)(isset($_GET['page']) ? $_GET['page'] : 1));
$limit        = $CONFIG['pagination'];
$offset       = ($page - 1) * $limit;

if ($CONFIG['has_catalog']) {
    // ===== РЕЖИМ КАТАЛОГА (магазин) =====
    $where  = "1=1";
    $params = [];
    if ($filterStatus !== '') {
        $where .= " AND o.status = ?";
        $params[] = $filterStatus;
    }
    if ($filterSearch !== '') {
        $where .= " AND (u.fio LIKE ? OR u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)";
        $s = '%' . $filterSearch . '%';
        $params[] = $s;
        $params[] = $s;
        $params[] = $s;
        $params[] = $s;
    }

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM `orders` o JOIN `users` u ON o.user_id = u.id WHERE {$where}");
    $countStmt->execute($params);
    $totalRows = $countStmt->fetchColumn();

    $sql = "SELECT o.*, u.fio, u.email, u.phone, u.first_name, u.last_name
            FROM `orders` o JOIN `users` u ON o.user_id = u.id
            WHERE {$where} ORDER BY o.created_at DESC LIMIT {$limit} OFFSET {$offset}";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

} else {
    // ===== РЕЖИМ ЗАЯВОК =====
    $where  = "e.is_deleted = 0";
    $params = [];
    if ($filterStatus !== '') {
        $where .= " AND e.status = ?";
        $params[] = $filterStatus;
    }
    if ($filterSearch !== '') {
        $where .= " AND (u.fio LIKE ? OR u.email LIKE ? OR e.data LIKE ?)";
        $s = '%' . $filterSearch . '%';
        $params[] = $s;
        $params[] = $s;
        $params[] = $s;
    }

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM `entities` e JOIN `users` u ON e.user_id = u.id WHERE {$where}");
    $countStmt->execute($params);
    $totalRows = $countStmt->fetchColumn();

    $sql = "SELECT e.*, u.fio, u.email, u.phone, u.first_name, u.last_name
            FROM `entities` e JOIN `users` u ON e.user_id = u.id
            WHERE {$where} ORDER BY e.created_at DESC LIMIT {$limit} OFFSET {$offset}";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
}

$totalPages = max(1, ceil($totalRows / $limit));

require_once 'header.php';
?>

<div class="animate-fadein">
    <h2 class="section-title">⚙️ Панель администратора</h2>

    <!-- ФИЛЬТРЫ -->
    <?php if ($CONFIG['admin_filters']): ?>
    <div class="admin-filters">
        <form method="GET" class="filters-form">
            <div class="filter-group">
                <label>Статус:</label>
                <select name="status" onchange="this.form.submit()">
                    <option value="">Все</option>
                    <?php foreach ($CONFIG['statuses'] as $s): ?>
                        <option value="<?= htmlspecialchars($s) ?>"
                            <?= ($filterStatus === $s) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($s) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label>Поиск:</label>
                <input type="text" name="search"
                       value="<?= htmlspecialchars($filterSearch) ?>"
                       placeholder="ФИО, email...">
                <button type="submit" class="btn btn--sm btn--primary">🔍</button>
            </div>

            <a href="admin.php" class="btn btn--sm btn--outline">Сбросить</a>
        </form>

        <div class="admin-stats">
            Всего: <strong><?= $totalRows ?></strong>
        </div>
    </div>
    <?php endif; ?>

    <!-- ТАБЛИЦА -->
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Пользователь</th>
                    <th>Контакты</th>
                    <?php if ($CONFIG['has_catalog']): ?>
                        <th>Товары</th>
                        <th>Адрес доставки</th>
                    <?php else: ?>
                        <th>Данные</th>
                    <?php endif; ?>
                    <th>Дата</th>
                    <th>Статус</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="<?= $CONFIG['has_catalog'] ? 8 : 7 ?>" class="text-center text-muted">
                            Нет записей
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><strong><?= $row['id'] ?></strong></td>
                            <td>
                                <?php
                                    $name = $row['fio'];
                                    if (!$name) $name = trim($row['first_name'] . ' ' . $row['last_name']);
                                    echo htmlspecialchars($name ?: '—');
                                ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($row['email']) ?><br>
                                <small><?= htmlspecialchars($row['phone']) ?></small>
                            </td>

                            <?php if ($CONFIG['has_catalog']): ?>
                                <!-- Товары заказа -->
                                <td>
                                    <?php
                                    $oItems = $pdo->prepare("SELECT oi.*, c.name as item_name
                                        FROM `order_items` oi JOIN `catalog` c ON oi.catalog_id = c.id
                                        WHERE oi.order_id = ?");
                                    $oItems->execute([$row['id']]);
                                    foreach ($oItems->fetchAll() as $oi):
                                        $oiParams = json_decode($oi['params'], true) ?: [];
                                    ?>
                                        <div class="order-item-line">
                                            <?= htmlspecialchars($oi['item_name']) ?> × <?= $oi['quantity'] ?>
                                            <?php foreach ($oiParams as $pn => $pv): ?>
                                                <small>(<?= htmlspecialchars($pn) ?>: <?= htmlspecialchars($pv) ?>)</small>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                                <td><?= htmlspecialchars($row['delivery_address'] ?? '—') ?></td>
                            <?php else: ?>
                                <!-- Данные заявки -->
                                <td>
                                    <?php
                                    $data = getEntityData($row);
                                    foreach ($CONFIG['entity_fields'] as $field):
                                        if (isset($data[$field['name']]) && $data[$field['name']] !== ''):
                                    ?>
                                        <div style="margin-bottom:2px;">
                                            <small><strong><?= htmlspecialchars($field['label']) ?>:</strong>
                                            <?= htmlspecialchars($data[$field['name']]) ?></small>
                                        </div>
                                    <?php
                                        endif;
                                    endforeach;
                                    ?>
                                    <?php if (!empty($row['review'])): ?>
                                        <div style="margin-top:4px; color: #1565c0;">
                                            <small>💬 <?= htmlspecialchars($row['review']) ?></small>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>

                            <td><?= date('d.m.Y H:i', strtotime($row['created_at'])) ?></td>

                            <td>
                                <span class="status-badge <?= statusClass($row['status']) ?>">
                                    <?= htmlspecialchars($row['status']) ?>
                                </span>
                                <?php if (!empty($row['reject_reason'])): ?>
                                    <br><small class="text-danger"><?= htmlspecialchars($row['reject_reason']) ?></small>
                                <?php endif; ?>
                            </td>

                            <td>
                                <button class="btn btn--sm btn--outline"
                                    onclick="showStatusModal(<?= $row['id'] ?>, '<?= htmlspecialchars($row['status']) ?>')">
                                    Изменить статус
                                </button>

                                <?php if ($CONFIG['admin_can_delete']): ?>
                                    <a href="admin.php?delete_id=<?= $row['id'] ?>" class="btn btn--sm btn--danger"
                                       onclick="return confirm('Удалить запись #<?= $row['id'] ?>?')">
                                        Удалить
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- ПАГИНАЦИЯ -->
    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <?php
                    $qp = $_GET;
                    $qp['page'] = $p;
                ?>
                <a href="admin.php?<?= http_build_query($qp) ?>"
                   class="pagination-link <?= ($p === $page) ? 'active' : '' ?>">
                    <?= $p ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>

<script>
function showStatusModal(id, currentStatus) {
    var statuses = <?= json_encode($CONFIG['statuses'], JSON_UNESCAPED_UNICODE) ?>;
    var rejectStatuses = <?= json_encode($CONFIG['reject_statuses'], JSON_UNESCAPED_UNICODE) ?>;

    var options = '';
    for (var i = 0; i < statuses.length; i++) {
        var sel = (statuses[i] === currentStatus) ? ' selected' : '';
        options += '<option value="' + statuses[i] + '"' + sel + '>' + statuses[i] + '</option>';
    }

    var html = '<h3>Изменить статус</h3>'
        + '<form method="POST">'
        + '<input type="hidden" name="change_status" value="1">'
        + '<input type="hidden" name="entity_id" value="' + id + '">'
        + '<div class="form-field">'
        + '<label>Новый статус</label>'
        + '<select name="new_status" id="statusSelect" onchange="toggleReason()">' + options + '</select>'
        + '</div>'
        + '<div class="form-field" id="reasonField" style="display:none;">'
        + '<label>Причина</label>'
        + '<textarea name="reason" class="modal-textarea" rows="3" placeholder="Укажите причину..."></textarea>'
        + '</div>'
        + '<button type="submit" class="btn btn--primary btn--block">Сохранить</button>'
        + '</form>';

    openModal(html);
    toggleReason();
}

function toggleReason() {
    var sel = document.getElementById('statusSelect');
    var rf  = document.getElementById('reasonField');
    if (!sel || !rf) return;
    var rejectStatuses = <?= json_encode($CONFIG['reject_statuses'], JSON_UNESCAPED_UNICODE) ?>;
    if (rejectStatuses.indexOf(sel.value) !== -1) {
        rf.style.display = 'block';
    } else {
        rf.style.display = 'none';
    }
}
</script>

<?php require_once 'footer.php'; ?>
