<?php
$currentFilters = current_query();
$headerSearch = (string)($currentFilters['q'] ?? '');
$headerUser = sg_current_user($conn ?? null);
?>
<header class="site-header" id="siteHeader">
    <div class="header-inner">
        <a class="logo" href="index.php">
            <span class="logo-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.8">
                    <rect x="6.5" y="2.5" width="11" height="19" rx="3"></rect>
                    <path d="M10 18.5h4" stroke-linecap="round"></path>
                </svg>
            </span>
            <span class="logo-text">
                <span>Zhurtanov<span class="logo-accent">Tech</span></span>
                <small>информационный каталог</small>
            </span>
        </a>

        <form class="header-search" action="catalog.php" method="get" role="search">
            <label class="sr-only" for="headerSearch">Поиск по каталогу</label>
            <input id="headerSearch" type="search" name="q" value="<?= e($headerSearch) ?>" placeholder="Найти смартфон…" autocomplete="off">
            <button type="submit" aria-label="Найти">
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path d="m20 20-3.5-3.5" stroke-linecap="round"></path>
                </svg>
            </button>
        </form>

        <button class="theme-toggle" id="themeToggle" type="button" aria-label="Переключить тему" title="Светлая / тёмная тема">
            <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path d="M21 14.5A8.5 8.5 0 0 1 9.5 3 7 7 0 1 0 21 14.5Z" stroke-linejoin="round"></path>
            </svg>
            <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <circle cx="12" cy="12" r="4.2"></circle>
                <path d="M12 2.8v1.8M12 19.4v1.8M2.8 12h1.8M19.4 12h1.8M5.1 5.1l1.3 1.3M17.6 17.6l1.3 1.3M5.1 18.9l1.3-1.3M17.6 6.4l1.3-1.3" stroke-linecap="round"></path>
            </svg>
        </button>

        <div class="header-account">
            <?php if ($headerUser): ?>
                <?php if ((string)$headerUser['role'] === 'admin'): ?>
                    <a class="account-admin" href="admin.php">Админ-панель</a>
                <?php endif; ?>
                <span class="account-name" title="<?= e($headerUser['email']) ?>"><?= e($headerUser['name']) ?></span>
                <a class="account-logout" href="logout.php">Выйти</a>
            <?php else: ?>
                <a class="account-login" href="login.php">Войти</a>
                <a class="btn btn-primary btn-sm" href="register.php">Регистрация</a>
            <?php endif; ?>
        </div>

        <button class="burger" id="burger" type="button" aria-label="Открыть меню" aria-controls="sidebar" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>
    </div>
</header>

<?php $headerFlashes = sg_take_flashes(); ?>
<?php if ($headerFlashes): ?>
    <div class="flash-bar">
        <div class="flash-inner">
            <?php foreach ($headerFlashes as $flash): ?>
                <div class="alert alert--<?= ($flash['type'] ?? '') === 'error' ? 'error' : 'success' ?>" role="status">
                    <p><?= e($flash['message'] ?? '') ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<div class="nav-overlay" data-nav-close aria-hidden="true"></div>
