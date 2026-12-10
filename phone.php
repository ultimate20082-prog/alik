<?php
require_once 'db.php';

$phoneId = (int)request_param('id', '0');
$phone = fetch_phone($conn, $phoneId);

$viewer = sg_current_user($conn);
$isAdmin = $viewer !== null && (string)$viewer['role'] === 'admin';

if (!$phone) {
    http_response_code(404);
    $pageTitle = 'Смартфон не найден — Zhurtanov Tech';
    include 'block/head.php';
    include 'block/header.php';
    ?>
    <div class="layout">
        <aside class="sidebar" id="sidebar" aria-label="Меню каталога">
            <?php include 'block/menu.php'; ?>
        </aside>
        <main class="main" id="main">
            <div class="content_main">
                <div class="empty-state">
                    <span class="empty-icon" aria-hidden="true">📵</span>
                    <h1 class="section-title">Такой модели нет в каталоге</h1>
                    <p>Возможно, ссылка устарела или смартфон был удалён. Вернитесь в каталог и выберите другую модель.</p>
                    <a class="btn btn-primary" href="catalog.php">Открыть каталог</a>
                </div>
            </div>
        </main>
    </div>
    <?php
    include 'block/footer.php';
    exit;
}

$brand = (string)$phone['brand'];
$model = (string)$phone['model'];
$average = sg_average_score($phone);
$categories = sg_categories();
$specs = phone_specs($phone);
$highlights = phone_highlights($phone);
$details = phone_details($phone);
$variants = $phone['_prices'] ?? phone_prices($phone);
$priceMin = (int)($phone['_price_min'] ?? 0);
$similar = fetch_similar($conn, $phone, 4);

$bestKey = 'usability';
$bestScore = -1;
foreach (array_keys($categories) as $key) {
    $score = sg_score($phone, $key);
    if ($score > $bestScore) {
        $bestScore = $score;
        $bestKey = $key;
    }
}

$pageTitle = $brand . ' ' . $model . ' — характеристики и описание | Zhurtanov Tech';
$pageDescription = trim((string)$phone['summary']) ?: ('Характеристики и описание ' . $brand . ' ' . $model . ': экран, камера, батарея и оценки по категориям.');

