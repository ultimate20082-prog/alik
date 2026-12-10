<?php
require_once 'db.php';

$admin = sg_current_user($conn);

if (!$admin) {
    sg_flash('error', 'Для доступа к админ-панели войдите под аккаунтом администратора.');
    sg_redirect('login.php?next=' . urlencode('admin.php'));
}

if ((string)$admin['role'] !== 'admin') {
    sg_flash('error', 'У вашего аккаунта нет прав администратора. Раздел доступен только редакции.');
    sg_redirect('index.php');
}

$categories = sg_categories();
$action = request_param('action', 'list');
$editId = (int)request_param('id', '0');
$errors = [];

/** Поля формы и правила их обработки. */
function admin_fields(): array
{
    return [
        'brand'           => 'text',
        'model'           => 'text',
        'year'            => 'int',
        'tier'            => 'text',
        'os'              => 'text',
        'screen'          => 'text',
        'chipset'         => 'text',
        'cpu'             => 'text',
        'ram'             => 'text',
        'storage_options' => 'text',
        'prices_json'     => 'prices',
        'camera_main'     => 'text',
        'camera_ultra'    => 'text',
        'camera_tele'     => 'text',
        'camera_front'    => 'text',
        'battery'         => 'text',
        'charging'        => 'text',
        'weight'          => 'text',
        'color'           => 'text',
        'protection'      => 'text',
        'connectivity'    => 'text',
        'image_url'       => 'text',
        'summary'         => 'text',
        'details'         => 'text',
        'highlights'      => 'lines',
    ];
}

/** Загружает картинку и возвращает относительный путь или null. */
function admin_upload_image(array &$errors): ?string
{
    if (empty($_FILES['image_file']) || !is_array($_FILES['image_file'])) {
        return null;
    }

    $file = $_FILES['image_file'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        $errors[] = 'Не удалось загрузить изображение. Код ошибки: ' . (int)$file['error'];
        return null;
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        $errors[] = 'Изображение больше 5 МБ. Загрузите файл поменьше.';
        return null;
    }

    $info = @getimagesize((string)$file['tmp_name']);
    if (!$info) {
        $errors[] = 'Файл не похож на изображение. Подойдут JPG, PNG или WebP.';
        return null;
    }

    $extensions = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
        IMAGETYPE_GIF  => 'gif',
    ];
    $ext = $extensions[$info[2] ?? 0] ?? '';
    if ($ext === '') {
        $errors[] = 'Поддерживаются только JPG, PNG, WebP и GIF.';
        return null;
    }

    $dir = __DIR__ . '/img/catalog/uploads';
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        $errors[] = 'Не удалось создать папку для загрузок.';
        return null;
    }

    $base = sg_slug((string)($_POST['brand'] ?? '') . '-' . (string)($_POST['model'] ?? ''));
    if ($base === '') {
        $base = 'phone';
    }
    $name = $base . '-' . substr(bin2hex(random_bytes(4)), 0, 8) . '.' . $ext;

    if (!move_uploaded_file((string)$file['tmp_name'], $dir . '/' . $name)) {
        $errors[] = 'Не удалось сохранить изображение на сервере.';
        return null;
    }

    return 'img/catalog/uploads/' . $name;
}

