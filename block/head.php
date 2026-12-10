<?php
$pageTitle = $pageTitle ?? 'Zhurtanov Tech — энциклопедия смартфонов';
$pageDescription = $pageDescription ?? 'Информационный каталог смартфонов: характеристики, подробные описания и рейтинги по категориям. Zhurtanov Tech.';
$bodyClass = $bodyClass ?? '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="theme-color" content="#070b12" id="themeColorMeta">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDescription) ?>">
    <link rel="icon" href="img/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="style/style.css?v=20261209-anim">
    <script>
        (function () {
            try {
                var stored = localStorage.getItem('sg-theme');
                var theme = stored === 'light' || stored === 'dark'
                    ? stored
                    : (window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark');
                document.documentElement.setAttribute('data-theme', theme);
                var meta = document.getElementById('themeColorMeta');
                if (meta) meta.content = theme === 'light' ? '#f4f7fc' : '#070b12';
            } catch (e) {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        })();
    </script>
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#main">Перейти к содержанию</a>
