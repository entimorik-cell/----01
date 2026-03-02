<?php
require_once __DIR__ . '/config.php';

try {
    // Создаём БД если не существует
    $pdo_temp = new PDO(
        "mysql:host=" . $CONFIG['db_host'] . ";charset=utf8mb4",
        $CONFIG['db_user'],
        $CONFIG['db_pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $pdo_temp->exec("CREATE DATABASE IF NOT EXISTS `" . $CONFIG['db_name'] . "`
                      CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    unset($pdo_temp);

    // Подключаемся к БД
    $pdo = new PDO(
        "mysql:host=" . $CONFIG['db_host'] . ";dbname=" . $CONFIG['db_name'] . ";charset=utf8mb4",
        $CONFIG['db_user'],
        $CONFIG['db_pass'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    // --- Таблица пользователей ---
    $pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
        `id`         INT AUTO_INCREMENT PRIMARY KEY,
        `login`      VARCHAR(255) UNIQUE NOT NULL,
        `password`   VARCHAR(255) NOT NULL,
        `fio`        VARCHAR(255) DEFAULT '',
        `first_name` VARCHAR(255) DEFAULT '',
        `last_name`  VARCHAR(255) DEFAULT '',
        `phone`      VARCHAR(50)  DEFAULT '',
        `email`      VARCHAR(255) DEFAULT '',
        `role`       VARCHAR(20)  DEFAULT 'user',
        `created_at` TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // --- Таблица сущностей (заявки/заказы/карточки) ---
    $defStatus = $CONFIG['default_status'];
    $pdo->exec("CREATE TABLE IF NOT EXISTS `entities` (
        `id`            INT AUTO_INCREMENT PRIMARY KEY,
        `user_id`       INT NOT NULL,
        `status`        VARCHAR(50) DEFAULT '{$defStatus}',
        `reject_reason` TEXT,
        `review`        TEXT,
        `data`          TEXT,
        `is_deleted`    TINYINT DEFAULT 0,
        `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // --- Таблицы каталога (если включён) ---
    if ($CONFIG['has_catalog']) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `catalog` (
            `id`     INT AUTO_INCREMENT PRIMARY KEY,
            `name`   VARCHAR(255) NOT NULL,
            `image`  VARCHAR(500) DEFAULT '',
            `price`  DECIMAL(10,2) DEFAULT 0,
            `params` TEXT,
            `active` TINYINT DEFAULT 1
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Заполняем каталог из конфига (если таблица пуста)
        $check = $pdo->query("SELECT COUNT(*) FROM `catalog`")->fetchColumn();
        if ($check == 0 && !empty($CONFIG['catalog_items'])) {
            $ins = $pdo->prepare("INSERT INTO `catalog` (`id`,`name`,`image`,`price`,`params`) VALUES (?,?,?,?,?)");
            foreach ($CONFIG['catalog_items'] as $item) {
                $ins->execute([
                    $item['id'],
                    $item['name'],
                    isset($item['image']) ? $item['image'] : '',
                    isset($item['price']) ? $item['price'] : 0,
                    json_encode(isset($item['params']) ? $item['params'] : [], JSON_UNESCAPED_UNICODE),
                ]);
            }
        }

        // Таблица заказов
        $pdo->exec("CREATE TABLE IF NOT EXISTS `orders` (
            `id`               INT AUTO_INCREMENT PRIMARY KEY,
            `user_id`          INT NOT NULL,
            `status`           VARCHAR(50) DEFAULT '{$defStatus}',
            `reject_reason`    TEXT,
            `delivery_address` TEXT,
            `created_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Позиции заказа
        $pdo->exec("CREATE TABLE IF NOT EXISTS `order_items` (
            `id`         INT AUTO_INCREMENT PRIMARY KEY,
            `order_id`   INT NOT NULL,
            `catalog_id` INT NOT NULL,
            `quantity`   INT DEFAULT 1,
            `params`     TEXT,
            FOREIGN KEY (`order_id`)   REFERENCES `orders`(`id`)  ON DELETE CASCADE,
            FOREIGN KEY (`catalog_id`) REFERENCES `catalog`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    // --- Создаём администратора если нет ---
    $adm = $pdo->prepare("SELECT `id` FROM `users` WHERE `login` = ?");
    $adm->execute([$CONFIG['admin_login']]);
    if (!$adm->fetch()) {
        $stmt = $pdo->prepare("INSERT INTO `users` (`login`, `password`, `fio`, `role`) VALUES (?,?,?,?)");
        $stmt->execute([
            $CONFIG['admin_login'],
            password_hash($CONFIG['admin_password'], PASSWORD_DEFAULT),
            'Администратор',
            'admin'
        ]);
    }

} catch (PDOException $e) {
    die("Ошибка базы данных: " . $e->getMessage());
}