/* ---------------- Обработка действий ---------------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!sg_verify_csrf()) {
        $errors[] = 'Сессия устарела. Обновите страницу и повторите действие.';
    } else {
        $do = post_param('do');

        if ($do === 'delete') {
            $deleteId = (int)post_param('id', '0');
            if ($deleteId > 0 && $conn instanceof PDO) {
                $stmt = $conn->prepare('DELETE FROM phones WHERE id = :id');
                $stmt->execute([':id' => $deleteId]);
                sg_flash('success', 'Смартфон удалён из каталога.');
            }
            sg_redirect('admin.php');
        }

        if ($do === 'save') {
            $id = (int)post_param('id', '0');
            $existing = $id > 0 && $conn instanceof PDO ? fetch_phone($conn, $id) : null;

            $fields = admin_fields();
            $data = [];

            foreach ($fields as $field => $type) {
                if ($type === 'int') {
                    $data[$field] = max(0, (int)post_param($field, '0'));
                } elseif ($type === 'prices') {
                    $allowedStorages = array_map('intval', array_keys(storage_items(['storage_options' => (string)($data['storage_options'] ?? '')])));
                    $prices = [];
                    $priceInput = isset($_POST['prices']) && is_array($_POST['prices']) ? $_POST['prices'] : [];
                    foreach ($priceInput as $storage => $value) {
                        $storage = (int)$storage;
                        $price = is_scalar($value) ? (int)preg_replace('/\D+/', '', (string)$value) : 0;
                        if ($price > 0 && in_array($storage, $allowedStorages, true)) {
                            $prices[$storage] = $price;
                        }
                    }
                    ksort($prices, SORT_NUMERIC);
                    $data[$field] = $prices
                        ? json_encode($prices, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                        : '';
                } elseif ($type === 'lines') {
                    $raw = (string)($_POST[$field] ?? '');
                    $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw) ?: []), static fn($v) => $v !== ''));
                    $data[$field] = json_encode($lines, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                } else {
                    $data[$field] = post_param($field);
                }
            }

            if ($data['brand'] === '' || $data['model'] === '') {
                $errors[] = 'Заполните бренд и название модели.';
            }

            if ($existing && $data['image_url'] === '') {
                $data['image_url'] = (string)($existing['image_url'] ?? '');
            }

            $uploaded = admin_upload_image($errors);
            if ($uploaded !== null) {
                $data['image_url'] = $uploaded;
            }

            foreach (array_keys($categories) as $key) {
                $data['score_' . $key] = max(0, min(100, (int)post_param('score_' . $key, '0')));
            }

            if (!$errors && $conn instanceof PDO) {
                $data['updated_at'] = date('c');

                if ($id > 0 && $existing) {
                    $sets = [];
                    foreach (array_keys($data) as $field) {
                        $sets[] = '"' . $field . '" = :' . $field;
                    }
                    $stmt = $conn->prepare('UPDATE phones SET ' . implode(', ', $sets) . ' WHERE id = :id');
                    foreach ($data as $field => $value) {
                        $stmt->bindValue(':' . $field, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
                    }
                    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
                    $stmt->execute();
                    sg_flash('success', 'Изменения сохранены.');
                    sg_redirect('admin.php?action=edit&id=' . $id);
                }

                $data['created_at'] = date('c');
                $columns = array_keys($data);
                $stmt = $conn->prepare(
                    'INSERT INTO phones ("' . implode('", "', $columns) . '")
                     VALUES (:' . implode(', :', $columns) . ')'
                );
                foreach ($data as $field => $value) {
                    $stmt->bindValue(':' . $field, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
                }
                $stmt->execute();
                $newId = (int)$conn->lastInsertId();
                sg_flash('success', 'Смартфон добавлен в каталог.');
                sg_redirect('admin.php?action=edit&id=' . $newId);
            }

            $action = $id > 0 ? 'edit' : 'new';
            $editId = $id;
        }
    }
}

/* ---------------- Данные для страницы ---------------- */

$totalPhones = 0;
$totalUsers = 0;
$adminCount = 0;
$users = [];

if ($conn instanceof PDO) {
    $totalPhones = (int)$conn->query('SELECT COUNT(*) FROM phones')->fetchColumn();
    $totalUsers = (int)$conn->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $adminCount = (int)$conn->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    $users = $conn->query('SELECT id, name, email, role, created_at FROM users ORDER BY id DESC LIMIT 8')->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

$editPhone = null;
if ($action === 'edit' && $editId > 0) {
    $editPhone = fetch_phone($conn, $editId);
    if (!$editPhone) {
        sg_flash('error', 'Смартфон не найден — возможно, он уже удалён.');
        sg_redirect('admin.php');
    }
}

$search = request_param('q');
$listPhones = fetch_phones($conn, ['q' => $search, 'sort' => 'score']);

$pageTitle = 'Админ-панель — Zhurtanov Tech';
$pageDescription = 'Управление каталогом смартфонов Zhurtanov Tech.';
$bodyClass = 'admin-page';

include 'block/head.php';
include 'block/header.php';

$formValue = static function (string $field, string $default = '') use ($editPhone): string {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST[$field]) && is_scalar($_POST[$field])) {
        return (string)$_POST[$field];
    }
    if ($editPhone !== null) {
        if ($field === 'highlights') {
            return implode("\n", phone_highlights($editPhone));
        }
        return (string)($editPhone[$field] ?? '');
    }
    return $default;
};

