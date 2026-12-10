<?php
$menuStats = get_catalog_stats($conn);
$menuBrands = fetch_brands($conn, 7);
$menuCurrent = current_query();
$menuPage = basename((string)($_SERVER['PHP_SELF'] ?? 'index.php'));
$menuTotal = (int)($menuStats['total'] ?? 0);

$allPhonesActive = $menuPage === 'catalog.php'
    && empty($menuCurrent['q'])
    && empty($menuCurrent['brand'])
    && empty($menuCurrent['tier'])
    && ($menuCurrent['sort'] ?? 'score') === 'score';

$brandInitial = static function (string $brand): string {
    if ($brand === '') {
        return '?';
    }
    return function_exists('mb_substr') ? mb_substr($brand, 0, 1, 'UTF-8') : substr($brand, 0, 1);
};
?>
<div class="sidebar-head">
    <button class="sidebar-close" type="button" data-nav-close aria-label="Закрыть меню">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="m6 6 12 12M18 6 6 18" stroke-linecap="round"></path>
        </svg>
    </button>

    <div class="sidebar-title">
        <span class="sidebar-kicker">
            <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round"></path>
            </svg>
            Навигация
        </span>
        <strong>Быстрый доступ</strong>
        <small>Все разделы сайта в одной панели</small>
    </div>

    <form class="sidebar-search" action="catalog.php" method="get" role="search">
        <label class="sr-only" for="sidebarSearch">Поиск смартфона</label>
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="11" cy="11" r="7"></circle>
            <path d="m20 20-3.5-3.5" stroke-linecap="round"></path>
        </svg>
        <input id="sidebarSearch" type="search" name="q" value="<?= e($menuCurrent['q'] ?? '') ?>" placeholder="Найти смартфон" autocomplete="off">
    </form>
</div>

<div class="menu-group">
    <div class="menu_title">Разделы</div>
    <ul class="menu">
        <li>
            <a href="index.php" class="<?= $menuPage === 'index.php' ? 'active' : '' ?>" <?= $menuPage === 'index.php' ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1Z" stroke-linejoin="round"></path>
                </svg>
                <span>Главная</span>
            </a>
        </li>
        <li>
            <a href="catalog.php" class="<?= $allPhonesActive ? 'active' : '' ?>" <?= $allPhonesActive ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7" rx="2"></rect>
                    <rect x="14" y="3" width="7" height="7" rx="2"></rect>
                    <rect x="3" y="14" width="7" height="7" rx="2"></rect>
                    <rect x="14" y="14" width="7" height="7" rx="2"></rect>
                </svg>
                <span>Все смартфоны</span>
                <span class="count"><?= $menuTotal ?></span>
            </a>
        </li>
        <li>
            <a href="rankings.php" class="<?= $menuPage === 'rankings.php' ? 'active' : '' ?>" <?= $menuPage === 'rankings.php' ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M4 19V9M10 19V5M16 19v-7M22 19H2" stroke-linecap="round"></path>
                </svg>
                <span>Рейтинги</span>
            </a>
        </li>
        <li>
            <a href="picker.php" class="<?= $menuPage === 'picker.php' ? 'active' : '' ?>" <?= $menuPage === 'picker.php' ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M12 3v3M12 18v3M3 12h3M18 12h3" stroke-linecap="round"></path>
                    <circle cx="12" cy="12" r="4.5"></circle>
                    <path d="m15.5 8.5 1.5-1.5M7 17l1.5-1.5M8.5 8.5 7 7M17 17l-1.5-1.5" stroke-linecap="round"></path>
                </svg>
                <span>Подбор для меня</span>
            </a>
        </li>
        <li>
            <a href="catalog.php?sort=new" class="<?= ($menuPage === 'catalog.php' && ($menuCurrent['sort'] ?? '') === 'new') ? 'active' : '' ?>">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8Z" stroke-linejoin="round"></path>
                    <path d="m19 16 .9 2.1L22 19l-2.1.9L19 22l-.9-2.1L16 19l2.1-.9Z" stroke-linejoin="round"></path>
                </svg>
                <span>Новинки</span>
            </a>
        </li>
        <li>
            <a href="about.php" class="<?= $menuPage === 'about.php' ? 'active' : '' ?>" <?= $menuPage === 'about.php' ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"></circle>
                    <path d="M12 11v6M12 7.5v.01" stroke-linecap="round"></path>
                </svg>
                <span>О проекте</span>
            </a>
        </li>
        <li>
            <a href="contacts.php" class="<?= $menuPage === 'contacts.php' ? 'active' : '' ?>" <?= $menuPage === 'contacts.php' ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M12 21s-7-5.2-7-11a7 7 0 1 1 14 0c0 5.8-7 11-7 11Z" stroke-linejoin="round"></path>
                    <circle cx="12" cy="10" r="2.5"></circle>
                </svg>
                <span>О нас</span>
            </a>
        </li>
    </ul>
