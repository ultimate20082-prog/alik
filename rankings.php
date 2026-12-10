<?php
require_once 'db.php';

$categories = sg_categories();
$allPhones = fetch_phones($conn, ['sort' => 'score']);
$leaders = sg_leaders($allPhones);

$activeCat = isset($_GET['cat']) ? (string)$_GET['cat'] : '';
if ($activeCat !== '' && !isset($categories[$activeCat])) {
    $activeCat = '';
}

$showCategories = $activeCat !== ''
    ? [$activeCat => $categories[$activeCat]]
    : $categories;

if ($activeCat !== '') {
    $catInfo = $categories[$activeCat];
    $pageTitle = e($catInfo['title']) . ' — рейтинг смартфонов | Zhurtanov Tech';
    $pageDescription = 'Победители и топ-5 в категории «' . $catInfo['title'] . '». Оценки от 0 до 100 без скрытых коэффициентов.';
} else {
    $pageTitle = 'Рейтинги смартфонов — победители по категориям | Zhurtanov Tech';
    $pageDescription = 'Победители в номинациях Zhurtanov Tech: удобство, камера, производительность, автономность и экран. Оценки по понятным категориям.';
}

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
                    База временно недоступна — рейтинги построены по резервному каталогу.
                </div>
            <?php endif; ?>

            <nav class="breadcrumbs" aria-label="Хлебные крошки">
                <a href="index.php">Главная</a>
                <span aria-hidden="true">/</span>
                <?php if ($activeCat !== ''): ?>
                    <a href="rankings.php">Рейтинги</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page"><?= e($categories[$activeCat]['title']) ?></span>
                <?php else: ?>
                    <span aria-current="page">Рейтинги</span>
                <?php endif; ?>
            </nav>

            <div class="page-head">
                <div>
                    <span class="section-kicker">Номинации</span>
                    <?php if ($activeCat !== ''): ?>
                        <h1 class="page-title"><?= e($categories[$activeCat]['title']) ?></h1>
                        <p class="page-sub">
                            <?= e($categories[$activeCat]['description']) ?>
                            Оценки от 0 до 100 — победитель определяется максимумом балла в категории.
                        </p>
                    <?php else: ?>
                        <h1 class="page-title">Победители по категориям</h1>
                        <p class="page-sub">
                            Для каждой категории выбрана модель с самым высоким баллом. Оценки простые:
                            от 0 до 100, без скрытых коэффициентов. Победитель — это максимум балла в категории.
                        </p>
                    <?php endif; ?>
                </div>
                <div class="page-count" aria-label="Количество номинаций">
                    <strong><?= $activeCat !== '' ? '1' : count($categories) ?></strong>
                    <span><?= $activeCat !== '' ? 'номинация' : 'номинаций' ?></span>
                </div>
            </div>

            <nav class="category-nav" aria-label="Категории рейтинга">
                <a class="category-pill<?= $activeCat === '' ? ' is-active' : '' ?>" href="rankings.php">
                    Все
                </a>
                <?php foreach ($categories as $key => $category): ?>
                    <a class="category-pill<?= $activeCat === $key ? ' is-active' : '' ?>" href="rankings.php?cat=<?= e($key) ?>">
                        <span aria-hidden="true"><?= $category['icon'] ?></span>
                        <?= e($category['title']) ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <?php if (!$allPhones): ?>
                <div class="empty-state">
                    <span class="empty-icon" aria-hidden="true">🏆</span>
                    <h3>Рейтинги ещё не готовы</h3>
                    <p>Добавьте смартфоны в каталог, и победители появятся автоматически.</p>
                </div>
            <?php endif; ?>

            <?php foreach ($showCategories as $key => $category): ?>
                <?php
                $sorted = $allPhones;
                usort($sorted, static function (array $a, array $b) use ($key): int {
                    $diff = sg_score($b, $key) <=> sg_score($a, $key);
                    return $diff !== 0 ? $diff : sg_average_score($b) <=> sg_average_score($a);
                });
                $top = array_slice($sorted, 0, 5);
                $leader = $leaders[$key] ?? ($top[0] ?? null);
                ?>

                <section class="section ranking-section" id="<?= e($key) ?>" aria-labelledby="cat-<?= e($key) ?>">
                    <?php if ($activeCat === ''): ?>
                        <div class="ranking-head">
                            <span class="ranking-icon" aria-hidden="true"><?= $category['icon'] ?></span>
                            <div>
                                <h2 class="section-title" id="cat-<?= e($key) ?>"><?= e($category['title']) ?></h2>
                                <p class="ranking-desc"><?= e($category['description']) ?></p>
                            </div>
                            <a class="section-link" href="rankings.php?cat=<?= e($key) ?>">Только эта категория →</a>
                        </div>
                    <?php else: ?>
                        <div class="ranking-head">
                            <span class="ranking-icon" aria-hidden="true"><?= $category['icon'] ?></span>
                            <div>
                                <h2 class="section-title" id="cat-<?= e($key) ?>">Топ-5 в категории</h2>
                                <p class="ranking-desc"><?= e($category['description']) ?></p>
                            </div>
                            <a class="section-link" href="catalog.php?sort=score">Весь каталог →</a>
                        </div>
                    <?php endif; ?>

                    <?php if ($leader): ?>
                        <div class="leader-simple">
                            <div class="leader-simple-media">
                                <span class="leader-badge">Победитель</span>
                                <img src="<?= e($leader['_image']) ?>" alt="<?= e($leader['brand'] . ' ' . $leader['model']) ?>"
                                     width="240" height="200" loading="lazy"
                                     onerror="this.onerror=null;this.src='img/no-image.svg';">
                            </div>
                            <div class="leader-simple-body">
                                <span class="leader-eyebrow"><?= e($category['title']) ?></span>
                                <h3 class="leader-simple-title"><?= e($leader['brand']) ?> <?= e($leader['model']) ?></h3>
                                <p class="leader-summary"><?= e($leader['summary']) ?></p>
                                <div class="leader-simple-foot">
                                    <span class="leader-simple-score">
                                        <b><?= sg_score($leader, $key) ?></b>
                                        <small>из 100 в категории</small>
                                    </span>
                                    <?php if (($leaderPrice = phone_price_label($leader)) !== ''): ?>
                                        <span class="leader-price"><?= e($leaderPrice) ?></span>
                                    <?php endif; ?>
                                    <a class="btn btn-primary" href="phone.php?id=<?= (int)$leader['id'] ?>">Все характеристики</a>
                                </div>
                            </div>
                        </div>

                        <div class="rank-table-wrap">
                            <table class="rank-table">
                                <caption class="sr-only">Топ-5 в категории «<?= e($category['title']) ?>»</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">#</th>
                                        <th scope="col">Модель</th>
                                        <th scope="col">Класс</th>
                                        <th scope="col">Балл</th>
                                        <th scope="col"><span class="sr-only">Ссылка</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($top as $index => $phone): ?>
                                        <?php $score = sg_score($phone, $key); ?>
                                        <tr>
                                            <td class="rank-pos"><?= $index + 1 ?></td>
                                            <td>
                                                <a class="rank-model" href="phone.php?id=<?= (int)$phone['id'] ?>">
                                                    <img src="<?= e($phone['_image']) ?>" alt="" width="34" height="34" loading="lazy"
                                                         onerror="this.onerror=null;this.src='img/no-image.svg';">
                                                    <span>
                                                        <b><?= e($phone['model']) ?></b>
                                                        <small>
                                                            <?= e($phone['brand']) ?> · <?= (int)$phone['year'] ?>
                                                            <?php if (($rowPrice = phone_price_label($phone)) !== ''): ?>
                                                                · <?= e($rowPrice) ?>
                                                            <?php endif; ?>
                                                        </small>
                                                    </span>
                                                </a>
                                            </td>
                                            <td><span class="badge <?= e(sg_tier_class((string)$phone['tier'])) ?>"><?= e($phone['tier']) ?></span></td>
                                            <td>
                                                <span class="score-bar" aria-label="<?= $score ?> из 100">
                                                    <span class="score-bar-fill" style="width:<?= $score ?>%"></span>
                                                </span>
                                                <b class="score-num"><?= $score ?></b>
                                            </td>
                                            <td class="rank-open"><a href="phone.php?id=<?= (int)$phone['id'] ?>" aria-label="Открыть <?= e($phone['model']) ?>">→</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>

            <?php if ($activeCat === ''): ?>
                <section class="contact-panel" aria-labelledby="rankMethod">
                    <div class="contact-copy">
                        <span class="eyebrow">Как это работает</span>
                        <h2 id="rankMethod">Простые оценки без рекламы</h2>
                        <p>
                            Каждая модель получает пять независимых оценок от 0 до 100. Победитель номинации
                            определяется максимумом балла, а общий рейтинг — средним арифметическим.
                            Никаких платных мест и скрытых весов.
                        </p>
                    </div>
                    <div class="contact-actions">
                        <a class="btn btn-primary" href="catalog.php">Смотреть каталог</a>
                        <a class="btn btn-ghost" href="about.php">О проекте</a>
                    </div>
                </section>
            <?php else: ?>
                <div class="contact-actions" style="margin-top: 8px;">
                    <a class="btn btn-ghost" href="rankings.php">← Все номинации</a>
                    <a class="btn btn-primary" href="catalog.php">Смотреть каталог</a>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php include 'block/footer.php'; ?>