$scoreValue = static function (string $key) use ($editPhone): int {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['score_' . $key])) {
        return max(0, min(100, (int)$_POST['score_' . $key]));
    }
    if ($editPhone !== null) {
        return sg_score($editPhone, $key);
    }
    return 75;
};

$formStorages = storage_items(['storage_options' => $formValue('storage_options')]);
$priceValues = [];
if ($editPhone !== null) {
    foreach (phone_prices($editPhone) as $variant) {
        $priceValues[(int)$variant['value']] = (int)$variant['price'];
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['prices']) && is_array($_POST['prices'])) {
    foreach ($_POST['prices'] as $storage => $value) {
        if (is_scalar($value)) {
            $priceValues[(int)$storage] = (int)preg_replace('/\D+/', '', (string)$value);
        }
    }
}
?>
<div class="layout">
    <aside class="sidebar" id="sidebar" aria-label="Меню каталога">
        <?php include 'block/menu.php'; ?>
    </aside>

    <main class="main" id="main">
        <div class="content_main content_main--wide">
            <?php if ($errors): ?>
                <div class="alert alert--error" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <p><?= e($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <nav class="breadcrumbs" aria-label="Хлебные крошки">
                <a href="index.php">Главная</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Админ-панель</span>
            </nav>

            <div class="page-head">
                <div>
                    <span class="section-kicker">Управление</span>
                    <h1 class="page-title">Админ-панель</h1>
                    <p class="page-sub">
                        Вы вошли как <strong><?= e($admin['name']) ?></strong> (<?= e($admin['email']) ?>).
                        Здесь можно добавлять смартфоны, заполнять характеристики, писать подробные описания и выставлять оценки.
                    </p>
                </div>
                <a class="btn btn-primary" href="admin.php?action=new">+ Добавить смартфон</a>
            </div>

            <div class="admin-stats">
                <div class="stat-card">
                    <span>Моделей в каталоге</span>
                    <strong><?= $totalPhones ?></strong>
                </div>
                <div class="stat-card">
                    <span>Зарегистрировано</span>
                    <strong><?= $totalUsers ?></strong>
                </div>
                <div class="stat-card">
                    <span>Администраторов</span>
                    <strong><?= $adminCount ?></strong>
                </div>
                <div class="stat-card">
                    <span>Номинаций</span>
                    <strong><?= count($categories) ?></strong>
                </div>
            </div>

            <?php if ($action === 'new' || ($action === 'edit' && $editPhone)): ?>
                <section class="panel admin-form-panel" aria-labelledby="formTitle">
                    <div class="panel-head">
                        <h2 id="formTitle"><?= $action === 'edit' ? 'Редактирование модели' : 'Новый смартфон' ?></h2>
                        <a class="section-link" href="admin.php">← К списку</a>
                    </div>

                    <form class="admin-form" method="post" action="admin.php" enctype="multipart/form-data">
                        <?= sg_csrf_field() ?>
                        <input type="hidden" name="do" value="save">
                        <input type="hidden" name="id" value="<?= (int)($editPhone['id'] ?? 0) ?>">

                        <fieldset class="form-section">
                            <legend>Основное</legend>
                            <div class="form-grid form-grid--2">
                                <label class="field">
                                    <span>Бренд *</span>
                                    <input type="text" name="brand" value="<?= e($formValue('brand')) ?>" placeholder="Apple" required>
                                </label>
                                <label class="field">
                                    <span>Модель *</span>
                                    <input type="text" name="model" value="<?= e($formValue('model')) ?>" placeholder="iPhone 17 Pro" required>
                                </label>
                                <label class="field">
                                    <span>Год выпуска</span>
                                    <input type="number" name="year" min="2000" max="2100" value="<?= e($formValue('year', (string)date('Y'))) ?>">
                                </label>
                                <label class="field">
                                    <span>Класс</span>
                                    <input type="text" name="tier" value="<?= e($formValue('tier', 'Флагман')) ?>" placeholder="Флагман / Средний класс / Бюджетный / Игровой" list="tierList">
                                    <datalist id="tierList">
                                        <option value="Флагман"></option>
                                        <option value="Средний класс"></option>
                                        <option value="Бюджетный"></option>
                                        <option value="Игровой"></option>
                                    </datalist>
                                </label>
                                <label class="field field--full">
                                    <span>Операционная система</span>
                                    <input type="text" name="os" value="<?= e($formValue('os')) ?>" placeholder="iOS 19 / Android 16">
                                </label>
                            </div>
                        </fieldset>

                        <fieldset class="form-section">
                            <legend>Экран и железо</legend>
                            <div class="form-grid form-grid--2">
                                <label class="field">
                                    <span>Экран</span>
                                    <input type="text" name="screen" value="<?= e($formValue('screen')) ?>" placeholder='6.7" OLED, 120 Гц'>
                                </label>
                                <label class="field">
                                    <span>Чипсет</span>
                                    <input type="text" name="chipset" value="<?= e($formValue('chipset')) ?>" placeholder="Apple A19 Pro">
                                </label>
                                <label class="field">
                                    <span>Процессор</span>
                                    <input type="text" name="cpu" value="<?= e($formValue('cpu')) ?>" placeholder="6 ядер">
                                </label>
                                <label class="field">
                                    <span>Оперативная память</span>
                                    <input type="text" name="ram" value="<?= e($formValue('ram')) ?>" placeholder="12 ГБ">
                                </label>
                                <label class="field field--full">
                                    <span>Варианты накопителя</span>
                                    <input type="text" name="storage_options" value="<?= e($formValue('storage_options')) ?>" placeholder="256GB, 512GB, 1TB">
                                </label>
                                <div class="field field--full">
                                    <span>Цены по вариантам памяти (₽)</span>
                                    <?php if ($formStorages): ?>
                                        <div class="price-editor">
                                            <?php foreach ($formStorages as $storageValue => $storageName): ?>
                                                <label class="price-editor-row">
                                                    <span><?= e(storage_label($storageName)) ?></span>
                                                    <input type="number" name="prices[<?= (int)$storageValue ?>]" min="0" step="10"
                                                           value="<?= e((string)($priceValues[(int)$storageValue] ?? '')) ?>"
                                                           placeholder="54990" inputmode="numeric">
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                        <small class="form-hint">Ориентир — DNS. Если поле пустое, цена будет рассчитана автоматически по объёму памяти.</small>
                                    <?php else: ?>
                                        <small class="form-hint">Сначала укажите варианты накопителя, сохраните модель — и здесь появятся поля для цен.</small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </fieldset>

                        <fieldset class="form-section">
                            <legend>Камеры</legend>
                            <div class="form-grid form-grid--2">
                                <label class="field">
                                    <span>Основная</span>
                                    <input type="text" name="camera_main" value="<?= e($formValue('camera_main')) ?>" placeholder="48 МП, OIS">
                                </label>
                                <label class="field">
                                    <span>Ультраширокоугольная</span>
                                    <input type="text" name="camera_ultra" value="<?= e($formValue('camera_ultra')) ?>" placeholder="48 МП">
                                </label>
                                <label class="field">
                                    <span>Телеобъектив</span>
                                    <input type="text" name="camera_tele" value="<?= e($formValue('camera_tele')) ?>" placeholder="12 МП, 5× зум">
                                </label>
                                <label class="field">
                                    <span>Фронтальная</span>
                                    <input type="text" name="camera_front" value="<?= e($formValue('camera_front')) ?>" placeholder="24 МП">
                                </label>
                            </div>
                        </fieldset>

                        <fieldset class="form-section">
                            <legend>Батарея и корпус</legend>
                            <div class="form-grid form-grid--2">
                                <label class="field">
                                    <span>Аккумулятор</span>
                                    <input type="text" name="battery" value="<?= e($formValue('battery')) ?>" placeholder="5000 мА·ч">
                                </label>
                                <label class="field">
                                    <span>Зарядка</span>
                                    <input type="text" name="charging" value="<?= e($formValue('charging')) ?>" placeholder="65 Вт">
                                </label>
                                <label class="field">
                                    <span>Вес</span>
                                    <input type="text" name="weight" value="<?= e($formValue('weight')) ?>" placeholder="210 г">
                                </label>
                                <label class="field">
                                    <span>Цвет</span>
                                    <input type="text" name="color" value="<?= e($formValue('color')) ?>" placeholder="Чёрный титан">
                                </label>
                                <label class="field">
                                    <span>Защита</span>
                                    <input type="text" name="protection" value="<?= e($formValue('protection')) ?>" placeholder="IP68">
                                </label>
                                <label class="field">
                                    <span>Связь</span>
                                    <input type="text" name="connectivity" value="<?= e($formValue('connectivity')) ?>" placeholder="5G, Wi-Fi 7, eSIM">
                                </label>
                            </div>
                        </fieldset>

                        <fieldset class="form-section">
                            <legend>Описание</legend>
                            <div class="form-grid form-grid--2">
                                <label class="field">
                                    <span>Ссылка на изображение</span>
                                    <input type="text" name="image_url" value="<?= e($formValue('image_url')) ?>" placeholder="img/catalog/apple-iphone-17-pro.jpg">
                                </label>
                                <label class="field">
                                    <span>Загрузить изображение (JPG, PNG, WebP до 5 МБ)</span>
                                    <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp,image/gif">
                                </label>
                                <label class="field field--full">
                                    <span>Краткое описание</span>
                                    <textarea name="summary" rows="3" placeholder="Чем эта модель выделяется и для кого она."><?= e($formValue('summary')) ?></textarea>
                                </label>
                                <label class="field field--full">
                                    <span>Подробное описание (один абзац — одна строка)</span>
                                    <textarea name="details" rows="7" placeholder="Здесь можно рассказать об истории модели, особенностях экрана, камеры и корпуса. Если оставить поле пустым, описание соберётся автоматически из характеристик."><?= e($formValue('details')) ?></textarea>
                                </label>
                                <label class="field field--full">
                                    <span>Сильные стороны (по одной на строку)</span>
                                    <textarea name="highlights" rows="4" placeholder="Лучший экран&#10;Долгая автономность&#10;Камера без сюрпризов"><?= e($formValue('highlights')) ?></textarea>
                                </label>
                            </div>
                        </fieldset>

                        <fieldset class="form-section">
                            <legend>Оценки по категориям</legend>
                            <p class="form-hint">От 0 до 100. Именно эти баллы определяют победителей рейтингов.</p>
                            <div class="score-editor">
                                <?php foreach ($categories as $key => $category): ?>
                                    <?php $value = $scoreValue($key); ?>
                                    <div class="score-editor-row" data-score-row>
                                        <label for="score-<?= e($key) ?>">
                                            <span aria-hidden="true"><?= $category['icon'] ?></span> <?= e($category['title']) ?>
                                        </label>
                                        <input id="score-<?= e($key) ?>" type="range" name="score_<?= e($key) ?>" min="0" max="100" value="<?= $value ?>" data-score-range>
                                        <output class="score-editor-value" data-score-output><?= $value ?></output>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </fieldset>

                        <div class="form-actions">
                            <button class="btn btn-primary" type="submit"><?= $action === 'edit' ? 'Сохранить изменения' : 'Добавить смартфон' ?></button>
                            <a class="btn btn-ghost" href="admin.php">Отмена</a>
                        </div>
                    </form>
                </section>
            <?php endif; ?>

            <section class="panel admin-list-panel" aria-labelledby="phonesTitle">
                <div class="panel-head">
                    <h2 id="phonesTitle">Смартфоны в каталоге</h2>
                    <form class="admin-search" method="get" action="admin.php" role="search">
                        <label class="sr-only" for="adminSearch">Поиск по каталогу</label>
                        <input id="adminSearch" type="search" name="q" value="<?= e($search) ?>" placeholder="Найти модель…">
                        <button class="btn btn-ghost" type="submit">Найти</button>
                    </form>
                </div>

                <?php if ($listPhones): ?>
                    <div class="table-scroll">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th scope="col">Модель</th>
                                    <th scope="col">Класс</th>
                                    <th scope="col">Год</th>
                                    <th scope="col">Цена от</th>
                                    <th scope="col">Балл</th>
                                    <th scope="col">Действия</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($listPhones as $row): ?>
                                    <tr>
                                        <td>
                                            <div class="admin-model">
                                                <img src="<?= e($row['_image']) ?>" alt="" width="40" height="40" loading="lazy"
                                                     onerror="this.onerror=null;this.src='img/no-image.svg';">
                                                <span>
                                                    <b><?= e($row['model']) ?></b>
                                                    <small><?= e($row['brand']) ?></small>
                                                </span>
                                            </div>
                                        </td>
                                        <td><span class="badge <?= e(sg_tier_class((string)$row['tier'])) ?>"><?= e($row['tier']) ?></span></td>
                                        <td><?= (int)$row['year'] ?: '—' ?></td>
                                        <td><?= e(phone_price_label($row) ?: '—') ?></td>
                                        <td><b class="score-num"><?= sg_average_score($row) ?></b></td>
                                        <td>
                                            <div class="admin-actions">
                                                <a class="btn-mini" href="phone.php?id=<?= (int)$row['id'] ?>" target="_blank" rel="noopener">Открыть</a>
                                                <a class="btn-mini btn-mini--accent" href="admin.php?action=edit&amp;id=<?= (int)$row['id'] ?>">Изменить</a>
                                                <form method="post" action="admin.php" onsubmit="return confirm('Удалить «<?= e($row['brand'] . ' ' . $row['model']) ?>» из каталога?');">
                                                    <?= sg_csrf_field() ?>
                                                    <input type="hidden" name="do" value="delete">
                                                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                                    <button class="btn-mini btn-mini--danger" type="submit">Удалить</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <span class="empty-icon" aria-hidden="true">🗂️</span>
                        <h3>Ничего не найдено</h3>
                        <p><?= $search !== '' ? 'По запросу «' . e($search) . '» моделей нет.' : 'В каталоге пока нет смартфонов.' ?></p>
                        <a class="btn btn-primary" href="admin.php?action=new">Добавить первый смартфон</a>
                    </div>
                <?php endif; ?>
            </section>

            <section class="panel" aria-labelledby="usersTitle">
                <div class="panel-head">
                    <h2 id="usersTitle">Последние пользователи</h2>
                    <span class="panel-note">всего <?= $totalUsers ?></span>
                </div>

                <?php if ($users): ?>
                    <div class="table-scroll">
                        <table class="admin-table admin-table--compact">
                            <thead>
                                <tr>
                                    <th scope="col">Имя</th>
                                    <th scope="col">E-mail</th>
                                    <th scope="col">Роль</th>
                                    <th scope="col">Регистрация</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?= e($user['name']) ?></td>
                                        <td><?= e($user['email']) ?></td>
                                        <td>
                                            <span class="badge <?= $user['role'] === 'admin' ? 'tier--flagship' : '' ?>">
                                                <?= $user['role'] === 'admin' ? 'Администратор' : 'Пользователь' ?>
                                            </span>
                                        </td>
                                        <td><?= e(sg_format_date((string)$user['created_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="panel-footnote">Пользователей пока нет.</p>
                <?php endif; ?>
            </section>
        </div>
    </main>
</div>

<?php include 'block/footer.php'; ?>
