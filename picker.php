<?php
require_once 'db.php';

$pageTitle = 'Подбор смартфона для меня | Zhurtanov Tech';
$pageDescription = 'Ответьте на несколько вопросов — и мы подберём смартфоны из каталога под ваши приоритеты: камера, батарея, производительность и удобство.';

$options = sg_picker_options();
$allPhones = fetch_phones($conn, ['sort' => 'score']);

$submitted = request_param('go') === '1' || $_SERVER['REQUEST_METHOD'] === 'POST';

$answers = [
    'tier' => request_param('tier') !== '' ? request_param('tier') : post_param('tier'),
    'priority' => request_param('priority') !== '' ? request_param('priority') : post_param('priority'),
    'priority2' => request_param('priority2') !== '' ? request_param('priority2') : post_param('priority2'),
    'new' => (request_param('new') !== '' ? request_param('new') : post_param('new')) === '1',
];

// Нормализация tier: пустая строка = любой
if ($answers['tier'] !== '' && !isset($options['tier'][$answers['tier']])) {
    $answers['tier'] = '';
}
if ($answers['priority'] !== '' && !isset($options['priority'][$answers['priority']])) {
    $answers['priority'] = '';
}
if ($answers['priority2'] !== '' && !isset($options['priority'][$answers['priority2']])) {
    $answers['priority2'] = '';
}

