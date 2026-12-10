<?php
require_once 'db.php';

$pageTitle = 'О нас — контакты | Zhurtanov Tech';
$pageDescription = 'Контакты Zhurtanov Tech: адрес, телефон, электронная почта и связь в Max.';

// Контактные данные — при необходимости замените на свои.
$contacts = [
    'address' => 'г. Москва, ул. Примерная, д. 10',
    'phone'   => '+7 (900) 000-00-00',
    'phone_href' => '+79000000000',
    'email'   => 'hello@zhurtanov.tech',
    'max'     => 'https://max.ru/zhurtanov_tech',
    'max_label' => 'Max: @zhurtanov_tech',
];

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
                <span aria-current="page">О нас</span>
            </nav>

            <div class="page-head">
                <div>
                    <span class="section-kicker">Контакты</span>
                    <h1 class="page-title">О нас</h1>
                    <p class="page-sub">
                        Где мы находимся и как с нами связаться. Для связи используйте почту или Max.
                    </p>
                </div>
            </div>

            <div class="contacts-grid">
                <section class="contacts-card">
                    <div class="contacts-card-icon" aria-hidden="true">📍</div>
                    <h2>Где мы находимся</h2>
                    <p><?= e($contacts['address']) ?></p>
                </section>

                <section class="contacts-card">
                    <div class="contacts-card-icon" aria-hidden="true">📞</div>
                    <h2>Телефон</h2>
                    <p>
                        <a href="tel:<?= e($contacts['phone_href']) ?>"><?= e($contacts['phone']) ?></a>
                    </p>
                </section>

                <section class="contacts-card contacts-card--accent">
                    <div class="contacts-card-icon" aria-hidden="true">✉️</div>
                    <h2>Электронная почта</h2>
                    <p>
                        <a href="mailto:<?= e($contacts['email']) ?>"><?= e($contacts['email']) ?></a>
                    </p>
                    <span class="contacts-note">Основной способ связи</span>
                </section>

                <section class="contacts-card contacts-card--accent">
                    <div class="contacts-card-icon" aria-hidden="true">💬</div>
                    <h2>Max</h2>
                    <p>
                        <a href="<?= e($contacts['max']) ?>" target="_blank" rel="noopener noreferrer">
                            <?= e($contacts['max_label']) ?>
                        </a>
                    </p>
                    <span class="contacts-note">Мессенджер для быстрых вопросов</span>
                </section>
            </div>

            <section class="contacts-banner" aria-labelledby="contactHow">
                <div>
                    <h2 id="contactHow">Как лучше написать</h2>
                    <p>
                        Связаться с нами можно <strong>только по почте</strong> или в <strong>Max</strong>.
                        По телефону мы обычно не принимаем обращения — номер указан для справки.
                    </p>
                </div>
                <div class="contacts-banner-actions">
                    <a class="btn btn-primary" href="mailto:<?= e($contacts['email']) ?>">Написать на почту</a>
                    <a class="btn btn-ghost" href="<?= e($contacts['max']) ?>" target="_blank" rel="noopener noreferrer">Открыть Max</a>
                </div>
            </section>
        </div>
    </main>
</div>

<?php include 'block/footer.php'; ?>
