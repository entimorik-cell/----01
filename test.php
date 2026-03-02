<?php
$CONFIG = require 'config.php';
echo "<pre>";
print_r($CONFIG);
echo "</pre>";
echo "DB User: " . ($CONFIG['db_user'] ?? 'ПУСТО');