$picks = [];
if ($submitted && $answers['priority'] !== '') {
    $picks = sg_pick_phones($allPhones, $answers, 5);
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
            <nav class="breadcrumbs" aria-label="Хлебные крошки">
                <a href="index.php">Главная</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Подбор для меня</span>
            </nav>

            <div class="page-head">
                <div>
                    <span class="section-kicker">Персональный подбор</span>
                    <h1 class="page-title">Подбор «для меня»</h1>
                    <p class="page-sub">
                        Ответьте на несколько вопросов — мы отфильтруем каталог и покажем модели,
                        которые лучше всего подходят под ваши приоритеты. Цены на версии памяти
                        указаны для ориентира.
                    </p>
                </div>
            </div>

            <form class="picker-form" method="get" action="picker.php">
                <input type="hidden" name="go" value="1">

                <section class="picker-step" aria-labelledby="pickTier">
                    <div class="picker-step-head">
                        <span class="picker-step-num">1</span>
                        <div>
                            <h2 id="pickTier">Какой класс устройства?</h2>
                            <p>Можно оставить «любой», если класс не важен.</p>
                        </div>
                    </div>
                    <div class="picker-options picker-options--tier">
                        <?php
                        $tierIcons = [
                            '' => '✨',
                            'Флагман' => '👑',
                            'Средний класс' => '📱',
                            'Бюджетный' => '💰',
                            'Игровой' => '🎮',
                        ];
                        foreach ($options['tier'] as $value => $label):
                            $id = 'tier_' . md5((string)$value);
                            $icon = $tierIcons[$value] ?? '📱';
                        ?>
                            <label class="picker-option">
                                <input type="radio" name="tier" value="<?= e((string)$value) ?>" id="<?= e($id) ?>"
                                    <?= (string)$answers['tier'] === (string)$value ? 'checked' : '' ?>>
                                <span class="picker-option-card">
                                    <span class="picker-option-icon" aria-hidden="true"><?= $icon ?></span>
                                    <b><?= e($label) ?></b>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="picker-step" aria-labelledby="pickPriority">
                    <div class="picker-step-head">
                        <span class="picker-step-num">2</span>
                        <div>
                            <h2 id="pickPriority">Что важнее всего?</h2>
                            <p>Главный приоритет сильнее всего влияет на подбор.</p>
                        </div>
                    </div>
                    <div class="picker-options">
                        <?php foreach ($options['priority'] as $key => $item): ?>
                            <label class="picker-option">
                                <input type="radio" name="priority" value="<?= e($key) ?>" required
                                    <?= $answers['priority'] === $key ? 'checked' : '' ?>>
                                <span class="picker-option-card">
                                    <span class="picker-option-icon" aria-hidden="true"><?= $item['icon'] ?></span>
                                    <b><?= e($item['title']) ?></b>
                                    <small><?= e($item['hint']) ?></small>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="picker-step" aria-labelledby="pickPriority2">
                    <div class="picker-step-head">
                        <span class="picker-step-num">3</span>
                        <div>
                            <h2 id="pickPriority2">Что ещё важно? <span class="picker-optional">необязательно</span></h2>
                            <p>Второй приоритет усилит подходящие модели.</p>
                        </div>
                    </div>
                    <div class="picker-options">
                        <label class="picker-option">
                            <input type="radio" name="priority2" value=""
                                <?= $answers['priority2'] === '' ? 'checked' : '' ?>>
                            <span class="picker-option-card">
                                <b>Не важно</b>
                                <small>Учитывать только главный приоритет</small>
                            </span>
                        </label>
                        <?php foreach ($options['priority'] as $key => $item): ?>
                            <label class="picker-option">
                                <input type="radio" name="priority2" value="<?= e($key) ?>"
                                    <?= $answers['priority2'] === $key ? 'checked' : '' ?>>
                                <span class="picker-option-card">
                                    <span class="picker-option-icon" aria-hidden="true"><?= $item['icon'] ?></span>
                                    <b><?= e($item['title']) ?></b>
                                    <small><?= e($item['hint']) ?></small>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="picker-step" aria-labelledby="pickNew">
                    <div class="picker-step-head">
                        <span class="picker-step-num">4</span>
                        <div>
                            <h2 id="pickNew">Нужны более новые модели?</h2>
                            <p>Небольшой бонус моделям 2024–2026 годов.</p>
                        </div>
                    </div>
                    <div class="picker-options picker-options--tier">
                        <label class="picker-option">
                            <input type="radio" name="new" value="0" <?= !$answers['new'] ? 'checked' : '' ?>>
                            <span class="picker-option-card">
                                <span class="picker-option-icon" aria-hidden="true">🗓️</span>
                                <b>Неважно</b>
                            </span>
                        </label>
                        <label class="picker-option">
                            <input type="radio" name="new" value="1" <?= $answers['new'] ? 'checked' : '' ?>>
                            <span class="picker-option-card">
                                <span class="picker-option-icon" aria-hidden="true">🆕</span>
                                <b>Да, поновее</b>
                            </span>
                        </label>
                    </div>
                </section>

                <div class="picker-actions">
                    <button class="btn btn-primary" type="submit">Подобрать модели</button>
                    <?php if ($submitted): ?>
                        <a class="btn btn-ghost" href="picker.php">Сбросить</a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if ($submitted && $answers['priority'] === ''): ?>
                <div class="empty-state">
                    <span class="empty-icon" aria-hidden="true">✋</span>
                    <h3>Выберите главный приоритет</h3>
                    <p>Без ответа на второй вопрос подбор не запустится.</p>
                </div>
            <?php elseif ($submitted && !$picks): ?>
                <div class="empty-state">
                    <span class="empty-icon" aria-hidden="true">🔎</span>
                    <h3>Ничего не нашлось</h3>
                    <p>Попробуйте другой класс или уберите фильтр «поновее».</p>
                </div>
            <?php elseif ($picks): ?>
                <?php
                $primaryMeta = $options['priority'][$answers['priority']] ?? null;
                $secondaryMeta = $answers['priority2'] !== '' ? ($options['priority'][$answers['priority2']] ?? null) : null;
                ?>
                <section class="section picker-results" aria-labelledby="pickResults">
                    <div class="section-head">
                        <div>
                            <span class="section-kicker">Результат</span>
                            <h2 class="section-title" id="pickResults">Вам могут подойти</h2>
                            <p class="page-sub" style="margin-top:6px;">
                                Главное:
                                <strong><?= e($primaryMeta['title'] ?? $answers['priority']) ?></strong>
                                <?php if ($secondaryMeta): ?>
                                    · дополнительно: <strong><?= e($secondaryMeta['title']) ?></strong>
                                <?php endif; ?>
                                <?php if ($answers['tier'] !== ''): ?>
                                    · класс: <strong><?= e($answers['tier']) ?></strong>
                                <?php endif; ?>
                            </p>
                        </div>
                        <span class="page-count" aria-label="Количество рекомендаций">
                            <strong><?= count($picks) ?></strong>
                            <span><?= plural_ru(count($picks), 'вариант', 'варианта', 'вариантов') ?></span>
                        </span>
                    </div>

                    <div class="picker-list">
                        <?php foreach ($picks as $index => $item): ?>
                            <?php
                            $phone = $item['phone'];
                            $match = (int)$item['match'];
                            $image = $phone['_image'] ?? resolve_phone_image($phone);
                            $brand = (string)($phone['brand'] ?? '');
                            $model = (string)($phone['model'] ?? '');
                            $tier = (string)($phone['tier'] ?? '');
                            $year = (int)($phone['year'] ?? 0);
                            $summary = (string)($phone['summary'] ?? '');
                            ?>
                            <article class="picker-card<?= $index === 0 ? ' picker-card--top' : '' ?>">
                                <div class="picker-card-rank" aria-hidden="true">#<?= $index + 1 ?></div>
                                <div class="picker-card-media">
                                    <img src="<?= e($image) ?>" alt="<?= e($brand . ' ' . $model) ?>"
                                         width="180" height="160" loading="lazy"
                                         onerror="this.onerror=null;this.src='img/no-image.svg';">
                                </div>
                                <div class="picker-card-body">
                                    <div class="picker-card-top">
                                        <div>
                                            <span class="picker-card-brand"><?= e($brand) ?><?= $year > 0 ? ' · ' . $year : '' ?></span>
                                            <h3 class="picker-card-title">
                                                <a href="phone.php?id=<?= (int)$phone['id'] ?>"><?= e($model) ?></a>
                                            </h3>
                                        </div>
                                        <div class="picker-match" title="Насколько модель совпадает с ответами">
                                            <b><?= $match ?></b>
                                            <span>совпадение</span>
                                        </div>
                                    </div>

                                    <?php if ($summary !== ''): ?>
                                        <p class="picker-card-summary"><?= e($summary) ?></p>
                                    <?php endif; ?>

                                    <div class="picker-card-meta">
                                        <?php if ($tier !== ''): ?>
                                            <span class="badge <?= e(sg_tier_class($tier)) ?>"><?= e($tier) ?></span>
                                        <?php endif; ?>
                                        <?php if (($priceLabel = phone_price_label($phone)) !== ''): ?>
                                            <span class="picker-price"><?= e($priceLabel) ?></span>
                                        <?php endif; ?>
                                        <?php foreach ($item['reasons'] as $reason): ?>
                                            <span class="picker-chip"><?= e($reason) ?></span>
                                        <?php endforeach; ?>
                                    </div>

                                    <div class="picker-card-actions">
                                        <a class="btn btn-primary btn-sm" href="phone.php?id=<?= (int)$phone['id'] ?>">Подробнее</a>
                                        <a class="btn btn-ghost btn-sm" href="rankings.php?cat=<?= e($answers['priority']) ?>">Рейтинг по приоритету</a>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php include 'block/footer.php'; ?>
