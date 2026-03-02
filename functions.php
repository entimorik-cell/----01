<?php
session_start();
require_once __DIR__ . '/db.php';

// ======================== АВТОРИЗАЦИЯ ========================

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireAdmin() {
    if (!isAdmin()) {
        header('Location: login.php');
        exit;
    }
}

function getCurrentUser() {
    global $pdo;
    if (!isLoggedIn()) return null;
    $stmt = $pdo->prepare("SELECT * FROM `users` WHERE `id` = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

// ======================== FLASH ========================

function setFlash($type, $msg) {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

// ======================== РЕНДЕР ПОЛЕЙ ========================

function renderField($field, $prefix = '', $value = '') {
    $name  = $prefix . $field['name'];
    $id    = 'field_' . $name;
    $label = htmlspecialchars($field['label']);
    $req   = !empty($field['required']);
    $ph    = htmlspecialchars(isset($field['placeholder']) ? $field['placeholder'] : '');
    $val   = htmlspecialchars((string)$value);
    $reqAttr = $req ? 'required' : '';
    $reqStar = $req ? ' <span class="req">*</span>' : '';

    $dataAttr = '';
    if (!empty($field['depends_on'])) {
        $dataAttr .= ' data-depends-on="' . $prefix . $field['depends_on'] . '"';
        $dataAttr .= " data-options-map='" . json_encode($field['options_map'], JSON_UNESCAPED_UNICODE) . "'";
    }

    $maskAttr = '';
    if (!empty($field['mask'])) {
        $maskAttr = ' data-mask="' . htmlspecialchars($field['mask']) . '"';
    }

    $html = '<div class="form-field"' . $dataAttr . '>';
    $html .= '<label for="' . $id . '">' . $label . $reqStar . '</label>';

    switch ($field['type']) {
        case 'select':
            $html .= '<select name="' . $name . '" id="' . $id . '" ' . $reqAttr . '>';
            $html .= '<option value="">— Выберите —</option>';
            if (!empty($field['options'])) {
                foreach ($field['options'] as $opt) {
                    $sel = ($val === $opt) ? ' selected' : '';
                    $html .= '<option value="' . htmlspecialchars($opt) . '"' . $sel . '>' . htmlspecialchars($opt) . '</option>';
                }
            }
            $html .= '</select>';
            break;

        case 'radio':
            $html .= '<div class="radio-group">';
            $opts = isset($field['options']) ? $field['options'] : [];
            foreach ($opts as $i => $opt) {
                $checked = ($val === $opt) ? ' checked' : '';
                $rid = $id . '_' . $i;
                $html .= '<label class="radio-label">';
                $html .= '<input type="radio" name="' . $name . '" id="' . $rid . '" value="' . htmlspecialchars($opt) . '"' . $checked . ' ' . $reqAttr . '>';
                $html .= ' ' . htmlspecialchars($opt) . '</label>';
            }
            $html .= '</div>';
            break;

        case 'checkbox':
            $checked = $val ? ' checked' : '';
            $html .= '<label class="checkbox-label">';
            $html .= '<input type="checkbox" name="' . $name . '" id="' . $id . '" value="1"' . $checked . '>';
            $html .= ' ' . $label . '</label>';
            break;

        case 'textarea':
            $html .= '<textarea name="' . $name . '" id="' . $id . '" placeholder="' . $ph . '" rows="4" ' . $reqAttr . '>' . $val . '</textarea>';
            break;

        case 'number':
            $min = isset($field['min']) ? ' min="' . $field['min'] . '"' : '';
            $max = isset($field['max']) ? ' max="' . $field['max'] . '"' : '';
            $html .= '<input type="number" name="' . $name . '" id="' . $id . '" value="' . $val . '" placeholder="' . $ph . '"' . $min . $max . ' ' . $reqAttr . '>';
            break;

        case 'date':
            $html .= '<input type="date" name="' . $name . '" id="' . $id . '" value="' . $val . '" ' . $reqAttr . '>';
            break;

        case 'time':
            $html .= '<input type="time" name="' . $name . '" id="' . $id . '" value="' . $val . '" ' . $reqAttr . '>';
            break;

        case 'password':
            $html .= '<input type="password" name="' . $name . '" id="' . $id . '" placeholder="' . $ph . '" ' . $reqAttr . '>';
            break;

        case 'email':
            $html .= '<input type="email" name="' . $name . '" id="' . $id . '" value="' . $val . '" placeholder="' . $ph . '" ' . $reqAttr . '>';
            break;

        case 'tel':
            $html .= '<input type="tel" name="' . $name . '" id="' . $id . '" value="' . $val . '" placeholder="' . $ph . '" ' . $reqAttr . $maskAttr . '>';
            break;

        default:
            $html .= '<input type="text" name="' . $name . '" id="' . $id . '" value="' . $val . '" placeholder="' . $ph . '" ' . $reqAttr . $maskAttr . '>';
            break;
    }

    $html .= '<span class="field-error" id="err_' . $id . '"></span>';
    $html .= '</div>';

    return $html;
}

// ======================== ВАЛИДАЦИЯ ========================

function validateField($field, $value) {
    $label = $field['label'];

    if (!empty($field['required']) && ($value === null || $value === '')) {
        return "Поле «{$label}» обязательно для заполнения";
    }

    if ($value === '' && empty($field['required'])) {
        return null;
    }

    if (!empty($field['min_length']) && mb_strlen($value) < $field['min_length']) {
        return "«{$label}»: минимум {$field['min_length']} символов";
    }

    if (!empty($field['pattern']) && !preg_match($field['pattern'], $value)) {
        return isset($field['error']) ? $field['error'] : "«{$label}»: некорректный формат";
    }

    if ($field['type'] === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
        return "«{$label}»: некорректный email";
    }

    if (isset($field['min']) && $value < $field['min']) {
        return "«{$label}»: минимум {$field['min']}";
    }

    if (isset($field['max']) && $value > $field['max']) {
        return "«{$label}»: максимум {$field['max']}";
    }

    return null;
}

function isUnique($column, $value, $excludeId = null) {
    global $pdo;
    $sql = "SELECT id FROM users WHERE {$column} = ?";
    $params = [$value];
    if ($excludeId) {
        $sql .= " AND id != ?";
        $params[] = $excludeId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return !$stmt->fetch();
}

// ======================== ДАННЫЕ СУЩНОСТИ ========================

function getEntityData($entity) {
    return json_decode(isset($entity['data']) ? $entity['data'] : '{}', true) ?: [];
}

// ======================== CSS ПЕРЕМЕННЫЕ ========================

function getCssVariables() {
    global $CONFIG;
    $vars = '';
    foreach ($CONFIG['colors'] as $k => $v) {
        $vars .= "--clr-{$k}: {$v}; ";
    }
    return $vars;
}

// ======================== СТАТУС-КЛАСС ========================

function statusClass($status) {
    $s = mb_strtolower($status);
    $s = str_replace(' ', '-', $s);
    return 'status--' . $s;
}

// ======================== НАВИГАЦИЯ ========================

function getNavItems() {
    global $CONFIG;
    $items = [];

    // Каталог — виден всем
    if ($CONFIG['has_catalog']) {
        $items[] = ['url' => 'catalog.php', 'label' => $CONFIG['catalog_title'], 'icon' => '📦'];
    }

    if (isLoggedIn() && !isAdmin()) {
        // Корзина — только магазин
        if ($CONFIG['has_catalog']) {
            $items[] = ['url' => 'cart.php', 'label' => 'Корзина', 'icon' => '🛒'];
        }

        // История заказов — магазин
        if ($CONFIG['has_catalog'] && !empty($CONFIG['show_order_history'])) {
            $items[] = ['url' => 'orders.php', 'label' => 'Мои заказы', 'icon' => '📜'];
        }

        // Мои заявки — НЕ магазин
        if (!$CONFIG['has_catalog']) {
            $items[] = ['url' => 'dashboard.php', 'label' => 'Мои ' . $CONFIG['entity']['plural'], 'icon' => '📋'];
            $items[] = ['url' => 'create.php', 'label' => $CONFIG['entity']['create_btn'], 'icon' => '➕'];
        }
    }

    if (isAdmin()) {
        $items[] = ['url' => 'admin.php', 'label' => 'Админ-панель', 'icon' => '⚙️'];
    }

    return $items;
}