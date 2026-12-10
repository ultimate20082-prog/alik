<?php
require_once 'db.php';

$q = request_param('q');
$brand = request_param('brand');
$tier = request_param('tier');

$allowedSorts = ['score', 'new', 'name', 'price_asc', 'price_desc'];
$sort = request_param('sort', 'score') ?: 'score';
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'score';
}

$filters = [
    'q'     => $q,
    'brand' => $brand,
    'tier'  => $tier,
    'sort'  => $sort,
];

$perPage = 24;
$page = max(1, (int)request_param('page', '1'));

$allPhones = fetch_phones($conn, $filters);
$resultCount = count($allPhones);
$pageCount = max(1, (int)ceil($resultCount / $perPage));
$page = min($page, $pageCount);
$phones = array_slice($allPhones, ($page - 1) * $perPage, $perPage);

$heading = 'Все смартфоны';
if ($brand !== '') {
    $heading = 'Смартфоны ' . $brand;
} elseif ($tier !== '') {
    $tierHeadings = [
        'Флагман'       => 'Флагманы',
        'Средний класс' => 'Средний класс',
        'Бюджетный'     => 'Бюджетные смартфоны',
        'Игровой'       => 'Игровые смартфоны',
    ];
    $heading = $tierHeadings[$tier] ?? ($tier . ' смартфоны');
}

$pageTitle = ($brand !== '' ? 'Смартфоны ' . $brand : 'Каталог смартфонов') . ' — Zhurtanov Tech';
$pageDescription = 'Информационный каталог смартфонов Zhurtanov Tech: характеристики, подробные описания, оценки по категориям и ориентировочные цены на разные версии памяти.';

$sortOptions = [
    'score'      => 'По среднему баллу',
    'new'        => 'Сначала новые',
    'name'       => 'По названию',
    'price_asc'  => 'Сначала дешевле',
    'price_desc' => 'Сначала дороже',
];

$activeChips = [];
if ($q !== '') {
    $activeChips[] = ['label' => 'Поиск: ' . $q, 'url' => catalog_url(['q' => null])];
}
if ($brand !== '') {
    $activeChips[] = ['label' => 'Бренд: ' . $brand, 'url' => catalog_url(['brand' => null])];
}
if ($tier !== '') {
    $activeChips[] = ['label' => 'Класс: ' . $tier, 'url' => catalog_url(['tier' => null])];
}

include 'block/head.php';
include 'block/header.php';
?>
<div class="layout">
    <aside class="sidebar" id="sidebar" aria-label="Фильтры и меню каталога">
        <?php include 'block/menu.php'; ?>
    </aside>

    <main class="main" id="main">
        <div class="content_main">
            <?php if (!$conn): ?>
                <div class="db-note" role="status">
                    <strong>Демо-режим.</strong>
                    База временно недоступна — каталог показан из резервного файла. Вход и админ-панель могут быть недоступны.
                </div>
            <?php endif; ?>

            <nav class="breadcrumbs" aria-label="Хлебные крошки">
                <a href="index.php">Главная</a>
                <span aria-hidden="true">/</span>
                <?php if ($brand !== '' || $tier !== '' || $q !== ''): ?>
                    <a href="catalog.php">Каталог</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page"><?= e($heading) ?></span>
                <?php else: ?>
                    <span aria-current="page">Каталог</span>
                <?php endif; ?>
            </nav>

            <div class="page-head">
                <div>
                    <span class="section-kicker">Каталог</span>
                    <h1 class="page-title"><?= e($heading) ?></h1>
                    <p class="page-sub">
                        <?php if ($q !== ''): ?>
                            Результаты поиска по запросу «<?= e($q) ?>».
                        <?php else: ?>
                            Характеристики и оценки по категориям. Нажмите на модель, чтобы прочитать подробное описание.
                        <?php endif; ?>
                    </p>
                </div>
                <div class="page-count" aria-label="Найдено моделей">
                    <strong><?= $resultCount ?></strong>
                    <span><?= plural_ru($resultCount, 'модель', 'модели', 'моделей') ?></span>
                </div>
            </div>

            <form class="catalog-toolbar" method="get" action="catalog.php" role="search">
                <?php if ($brand !== ''): ?>
                    <input type="hidden" name="brand" value="<?= e($brand) ?>">
                <?php endif; ?>
                <?php if ($tier !== ''): ?>
                    <input type="hidden" name="tier" value="<?= e($tier) ?>">
                <?php endif; ?>

                <div class="catalog-search">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"></circle>
                        <path d="m20 20-3.5-3.5" stroke-linecap="round"></path>
                    </svg>
                    <label class="sr-only" for="catalogSearch">Поиск по каталогу</label>
                    <input id="catalogSearch" type="search" name="q" value="<?= e($q) ?>" placeholder="Модель, бренд или ОС…" autocomplete="off">
                    <button class="btn btn-primary" type="submit">Найти</button>
                </div>

                <label class="sort-field">
                    <span>Сортировка</span>
                    <select name="sort" data-auto-submit>
                        <?php foreach ($sortOptions as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </form>

            <?php if ($activeChips): ?>
                <div class="active-filters">
                    <span class="active-filters-label">Фильтры:</span>
                    <?php foreach ($activeChips as $chip): ?>
                        <a class="filter-chip" href="<?= e($chip['url']) ?>">
                            <?= e($chip['label']) ?>
                            <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="m6 6 12 12M18 6 6 18" stroke-linecap="round"></path>
                            </svg>
                        </a>
                    <?php endforeach; ?>
                    <a class="filter-reset" href="catalog.php">Сбросить всё</a>
                </div>
            <?php endif; ?>

            <h2 class="sr-only">Результаты каталога</h2>

            <?php if ($phones): ?>
                <div class="grid">
                    <?php foreach ($phones as $row): ?>
                        <?php render_phone_card($row); ?>
                    <?php endforeach; ?>
                </div>

                <?php if ($pageCount > 1): ?>
                    <nav class="pagination" aria-label="Страницы каталога">
                        <?php if ($page > 1): ?>
                            <a class="page-link page-link--nav" href="<?= e(catalog_url(['page' => $page - 1])) ?>">Назад</a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $pageCount; $i++): ?>
                            <a class="page-link <?= $i === $page ? 'is-current' : '' ?>"
                               href="<?= e(catalog_url(['page' => $i])) ?>"
                               <?= $i === $page ? 'aria-current="page"' : '' ?>><?= $i ?></a>
                        <?php endfor; ?>

                        <?php if ($page < $pageCount): ?>
                            <a class="page-link page-link--nav" href="<?= e(catalog_url(['page' => $page + 1])) ?>">Вперёд</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state">
                    <span class="empty-icon" aria-hidden="true">🔍</span>
                    <h3>Ничего не найдено</h3>
                    <p>Попробуйте изменить запрос или сбросить фильтры — возможно, подходящая модель есть в другой категории.</p>
                    <a class="btn btn-primary" href="catalog.php">Сбросить фильтры</a>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php include 'block/footer.php'; ?>