include 'block/head.php';
include 'block/header.php';
?>
<div class="layout">
    <aside class="sidebar" id="sidebar" aria-label="Меню каталога">
        <?php include 'block/menu.php'; ?>
    </aside>

    <main class="main" id="main">
        <div class="content_main">
            <nav class="breadcrumbs" aria-label="Хлебные крошки">
                <a href="index.php">Главная</a>
                <span aria-hidden="true">/</span>
                <a href="catalog.php">Каталог</a>
                <span aria-hidden="true">/</span>
                <a href="catalog.php?brand=<?= e(urlencode($brand)) ?>"><?= e($brand) ?></a>
                <span aria-hidden="true">/</span>
                <span aria-current="page"><?= e($model) ?></span>
            </nav>

            <div class="phone-hero">
                <div class="phone-hero-media">
                    <span class="card-brand"><?= e($brand) ?></span>
                    <img src="<?= e($phone['_image']) ?>" alt="<?= e($brand . ' ' . $model) ?>"
                         width="420" height="420" decoding="async"
                         onerror="this.onerror=null;this.src='img/no-image.svg';">
                </div>

                <div class="phone-hero-body">
                    <div class="phone-hero-top">
                        <span class="badge <?= e(sg_tier_class((string)$phone['tier'])) ?>"><?= e($phone['tier']) ?></span>
                        <?php if (!empty($phone['year'])): ?>
                            <span class="badge"><?= (int)$phone['year'] ?></span>
                        <?php endif; ?>
                        <span class="badge badge--best"><?= $categories[$bestKey]['icon'] ?> Лучшее: <?= e($categories[$bestKey]['short']) ?></span>
                    </div>

                    <h1 class="phone-title"><?= e($brand) ?> <span><?= e($model) ?></span></h1>
                    <p class="phone-summary"><?= e($phone['summary']) ?></p>

                    <?php if ($highlights): ?>
                        <ul class="phone-highlights">
                            <?php foreach ($highlights as $point): ?>
                                <li><?= e($point) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <div class="phone-hero-foot">
                        <div class="phone-score-simple">
                            <strong><?= $average ?></strong>
                            <span>средний балл из 100</span>
                        </div>

                        <?php if ($variants): ?>
                            <div class="phone-price">
                                <strong><?= count($variants) > 1 ? 'от ' : '' ?><?= e(price_format($priceMin)) ?></strong>
                                <span><?= count($variants) ?> <?= plural_ru(count($variants), 'вариант', 'варианта', 'вариантов') ?> памяти</span>
                            </div>
                        <?php endif; ?>

                        <?php if ($isAdmin): ?>
                            <a class="btn btn-ghost" href="admin.php?action=edit&amp;id=<?= (int)$phone['id'] ?>">Редактировать</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="detail-columns">
                <section class="panel" aria-labelledby="scoresTitle">
                    <div class="panel-head">
                        <h2 id="scoresTitle">Оценки</h2>
                        <span class="panel-note">0–100 баллов</span>
                    </div>

                    <div class="score-list">
                        <?php foreach ($categories as $key => $category): ?>
                            <?php $score = sg_score($phone, $key); ?>
                            <div class="score-item">
                                <div class="score-item-top">
                                    <span class="score-item-name"><span aria-hidden="true"><?= $category['icon'] ?></span> <?= e($category['title']) ?></span>
                                    <b><?= $score ?></b>
                                </div>
                                <span class="score-track" aria-hidden="true"><span style="width:<?= $score ?>%"></span></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <p class="panel-footnote">
                        Победитель номинации — модель с самым высоким баллом в категории.
                        Оценки отражают свойства устройства, а не популярность бренда.
                    </p>
                </section>

                <section class="panel" aria-labelledby="specsTitle">
                    <div class="panel-head">
                        <h2 id="specsTitle">Характеристики</h2>
                        <span class="panel-note"><?= count($specs) ?> параметров</span>
                    </div>

                    <?php if ($specs): ?>
                        <dl class="spec-list">
                            <?php foreach ($specs as $spec): ?>
                                <div class="spec-row">
                                    <dt><?= e($spec['label']) ?></dt>
                                    <dd><?= e($spec['value']) ?></dd>
                                </div>
                            <?php endforeach; ?>
                        </dl>
                    <?php else: ?>
                        <p class="panel-footnote">Характеристики пока не заполнены. Администратор может добавить их в админ-панели.</p>
                    <?php endif; ?>
                </section>
            </div>

            <section class="panel phone-prices" aria-labelledby="pricesTitle">
                <div class="panel-head">
                    <h2 id="pricesTitle">Память и цены</h2>
                    <span class="panel-note">Ориентир — DNS</span>
                </div>

                <?php if ($variants): ?>
                    <div class="storage-price-list">
                        <?php foreach ($variants as $index => $variant): ?>
                            <div class="storage-price-row<?= $index === 0 ? ' is-cheapest' : '' ?>">
                                <span class="storage-price-name"><?= e($variant['label']) ?></span>
                                <span class="storage-price-value"><?= e(price_format($variant['price'])) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="panel-footnote">
                        Цены указаны в рублях и ориентированы на магазин DNS. Они могут отличаться от актуальных:
                        итоговая стоимость зависит от продавца, региона и наличия товара.
                    </p>
                <?php else: ?>
                    <p class="panel-footnote">Варианты памяти и цены пока не заполнены.</p>
                <?php endif; ?>
            </section>

            <section class="panel phone-about" aria-labelledby="detailsTitle">
                <div class="panel-head">
                    <h2 id="detailsTitle">Подробнее о модели</h2>
                    <span class="panel-note">Справочная информация</span>
                </div>
                <div class="phone-about-text">
                    <?php foreach ($details as $paragraph): ?>
                        <p><?= e($paragraph) ?></p>
                    <?php endforeach; ?>
                </div>
            </section>

            <?php if ($similar): ?>
                <section class="section" aria-labelledby="similarTitle">
                    <div class="section-head">
                        <div>
                            <span class="section-kicker">Сравнить</span>
                            <h2 class="section-title" id="similarTitle">Похожие модели</h2>
                        </div>
                        <a class="section-link" href="catalog.php?brand=<?= e(urlencode($brand)) ?>">
                            Все <?= e($brand) ?> →
                        </a>
                    </div>

                    <div class="grid">
                        <?php foreach ($similar as $row): ?>
                            <?php render_phone_card($row); ?>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <section class="contact-panel" aria-labelledby="phoneCtaTitle">
                <div class="contact-copy">
                    <span class="eyebrow">Дальше</span>
                    <h2 id="phoneCtaTitle">Посмотрите другие модели</h2>
                    <p>В каталоге можно сравнить характеристики и оценки, а в рейтингах — узнать победителей по категориям.</p>
                </div>
                <div class="contact-actions">
                    <a class="btn btn-primary" href="rankings.php">К рейтингам</a>
                    <a class="btn btn-ghost" href="catalog.php">В каталог</a>
                </div>
            </section>
        </div>
    </main>
</div>

<?php include 'block/footer.php'; ?>
