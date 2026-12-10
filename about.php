<?php
require_once 'db.php';

$pageTitle = 'О проекте — Zhurtanov Tech';
$pageDescription = 'Что такое Zhurtanov Tech: информационный каталог смартфонов с характеристиками, оценками и рейтингами. Без магазина и рекламы.';

$aboutUser = sg_current_user($conn);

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
                <span aria-current="page">О проекте</span>
            </nav>

            <div class="page-head">
                <div>
                    <span class="section-kicker">О проекте</span>
                    <h1 class="page-title">Что это за сайт</h1>
                    <p class="page-sub">
                        Кратко о Zhurtanov Tech: зачем он нужен и что можно найти в каталоге.
                    </p>
                </div>
            </div>

            <div class="panel about-panel">
                <div class="about-text">
                    <p>
                        Zhurtanov Tech — информационный справочник по смартфонам: без интернет-магазина,
                        корзины и оформления заказа. Здесь можно сравнить модели, посмотреть характеристики,
                        цены на разные версии памяти и понять, чем одна модель отличается от другой.
                    </p>
                    <p>
                        Для каждой модели доступны фотография, характеристики, сильные стороны
                        и подробное описание. Оценки выставляются по пяти категориям, а победитель
                        номинации — это модель с самым высоким баллом в своей категории.
                    </p>
                    <p>
                        Сайт написан на PHP с использованием SQLite, HTML, CSS и небольшого количества
                        JavaScript. Есть регистрация и вход для пользователей, а администратор может
                        добавлять новые смартфоны и заполнять информацию о них через админ-панель.
                    </p>
                </div>

                <ul class="about-list">
                    <li>Каталог смартфонов с поиском и фильтрами</li>
                    <li>Цены для каждого варианта встроенной памяти</li>
                    <li>Пять категорий оценок и рейтинги победителей</li>
                    <li>Подбор «для меня» по вашим приоритетам</li>
                    <li>Подробные описания и таблицы характеристик</li>
                    <li>Регистрация пользователей и админ-панель</li>
                </ul>

                <div class="about-actions">
                    <a class="btn btn-primary" href="catalog.php">Смотреть каталог</a>
                    <a class="btn btn-ghost" href="picker.php">Подбор для меня</a>
                    <a class="btn btn-ghost" href="rankings.php">Рейтинги</a>
                    <?php if ($aboutUser && (string)$aboutUser['role'] === 'admin'): ?>
                        <a class="btn btn-ghost" href="admin.php">Админ-панель</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include 'block/footer.php'; ?>
