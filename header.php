<?php
require_once 'config.php';
require_once 'db.php';
require_once 'functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
$flash = getFlash();
$navItems = getNavItems();
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($CONFIG['site_name']); ?></title>
    <link rel="stylesheet" href="style.css">
    <style>:root { <?php echo getCssVariables(); ?> }</style>
</head>
<body>

<nav class="navbar">
    <div class="nav-container">
        <a href="index.php" class="nav-brand">
            <?php if ($CONFIG['site_logo'] && file_exists($CONFIG['site_logo'])): ?>
                <img src="<?php echo $CONFIG['site_logo']; ?>" alt="Logo" class="nav-logo">
            <?php endif; ?>
            <span><?php echo htmlspecialchars($CONFIG['site_name']); ?></span>
        </a>

        <button class="nav-toggle" id="navToggle" aria-label="Меню">
            <span></span><span></span><span></span>
        </button>

        <div class="nav-menu" id="navMenu">
            <?php foreach ($navItems as $ni): ?>
                <a href="<?php echo $ni['url']; ?>"
                   class="nav-link <?php echo ($currentPage === $ni['url']) ? 'nav-link--accent' : ''; ?>">
                    <span class="nav-icon"><?php echo $ni['icon']; ?></span>
                    <?php echo htmlspecialchars($ni['label']); ?>
                </a>
            <?php endforeach; ?>

            <?php if (isLoggedIn()): ?>
                <a href="logout.php" class="nav-link nav-link--danger">
                    <span class="nav-icon">🚪</span> Выйти
                </a>
            <?php else: ?>
                <a href="login.php" class="nav-link <?php echo $currentPage === 'login.php' ? 'nav-link--accent' : ''; ?>">
                    <span class="nav-icon">🔑</span> Войти
                </a>
                <a href="register.php" class="nav-link <?php echo $currentPage === 'register.php' ? 'nav-link--accent' : ''; ?>">
                    <span class="nav-icon">📝</span> Регистрация
                </a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main class="main-content animate-fadein">

<?php if ($flash): ?>
    <div class="toast toast--<?php echo $flash['type']; ?>" id="toast">
        <span><?php echo htmlspecialchars($flash['msg']); ?></span>
        <button class="toast-close" onclick="this.parentElement.remove()">×</button>
    </div>
<?php endif; ?>
