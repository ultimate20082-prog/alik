<?php
require_once 'db.php';

$next = sg_safe_next(request_param('next', 'index.php'));
$currentUser = sg_current_user($conn);

if ($currentUser) {
    sg_redirect($next);
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = post_param('email');
    $password = (string)($_POST['password'] ?? '');
    $next = sg_safe_next(post_param('next', $next));

    if (!$conn) {
        $errors[] = 'База данных недоступна, вход временно невозможен.';
    } elseif (!sg_verify_csrf()) {
        $errors[] = 'Сессия устарела. Обновите страницу и попробуйте снова.';
    } else {
        $result = sg_login($conn, $email, $password);
        if ($result['ok']) {
            sg_flash('success', 'С возвращением, ' . $result['user']['name'] . '!');
            sg_redirect($next);
        }
        $errors[] = $result['error'];
    }
}

$pageTitle = 'Вход в аккаунт — Zhurtanov Tech';
$pageDescription = 'Войдите в аккаунт Zhurtanov Tech, чтобы сохранять интересные модели и управлять каталогом (для администратора).';

include 'block/head.php';
include 'block/header.php';
?>
<div class="layout layout--auth">
    <main class="main" id="main">
        <div class="content_main">
            <div class="auth-wrap">
                <div class="auth-card">
                    <span class="section-kicker">Аккаунт</span>
                    <h1 class="auth-title">Вход в Zhurtanov Tech</h1>
                    <p class="auth-sub">Введите e-mail и пароль. Администратор после входа получит доступ к управлению каталогом.</p>

                    <?php if ($errors): ?>
                        <div class="alert alert--error" role="alert">
                            <?php foreach ($errors as $error): ?>
                                <p><?= e($error) ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form class="auth-form" method="post" action="login.php" novalidate>
                        <?= sg_csrf_field() ?>
                        <input type="hidden" name="next" value="<?= e($next) ?>">

                        <label class="field">
                            <span>E-mail</span>
                            <input type="email" name="email" value="<?= e($email) ?>" placeholder="name@example.com" autocomplete="email" required>
                        </label>

                        <label class="field">
                            <span>Пароль</span>
                            <input type="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
                        </label>

                        <button class="btn btn-primary btn-block" type="submit">Войти</button>
                    </form>

                    <p class="auth-alt">Нет аккаунта? <a href="register.php">Зарегистрироваться</a></p>
                </div>

                <aside class="auth-aside">
                    <h2>Что даёт аккаунт</h2>
                    <ul>
                        <li>Личное имя в шапке сайта вместо формы входа.</li>
                        <li>Быстрый доступ к каталогу и рейтингам.</li>
                        <li>Администратору — панель управления смартфонами.</li>
                    </ul>
                    <div class="auth-aside-note">
                        <strong>Сайт не магазин.</strong>
                        Мы не собираем данные карт и не оформляем заказы. Цены на версии памяти
                        указаны только для сравнения.
                    </div>
                </aside>
            </div>
        </div>
    </main>
</div>

<?php include 'block/footer.php'; ?>
