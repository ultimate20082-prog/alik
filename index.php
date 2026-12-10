<?php
require_once 'db.php';

$pageTitle = 'Zhurtanov Tech — информационный каталог смартфонов';
$pageDescription = 'Информационный сайт о смартфонах: характеристики, оценки по категориям, победители в номинациях и ориентировочные цены на разные версии памяти.';

$categories = sg_categories();
$allPhones = fetch_phones($conn, ['sort' => 'score', 'exclude_home' => true]);
$leaders = sg_leaders($allPhones);
$newPhones = fetch_phones($conn, ['sort' => 'new', 'limit' => 6, 'exclude_home' => true]);

$brandSet = [];
foreach ($allPhones as $p) { $brandSet[(string)($p['brand'] ?? '')] = true; }
$totalModels = count($allPhones);
$totalBrands = count($brandSet);

include 'block/head.php';
include 'block/header.php';
?>
<div class="layout">
    <aside class="sidebar" id="sidebar" aria-label="Меню каталога">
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

            <section class="hero" aria-labelledby="heroTitle">
                <div class="hero-copy">
                    <h1 id="heroTitle">Смартфоны и их <span>характеристики</span></h1>
                    <p>
                        Информационный сайт-справочник: здесь собраны характеристики популярных моделей,
                        оценки по понятным категориям, победители в номинациях и ориентировочные цены
                        на разные версии памяти. Сайт ничего не продаёт — цены нужны только для сравнения.
                    </p>

                    <form class="hero-search" action="catalog.php" method="get" role="search">
                        <label class="sr-only" for="heroSearch">Поиск смартфона</label>
                        <svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"></circle>
                            <path d="m20 20-3.5-3.5" stroke-linecap="round"></path>
                        </svg>
                        <input id="heroSearch" type="search" name="q" placeholder="Например, iPhone или vivo" autocomplete="off">
                        <button class="btn btn-primary" type="submit">Найти</button>
                    </form>

                    <div class="hero-meta">
                        <span><strong><?= $totalModels ?: '—' ?></strong> <?= plural_ru($totalModels, 'модель', 'модели', 'моделей') ?></span>
                        <span class="hero-meta-dot" aria-hidden="true"></span>
                        <span><strong><?= count($categories) ?></strong> номинаций</span>
                        <span class="hero-meta-dot" aria-hidden="true"></span>
                        <span><strong><?= $totalBrands ?: '—' ?></strong> <?= plural_ru($totalBrands, 'бренд', 'бренда', 'брендов') ?></span>
                    </div>
                </div>
            </section>

            <div class="picker-cta">
                <div>
                    <h2>Не знаете, какую модель выбрать?</h2>
                    <p>Ответьте на 4 коротких вопроса — подберём смартфоны под ваши приоритеты.</p>
                </div>
                <a class="btn btn-primary" href="picker.php">Подбор для меня</a>
            </div>

            <section class="section" aria-labelledby="awardsTitle">
                <div class="section-head">
                    <div>
                        <span class="section-kicker">Номинации</span>
                        <h2 class="section-title" id="awardsTitle">Победители по категориям</h2>
                    </div>
                    <a class="section-link" href="rankings.php">
                        Все рейтинги
                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"></path>
                        </svg>
                    </a>
                </div>

                <?php if ($leaders): ?>
                    <div class="winner-list">
                        <?php foreach ($categories as $key => $category): ?>
                            <?php
                            $leader = $leaders[$key] ?? null;
                            if (!$leader) {
                                continue;
                            }
                            $score = sg_score($leader, $key);
                            ?>
                            <a class="winner-row" href="rankings.php?cat=<?= e($key) ?>">
                                <span class="winner-icon" aria-hidden="true"><?= $category['icon'] ?></span>
                                <span class="winner-main">
                                    <b><?= e($category['title']) ?></b>
                                    <small><?= e($leader['brand']) ?> <?= e($leader['model']) ?></small>
                                </span>
                                <span class="winner-score">
                                    <b><?= $score ?></b>
                                    <small>из 100</small>
                                </span>
                                <span class="winner-arrow" aria-hidden="true">→</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <span class="empty-icon" aria-hidden="true">🏆</span>
                        <h3>Рейтинги ещё не готовы</h3>
                        <p>Добавьте смартфоны в каталог, и победители появятся автоматически.</p>
                    </div>
                <?php endif; ?>
            </section>

            <section class="section" aria-labelledby="newTitle">
                <div class="section-head">
                    <div>
                        <span class="section-kicker">Каталог</span>
                        <h2 class="section-title" id="newTitle">Недавно добавленные модели</h2>
                    </div>
                    <a class="section-link" href="catalog.php">
                        Весь каталог
                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6" stroke-linecap="round" stroke-linejoin="round"></path>
                        </svg>
                    </a>
                </div>

                <?php if ($newPhones): ?>
                    <div class="grid">
                        <?php foreach ($newPhones as $row): ?>
                            <?php render_phone_card($row); ?>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <span class="empty-icon" aria-hidden="true">📱</span>
                        <h3>Пока здесь пусто</h3>
                        <p>Смартфоны не найдены. Загляните позже или добавьте модель через админ-панель.</p>
                    </div>
                <?php endif; ?>
            </section>

        </div>
    </main>
</div>

<?php include 'block/footer.php'; ?>