</div>

<div class="menu-group">
    <div class="menu_title">По классу</div>
    <ul class="menu menu-budget">
        <li><a href="catalog.php?tier=<?= urlencode('Флагман') ?>" class="<?= filter_active('tier', 'Флагман') ? 'active' : '' ?>"><span class="menu-dot"></span>Флагманы</a></li>
        <li><a href="catalog.php?tier=<?= urlencode('Средний класс') ?>" class="<?= filter_active('tier', 'Средний класс') ? 'active' : '' ?>"><span class="menu-dot"></span>Средний класс</a></li>
        <li><a href="catalog.php?tier=<?= urlencode('Бюджетный') ?>" class="<?= filter_active('tier', 'Бюджетный') ? 'active' : '' ?>"><span class="menu-dot"></span>Бюджетные</a></li>
        <li><a href="catalog.php?tier=<?= urlencode('Игровой') ?>" class="<?= filter_active('tier', 'Игровой') ? 'active' : '' ?>"><span class="menu-dot"></span>Игровые</a></li>
    </ul>
</div>

<?php if ($menuBrands): ?>
<div class="menu-group">
    <div class="menu_title">Бренды</div>
    <ul class="menu menu-brands">
        <?php foreach ($menuBrands as $item): ?>
            <?php $brandName = (string)$item['brand']; ?>
            <li>
                <a href="catalog.php?brand=<?= e(urlencode($brandName)) ?>" class="<?= filter_active('brand', $brandName) ? 'active' : '' ?>">
                    <span class="brand-initial"><?= e($brandInitial($brandName)) ?></span>
                    <span class="brand-name"><?= e($brandName) ?></span>
                    <span class="count"><?= (int)$item['count'] ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<?php $menuUser = sg_current_user($conn ?? null); ?>
<div class="menu-group menu-account">
    <div class="menu_title">Аккаунт</div>
    <ul class="menu">
        <?php if ($menuUser): ?>
            <?php if ((string)($menuUser['role'] ?? '') === 'admin'): ?>
                <li>
                    <a href="admin.php">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M12 3 19 6v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6Z" stroke-linejoin="round"></path>
                            <path d="m9 12 2 2 4-4" stroke-linecap="round" stroke-linejoin="round"></path>
                        </svg>
                        <span>Админ-панель</span>
                    </a>
                </li>
            <?php endif; ?>
            <li>
                <a href="logout.php">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" stroke-linecap="round" stroke-linejoin="round"></path>
                    </svg>
                    <span>Выйти</span>
                </a>
            </li>
        <?php else: ?>
            <li>
                <a href="login.php">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3" stroke-linecap="round" stroke-linejoin="round"></path>
                    </svg>
                    <span>Войти</span>
                </a>
            </li>
            <li>
                <a href="register.php">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="9" cy="8" r="4"></circle>
                        <path d="M3 21v-2a6 6 0 0 1 6-6h0M19 8v6M22 11h-6" stroke-linecap="round" stroke-linejoin="round"></path>
                    </svg>
                    <span>Регистрация</span>
                </a>
            </li>
        <?php endif; ?>
    </ul>
</div>
