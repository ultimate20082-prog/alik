<?php
require_once 'db.php';

$next = sg_safe_next(request_param('next', 'index.php'));
$currentUser = sg_current_user($conn);

if ($currentUser) {
    sg_redirect($next);
}

$errors = [];
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = post_param('name');
    $email = post_param('email');
    $password = (string)($_POST['password'] ?? '');
    $password2 = (string)($_POST['password2'] ?? '');
    $next = sg_safe_next(post_param('next', $next));

    if (!$conn) {
        $errors[] = 'База данных недоступна, регистрация временно невозможна.';
    } elseif (!sg_verify_csrf()) {
        $errors[] = 'Сессия устарела. Обновите страницу и попробуйте снова.';
    } elseif ($password !== $password2) {
        $errors[] = 'Пароли не совпадают.';
    } else {
        $result = sg_register($conn, $name, $email, $password);
        if ($result['ok']) {
            sg_flash('success', 'Аккаунт создан. Добро пожаловать, ' . $result['user']['name'] . '!');
            sg_redirect($next);
        }
        $errors[] = $result['error'];
    }
}

$pageTitle = 'Регистрация — Zhurtanov Tech';
$pageDescription = 'Создайте аккаунт Zhurtanov Tech: каталог смартфонов, рейтинги по категориям и победители в номинациях.';

include 'block/head.php';
include 'block/header.php';
?>
<div class="layout layout--auth">
    <main class="main" id="main">
        <div class="content_main">
            <div class="auth-wrap">
                <div class="auth-card">
                    <span class="section-kicker">Аккаунт</span>
                    <h1 class="auth-title">Создать аккаунт</h1>
                    <p class="auth-sub">Регистрация занимает полминуты. Никаких подтверждений по SMS и платных подписок.</p>

                    <?php if ($errors): ?>
                        <div class="alert alert--error" role="alert">
                            <?php foreach ($errors as $error): ?>
                                <p><?= e($error) ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form class="auth-form" method="post" action="register.php" novalidate>
                        <?= sg_csrf_field() ?>
                        <input type="hidden" name="next" value="<?= e($next) ?>">

                        <label class="field">
                            <span>Имя</span>
                            <input type="text" name="name" value="<?= e($name) ?>" placeholder="Как к вам обращаться" autocomplete="name" required>
                        </label>

                        <label class="field">
                            <span>E-mail</span>
                            <input type="email" name="email" value="<?= e($email) ?>" placeholder="name@example.com" autocomplete="email" required>
                        </label>

                        <label class="field">
                            <span>Пароль</span>
                            <input type="password" name="password" placeholder="Минимум 6 символов" autocomplete="new-password" required>
                        </label>

                        <label class="field">
                            <span>Повторите пароль</span>
                            <input type="password" name="password2" placeholder="Ещё раз" autocomplete="new-password" required>
                        </label>

                        <button class="btn btn-primary btn-block" type="submit">Зарегистрироваться</button>
                    </form>

                    <p class="auth-alt">Уже есть аккаунт? <a href="login.php">Войти</a></p>
                </div>

                <aside class="auth-aside">
                    <h2>Зачем регистрироваться</h2>
                    <ul>
                        <li>Имя в шапке и понятный статус входа.</li>
                        <li>Быстрый доступ к разделам без повторных переходов.</li>
                        <li>Возможность стать редактором каталога — напишите администратору.</li>
                    </ul>
                    <div class="auth-aside-note">
                        <strong>Без спама.</strong>
                        Мы не рассылаем рекламу и не передаём e-mail третьим лицам.
                    </div>
                </aside>
            </div>
        </div>
    </main>
</div>

<?php include 'block/footer.php'; ?>
