<?php
/**
 * Общие помощники сайта Zhurtanov Tech.
 * Каталог теперь информационный: характеристики, оценки по категориям
 * и автоматические номинации «лучший в своём деле».
 */

/** Безопасный вывод текста в HTML. */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Строковый GET-параметр без массивов и лишних пробелов. */
function request_param(string $key, string $default = ''): string
{
    if (!isset($_GET[$key]) || !is_scalar($_GET[$key])) {
        return $default;
    }
    return trim((string)$_GET[$key]);
}

/** Строковый POST-параметр. */
function post_param(string $key, string $default = ''): string
{
    if (!isset($_POST[$key]) || !is_scalar($_POST[$key])) {
        return $default;
    }
    return trim((string)$_POST[$key]);
}

/** Склонение русских слов: 1 модель, 2 модели, 5 моделей. */
function plural_ru(int $n, string $one, string $few, string $many): string
{
    $n = abs($n) % 100;
    $n1 = $n % 10;
    if ($n > 10 && $n < 20) {
        return $many;
    }
    if ($n1 > 1 && $n1 < 5) {
        return $few;
    }
    if ($n1 === 1) {
        return $one;
    }
    return $many;
}

/** Число гигабайт из подписи: "128GB" -> 128, "1TB" -> 1024. */
function storage_value(string $label): int
{
    $value = (int)filter_var($label, FILTER_SANITIZE_NUMBER_INT);
    if (preg_match('/TB|ТБ/iu', $label)) {
        $value *= 1024;
    }
    return $value;
}

/** Варианты памяти: ['128' => '128GB']. */
function storage_items(array $row): array
{
    $items = [];
    $raw = trim((string)($row['storage_options'] ?? ''));

    if ($raw !== '') {
        foreach (preg_split('/\s*,\s*/u', $raw) as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            $value = storage_value($part);
            if ($value > 0) {
                $items[(string)$value] = $part;
            }
        }
    }

    ksort($items, SORT_NUMERIC);
    return $items;
}

/** Подпись объёма памяти для интерфейса: "128GB" -> "128 ГБ", "1TB" -> "1 ТБ". */
function storage_label(string $label): string
{
    $value = storage_value($label);
    if ($value <= 0) {
        return trim($label);
    }
    if ($value >= 1024) {
        $tb = rtrim(rtrim(number_format($value / 1024, 1, '.', ''), '0'), '.');
        return $tb . ' ТБ';
    }
    return $value . ' ГБ';
}

/**
 * Базовые цены (в рублях) для ориентировочного заполнения каталога.
 * Значения приближены к розничным ценам магазина DNS на конец 2026 года.
 * Это только отправная точка: администратор может изменить цену каждой
 * версии памяти в админ-панели.
 */
function sg_price_base_map(): array
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }

    $map = [
        'honor-magic-6-lite'              => 24990,
        'realme-12-pro-plus'              => 34990,
        'xiaomi-redmi-note-13-pro'        => 21990,
        'samsung-galaxy-z-fold-6'         => 139990,
        'apple-iphone-duo'                => 189990,
        'samsung-galaxy-s24-ultra'        => 89990,
        'apple-iphone-18-pro-max'         => 159990,
        'google-pixel-9-pro'              => 79990,
        'nothing-phone-2a'                => 27990,
        'oneplus-12'                      => 59990,
        'tecno-camon-30-premier'          => 27990,
        'infinix-note-40-pro'             => 19990,
        'asus-rog-phone-8'                => 89990,
        'sony-xperia-1-vi'                => 99990,
        'oneplus-13r'                     => 49990,
        'honor-magic7-pro'                => 89990,
        'oppo-find-x8-pro'                => 99990,
        'vivo-x200-pro'                   => 109990,
        'vivo-x100-pro'                   => 79990,
        'oppo-find-x7-ultra'              => 74990,
        'huawei-pura-70-ultra'            => 119990,
        'nothing-cmf-phone-1'             => 17990,
        'nothing-phone-2a-plus'           => 31990,
        'nothing-phone-2'                 => 39990,
        'realme-c67'                      => 14990,
        'realme-12'                       => 19990,
        'realme-12-pro'                   => 27990,
        'realme-gt-7-pro'                 => 69990,
        'realme-gt-6'                     => 49990,
        'honor-90'                        => 27990,
        'honor-200-pro'                   => 49990,
        'honor-magic-v2'                  => 109990,
        'honor-magic6-pro'                => 79990,
        'oneplus-nord-ce4'                => 27990,
        'oneplus-nord-4'                  => 37990,
        'oneplus-12r'                     => 42990,
        'oneplus-13'                      => 74990,
        'google-pixel-7a'                 => 39990,
        'google-pixel-8-pro'              => 64990,
        'google-pixel-8a'                 => 42990,
        'google-pixel-9'                  => 64990,
        'google-pixel-9-pro-xl'           => 94990,
        'xiaomi-poco-f6'                  => 34990,
        'xiaomi-redmi-13c'                => 11990,
        'xiaomi-redmi-note-13'            => 16990,
        'xiaomi-redmi-note-14-pro-5g'     => 27990,
        'xiaomi-redmi-note-14-pro-plus-5g' => 34990,
        'xiaomi-13t-pro'                  => 49990,
        'xiaomi-14'                       => 59990,
        'xiaomi-14-ultra'                 => 89990,
        'samsung-galaxy-a15'              => 15990,
        'samsung-galaxy-a35'              => 24990,
        'samsung-galaxy-a55'              => 29990,
        'samsung-galaxy-z-flip-8'         => 109990,
        'samsung-galaxy-s24-plus'         => 69990,
        'samsung-galaxy-s25-ultra'        => 119990,
        'samsung-galaxy-s26-ultra'        => 139990,
        'apple-iphone-18-pro'             => 139990,
        'apple-iphone-17'                 => 89990,
        'apple-iphone-17-pro'             => 119990,
        'xiaomi-15-ultra'                 => 119990,
        'google-pixel-9a'                 => 44990,
        'samsung-galaxy-a56'              => 32990,
    ];

    return $map;
}

/** Насколько дороже следующий объём памяти (зависит от класса модели). */
function sg_price_step(int $from, string $tier): float
{
    if (str_contains($tier, 'Бюджет')) {
        $step = 1.08;
    } elseif (str_contains($tier, 'Флагман') || str_contains($tier, 'Игров')) {
        $step = 1.12;
    } else {
        $step = 1.10;
    }

    if ($from >= 1024) {
        $step += .06;
    } elseif ($from >= 512) {
        $step += .04;
    } elseif ($from >= 256) {
        $step += .02;
    }

    return $step;
}

/** Округляет цену до привычного вида: 54 990 ₽. */
function sg_price_round(float $value): int
{
    if ($value < 5000) {
        return max(990, ((int)round($value / 100) * 100) - 10);
    }
    return max(4990, ((int)round($value / 1000) * 1000) - 10);
}

/** Ориентировочные цены для всех вариантов памяти. */
function sg_estimate_prices(array $row): array
{
    $storages = storage_items($row);
    if (!$storages) {
        return [];
    }

    $slug = sg_slug(($row['brand'] ?? '') . ' ' . ($row['model'] ?? ''));
    $base = (int)(sg_price_base_map()[$slug] ?? 0);
    $tier = (string)($row['tier'] ?? '');

    if ($base <= 0) {
        if (str_contains($tier, 'Флагман')) {
            $base = 79990;
        } elseif (str_contains($tier, 'Игров')) {
            $base = 69990;
        } elseif (str_contains($tier, 'Бюджет')) {
            $base = 12990;
        } else {
            $base = 29990;
        }
    }

    $prices = [];
    $currentStorage = 0;
    $currentPrice = (float)$base;

    foreach (array_keys($storages) as $value) {
        $value = (int)$value;
        if ($currentStorage > 0) {
            $currentPrice *= sg_price_step($currentStorage, $tier);
        }
        $currentStorage = $value;
        $prices[(string)$value] = sg_price_round($currentPrice);
    }

    return $prices;
}

/** Варианты памяти с ценами: [['value'=>128,'label'=>'128 ГБ','price'=>54990], ...]. */
function phone_prices(array $row): array
{
    $storages = storage_items($row);
    if (!$storages) {
        return [];
    }

    $stored = [];
    $raw = trim((string)($row['prices_json'] ?? ''));
    if ($raw !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            foreach ($decoded as $key => $value) {
                $price = (int)$value;
                if ($price > 0) {
                    $stored[(string)(int)$key] = $price;
                }
            }
        }
    }

    if (!$stored) {
        $stored = sg_estimate_prices($row);
    } else {
        foreach (sg_estimate_prices($row) as $key => $price) {
            if (!isset($stored[$key])) {
                $stored[$key] = $price;
            }
        }
    }

    $result = [];
    foreach ($storages as $value => $label) {
        if (isset($stored[$value])) {
            $result[] = [
                'value' => (int)$value,
                'label' => storage_label($label),
                'price' => (int)$stored[$value],
            ];
        }
    }

    return $result;
}

/** Цена в рублях: 54 990 ₽. */
function price_format(int $price): string
{
    return number_format($price, 0, ',', ' ') . ' ₽';
}

/** Минимальная цена модели (0, если цен нет). */
function phone_price_min(array $row): int
{
    if (isset($row['_price_min'])) {
        return (int)$row['_price_min'];
    }
    $prices = phone_prices($row);
    return $prices ? min(array_column($prices, 'price')) : 0;
}

/** Максимальная цена модели. */
function phone_price_max(array $row): int
{
    if (isset($row['_price_max'])) {
        return (int)$row['_price_max'];
    }
    $prices = phone_prices($row);
    return $prices ? max(array_column($prices, 'price')) : 0;
}

/** Подпись цены для карточки: «от 54 990 ₽». */
function phone_price_label(array $row): string
{
    $min = phone_price_min($row);
    $max = phone_price_max($row);
    if ($min <= 0) {
        return '';
    }
    return $min === $max ? price_format($min) : 'от ' . price_format($min);
}

/**
 * Ищем картинку в img/. Если путь пустой или с опечаткой,
 * пробуем найти файл по бренду и модели (включая img/catalog/).
 */
function resolve_phone_image(array $row): string
{
    static $files = null;
    if ($files === null) {
        $found = array_merge(
            glob(__DIR__ . '/img/*.{jpg,jpeg,png,webp,avif,svg}', GLOB_BRACE) ?: [],
            glob(__DIR__ . '/img/catalog/*.{jpg,jpeg,png,webp,avif,svg}', GLOB_BRACE) ?: []
        );
        $files = $found;
    }

    $normalize = static function (string $value): string {
        $value = function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
        return preg_replace('/[^a-z0-9]+/u', '', $value) ?? '';
    };

    $raw = trim((string)($row['image_url'] ?? ''));
    if ($raw === '' && !empty($row['image'])) {
        $raw = trim((string)$row['image']);
    }

    if ($raw !== '') {
        $relative = str_replace('\\', '/', ltrim($raw, '/'));
        if (is_file(__DIR__ . '/' . $relative)) {
            return $relative;
        }

        $target = $normalize(basename($raw));
        if ($target !== '') {
            foreach ($files as $file) {
                if ($normalize(basename($file)) === $target) {
                    $dir = strpos(str_replace('\\', '/', $file), '/img/catalog/') !== false ? 'img/catalog/' : 'img/';
                    return $dir . basename($file);
                }
            }
        }
    }

    $key = $normalize((string)($row['brand'] ?? '') . (string)($row['model'] ?? ''));
    if ($key !== '') {
        foreach ($files as $file) {
            $base = $normalize(basename($file));
            if ($base !== '' && strpos($base, $key) !== false) {
                $dir = strpos(str_replace('\\', '/', $file), '/img/catalog/') !== false ? 'img/catalog/' : 'img/';
                return $dir . basename($file);
            }
        }
    }

    return 'img/no-image.svg';
}

/** Характеристики модели (только непустые поля). */
function phone_specs(array $row): array
{
    $specs = [];
    $map = [
        'year'            => 'Год выпуска',
        'tier'            => 'Класс',
        'os'              => 'Операционная система',
        'screen'          => 'Экран',
        'chipset'         => 'Чипсет',
        'cpu'             => 'Процессор',
        'ram'             => 'Оперативная память',
        'storage_options' => 'Накопитель',
        'camera_main'     => 'Основная камера',
        'camera_ultra'    => 'Ультраширокоугольная',
        'camera_tele'     => 'Телеобъектив',
        'camera_front'    => 'Фронтальная камера',
        'camera'          => 'Камера',
        'battery'         => 'Аккумулятор',
        'charging'        => 'Зарядка',
        'protection'      => 'Защита',
        'weight'          => 'Вес',
        'connectivity'    => 'Связь',
        'color'           => 'Цвет',
    ];

    foreach ($map as $field => $label) {
        if (!empty($row[$field])) {
            $value = (string)$row[$field];
            if ($field === 'storage_options') {
                $storages = storage_items($row);
                if ($storages) {
                    $value = implode(', ', array_map('storage_label', array_values($storages)));
                }
            }
            $specs[] = ['label' => $label, 'value' => $value];
        }
    }

    return $specs;
}

/** Декодирует сильные стороны в массив строк. */
function phone_highlights(array $row): array
{
    $raw = $row['highlights'] ?? [];
    if (is_array($raw)) {
        return array_values(array_filter(array_map('trim', $raw), static fn($v) => $v !== ''));
    }

    $raw = trim((string)$raw);
    if ($raw === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        return array_values(array_filter(array_map('trim', $decoded), static fn($v) => $v !== ''));
    }

    return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n|,/', $raw) ?: []), static fn($v) => $v !== ''));
}

/**
 * Подробный рассказ о модели. Если администратор заполнил поле details,
 * показываем его текст. Иначе собираем информационные абзацы из характеристик.
 */
function phone_details(array $row): array
{
    $custom = trim((string)($row['details'] ?? ''));
    if ($custom !== '') {
        $paragraphs = preg_split('/\r\n\r\n|\r\r|\n\n|\r\n|\r|\n/', $custom) ?: [];
        $paragraphs = array_values(array_filter(array_map('trim', $paragraphs), static fn($v) => $v !== ''));
        if ($paragraphs) {
            return $paragraphs;
        }
    }

    $brand = trim((string)($row['brand'] ?? ''));
    $model = trim((string)($row['model'] ?? ''));
    $title = trim($brand . ' ' . $model);
    $year = (int)($row['year'] ?? 0);
    $tier = trim((string)($row['tier'] ?? ''));
    $paragraphs = [];

    $intro = $title !== '' ? $title : 'Эта модель';
    if ($year > 0) {
        $intro .= ' — смартфон ' . $year . ' года';
    }
    if ($tier !== '') {
        $intro .= ' в классе «' . (function_exists('mb_strtolower') ? mb_strtolower($tier, 'UTF-8') : strtolower($tier)) . '»';
    }
    $intro .= '.';

    $system = trim((string)($row['os'] ?? ''));
    $screen = trim((string)($row['screen'] ?? ''));
    if ($system !== '' && $screen !== '') {
        $intro .= ' Работает на ' . $system . ', установлен экран ' . $screen . '.';
    } elseif ($system !== '') {
        $intro .= ' Работает на ' . $system . '.';
    } elseif ($screen !== '') {
        $intro .= ' Установлен экран ' . $screen . '.';
    }
    $paragraphs[] = $intro;

    $hardware = [];
    if (($chipset = trim((string)($row['chipset'] ?? ''))) !== '') {
        $hardware[] = 'чипсет ' . $chipset;
    }
    if (($cpu = trim((string)($row['cpu'] ?? ''))) !== '') {
        $hardware[] = 'процессор ' . $cpu;
    }
    if (($ram = trim((string)($row['ram'] ?? ''))) !== '') {
        $hardware[] = 'оперативная память ' . $ram;
    }
    if (($storage = trim((string)($row['storage_options'] ?? ''))) !== '') {
        $hardware[] = 'накопитель ' . $storage;
    }
    if ($hardware) {
        $paragraphs[] = 'Аппаратная основа: ' . implode(', ', $hardware) . '.';
    }

    $cameras = [];
    if (($cameraMain = trim((string)($row['camera_main'] ?? ''))) !== '') {
        $cameras[] = 'основная камера ' . $cameraMain;
    }
    if (($cameraUltra = trim((string)($row['camera_ultra'] ?? ''))) !== '') {
        $cameras[] = 'ультраширокоугольный модуль ' . $cameraUltra;
    }
    if (($cameraTele = trim((string)($row['camera_tele'] ?? ''))) !== '') {
        $cameras[] = 'телеобъектив ' . $cameraTele;
    }
    if (($cameraFront = trim((string)($row['camera_front'] ?? ''))) !== '') {
        $cameras[] = 'фронтальная камера ' . $cameraFront;
    }
    if ($cameras) {
        $paragraphs[] = 'Для съёмки предусмотрены: ' . implode(', ', $cameras) . '.';
    }

    $battery = trim((string)($row['battery'] ?? ''));
    $charging = trim((string)($row['charging'] ?? ''));
    if ($battery !== '' || $charging !== '') {
        $power = 'Питание: ';
        $power .= $battery !== '' ? 'аккумулятор ' . $battery : 'встроенная батарея';
        if ($charging !== '') {
            $power .= ', зарядка ' . $charging;
        }
        $paragraphs[] = $power . '.';
    }

    $body = [];
    if (($weight = trim((string)($row['weight'] ?? ''))) !== '') {
        $body[] = 'вес ' . $weight;
    }
    if (($protection = trim((string)($row['protection'] ?? ''))) !== '') {
        $body[] = 'защита ' . $protection;
    }
    if (($color = trim((string)($row['color'] ?? ''))) !== '') {
        $body[] = 'цвет ' . $color;
    }
    if (($connectivity = trim((string)($row['connectivity'] ?? ''))) !== '') {
        $body[] = 'связь ' . $connectivity;
    }
    if ($body) {
        $paragraphs[] = 'Корпус и коммуникации: ' . implode(', ', $body) . '.';
    }

    $average = sg_average_score($row);
    $bestKey = 'usability';
    $bestScore = -1;
    foreach (array_keys(sg_categories()) as $key) {
        $score = sg_score($row, $key);
        if ($score > $bestScore) {
            $bestScore = $score;
            $bestKey = $key;
        }
    }

    $bestCategory = sg_category($bestKey);
    $audience = [
        'usability'   => 'тем, кому важны понятный интерфейс и стабильная работа каждый день',
        'camera'      => 'тем, кто много снимает фото и видео',
        'performance' => 'тем, кому нужна высокая скорость в играх и тяжёлых приложениях',
        'battery'     => 'тем, кто не хочет заряжать телефон несколько раз в день',
        'display'     => 'тем, кто много читает, смотрит видео и работает с графикой',
    ];

    $verdict = 'По нашей шкале модель набирает ' . $average . ' ' . plural_ru($average, 'балл', 'балла', 'баллов') . ' из 100.';
    if ($bestScore >= 0) {
        $verdict .= ' Лучше всего она проявляет себя в категории «' . $bestCategory['title'] . '» (' . $bestScore . ' ' . plural_ru($bestScore, 'балл', 'балла', 'баллов') . ').';
    }
    if (isset($audience[$bestKey])) {
        $verdict .= ' Такой смартфон подойдёт ' . $audience[$bestKey] . '.';
    }
    $paragraphs[] = $verdict;

    return array_values(array_filter($paragraphs, static fn($v) => trim($v) !== ''));
}

/** Добавляет к строке вычисляемые поля. */
function normalize_phone_row(array $row): array
{
    $row['_storages'] = storage_items($row);
    $row['_prices'] = phone_prices($row);
    $row['_price_min'] = $row['_prices'] ? min(array_column($row['_prices'], 'price')) : 0;
    $row['_price_max'] = $row['_prices'] ? max(array_column($row['_prices'], 'price')) : 0;
    $row['_image'] = resolve_phone_image($row);
    $row['highlights'] = phone_highlights($row);
    $row['_avg'] = sg_average_score($row);
    $row['_scores'] = [];
    foreach (array_keys(sg_categories()) as $key) {
        $row['_scores'][$key] = sg_score($row, $key);
    }
    return $row;
}

/** Резервный каталог из data/phones.json. */
function fallback_phones(): array
{
    static $rows = null;
    if ($rows !== null) {
        return $rows;
    }

    $rows = [];
    $file = __DIR__ . '/data/phones.json';
    if (!is_file($file)) {
        return $rows;
    }

    $decoded = json_decode((string)file_get_contents($file), true);
    if (!is_array($decoded)) {
        return $rows;
    }

    foreach ($decoded as $item) {
        if (is_array($item)) {
            $rows[] = sg_enrich_seed_row($item);
        }
    }
    return $rows;
}

/* =========================================================
   Категории и оценки
   ========================================================= */

/** Все категории рейтинга. */
function sg_categories(): array
{
    return [
        'usability' => [
            'title'       => 'Удобство и функционал',
            'short'       => 'Удобство',
            'icon'        => '🧠',
            'description' => 'Понятность системы, качество софта и то, насколько приятно пользоваться телефоном каждый день.',
        ],
        'camera' => [
            'title'       => 'Камера',
            'short'       => 'Камера',
            'icon'        => '📷',
            'description' => 'Основной модуль, зум, портреты, ночная съёмка и стабильность видео.',
        ],
        'performance' => [
            'title'       => 'Производительность',
            'short'       => 'Производительность',
            'icon'        => '⚡',
            'description' => 'Чипсет, охлаждение и поведение под нагрузкой: игры, монтаж, тяжёлые приложения.',
        ],
        'battery' => [
            'title'       => 'Автономность',
            'short'       => 'Батарея',
            'icon'        => '🔋',
            'description' => 'Реальное время работы, энергоэффективность и скорость зарядки.',
        ],
        'display' => [
            'title'       => 'Экран',
            'short'       => 'Экран',
            'icon'        => '🖥️',
            'description' => 'Яркость, цветопередача, частота обновления и удобство на солнце.',
        ],
    ];
}

/** Одна категория по ключу. */
function sg_category(string $key): array
{
    $categories = sg_categories();
    return $categories[$key] ?? [
        'title'       => $key,
        'short'       => $key,
        'icon'        => '📱',
        'description' => '',
    ];
}

/** Оценка модели по категории. */
function sg_score(array $row, string $key): int
{
    $value = (int)($row['score_' . $key] ?? 0);
    return max(0, min(100, $value));
}

/** Средний балл модели (0–100). */
function sg_average_score(array $row): int
{
    $sum = 0;
    foreach (array_keys(sg_categories()) as $key) {
        $sum += sg_score($row, $key);
    }
    return (int)round($sum / max(1, count(sg_categories())));
}

/** Сортировка по среднему баллу. */
function sg_sorted_by_score(array $phones): array
{
    usort($phones, static function (array $a, array $b): int {
        $diff = sg_average_score($b) <=> sg_average_score($a);
        return $diff !== 0 ? $diff : strcasecmp((string)($a['model'] ?? ''), (string)($b['model'] ?? ''));
    });
    return $phones;
}

/** Лидер категории. */
function sg_leader_for(array $phones, string $key): ?array
{
    $leader = null;
    $best = -1;

    foreach ($phones as $phone) {
        $score = sg_score($phone, $key);
        if ($score > $best) {
            $best = $score;
            $leader = $phone;
        }
    }

    return $leader;
}

/** Лидеры по всем категориям: ['camera' => row, ...]. */
function sg_leaders(array $phones): array
{
    $leaders = [];
    foreach (array_keys(sg_categories()) as $key) {
        $leader = sg_leader_for($phones, $key);
        if ($leader !== null) {
            $leaders[$key] = $leader;
        }
    }
    return $leaders;
}

/** CSS-класс для класса устройства. */
function sg_tier_class(string $tier): string
{
    $tier = mb_strtolower($tier);
    if (str_contains($tier, 'флагман')) {
        return 'tier--flagship';
    }
    if (str_contains($tier, 'игров')) {
        return 'tier--gaming';
    }
    if (str_contains($tier, 'бюджет')) {
        return 'tier--budget';
    }
    return 'tier--middle';
}

/** Короткая дата для таблиц. */
function sg_format_date(?string $date): string
{
    if (!$date) {
        return '—';
    }
    $timestamp = strtotime($date);
    return $timestamp ? date('d.m.Y', $timestamp) : '—';
}

/* =========================================================
   Карточка смартфона
   ========================================================= */

/** Карточка смартфона в сетке каталога. */
function render_phone_card(array $row): void
{
    $brand = (string)($row['brand'] ?? '');
    $model = (string)($row['model'] ?? '');
    $image = $row['_image'] ?? resolve_phone_image($row);
    $average = sg_average_score($row);
    $tier = (string)($row['tier'] ?? '');
    $year = (int)($row['year'] ?? 0);
    $screen = (string)($row['screen'] ?? '');
    $battery = (string)($row['battery'] ?? '');
    $prices = $row['_prices'] ?? phone_prices($row);
    $priceMin = (int)($row['_price_min'] ?? ($prices ? min(array_column($prices, 'price')) : 0));
    $priceMax = (int)($row['_price_max'] ?? ($prices ? max(array_column($prices, 'price')) : 0));
    $cheapestLabel = $prices[0]['label'] ?? '';
    $url = 'phone.php?id=' . (int)($row['id'] ?? 0);
    ?>
    <a class="card" href="<?= e($url) ?>">
        <div class="card-media">
            <span class="card-brand"><?= e($brand) ?></span>
            <span class="card-score" title="Средний балл"><?= $average ?></span>
            <img class="card-image"
                 src="<?= e($image) ?>"
                 alt="<?= e($brand . ' ' . $model) ?>"
                 width="260" height="210" loading="lazy" decoding="async"
                 onerror="this.onerror=null;this.src='img/no-image.svg';">
        </div>

        <div class="card-body">
            <h3 class="card-model"><?= e($model) ?></h3>

            <?php if ($screen !== '' || $battery !== ''): ?>
                <p class="card-specs">
                    <?= e($screen ?: '') ?>
                    <?php if ($screen !== '' && $battery !== ''): ?><span aria-hidden="true">·</span><?php endif; ?>
                    <?= e($battery ?: '') ?>
                </p>
            <?php endif; ?>

            <div class="card-badges">
                <?php if ($tier !== ''): ?><span class="badge <?= e(sg_tier_class($tier)) ?>"><?= e($tier) ?></span><?php endif; ?>
                <?php if ($year > 0): ?><span class="badge"><?= $year ?></span><?php endif; ?>
            </div>

            <?php if ($priceMin > 0): ?>
                <div class="card-price">
                    <strong><?= $priceMin !== $priceMax ? 'от ' : '' ?><?= e(price_format($priceMin)) ?></strong>
                    <?php if ($cheapestLabel !== ''): ?><span>за <?= e($cheapestLabel) ?></span><?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="card-foot">
                <span class="card-more">Характеристики и цены →</span>
            </div>
        </div>
    </a>
    <?php
}

/* =========================================================
   Выборка из базы
   ========================================================= */

/** Выборка смартфонов с фильтрами. */
function fetch_phones($conn, array $filters = []): array
{
    $q = trim((string)($filters['q'] ?? ''));
    $brand = trim((string)($filters['brand'] ?? ''));
    $tier = trim((string)($filters['tier'] ?? ''));
    $sort = (string)($filters['sort'] ?? 'score');
    $limit = (int)($filters['limit'] ?? 0);
    $excludeHome = !empty($filters['exclude_home']);

    $rawRows = [];

    if ($conn instanceof PDO) {
        $where = [];
        $params = [];

        if ($q !== '') {
            $where[] = '(brand LIKE :q OR model LIKE :q OR os LIKE :q OR chipset LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }
        if ($brand !== '') {
            $where[] = 'brand = :brand';
            $params[':brand'] = $brand;
        }
        if ($tier !== '') {
            $where[] = 'tier = :tier';
            $params[':tier'] = $tier;
        }
        if ($excludeHome) {
            $where[] = 'COALESCE(hide_on_home, 0) = 0';
        }

        $sql = 'SELECT * FROM phones';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY id DESC';

        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->execute($params);
            $rawRows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    } else {
        foreach (fallback_phones() as $row) {
            if ($q !== '') {
                $haystack = ($row['brand'] ?? '') . ' ' . ($row['model'] ?? '') . ' ' . ($row['os'] ?? '') . ' ' . ($row['chipset'] ?? '');
                $found = function_exists('mb_stripos')
                    ? mb_stripos($haystack, $q, 0, 'UTF-8')
                    : stripos($haystack, $q);
                if ($found === false) {
                    continue;
                }
            }
            if ($brand !== '' && (string)($row['brand'] ?? '') !== $brand) {
                continue;
            }
            if ($tier !== '' && (string)($row['tier'] ?? '') !== $tier) {
                continue;
            }
            if ($excludeHome && !empty($row['hide_on_home'])) {
                continue;
            }
            $rawRows[] = $row;
        }
    }

    $rows = [];
    foreach ($rawRows as $row) {
        $rows[] = normalize_phone_row($row);
    }

    usort($rows, static function (array $a, array $b) use ($sort): int {
        switch ($sort) {
            case 'name':
                return strcasecmp(($a['brand'] ?? '') . ' ' . ($a['model'] ?? ''), ($b['brand'] ?? '') . ' ' . ($b['model'] ?? ''));
            case 'new':
                return (int)($b['id'] ?? 0) <=> (int)($a['id'] ?? 0);
            case 'price_asc':
            case 'price_desc':
                $priceA = (int)($a['_price_min'] ?? 0);
                $priceB = (int)($b['_price_min'] ?? 0);
                if ($priceA === 0 && $priceB === 0) {
                    return (int)($b['id'] ?? 0) <=> (int)($a['id'] ?? 0);
                }
                if ($priceA === 0) {
                    return 1;
                }
                if ($priceB === 0) {
                    return -1;
                }
                $diff = $priceA <=> $priceB;
                if ($sort === 'price_desc') {
                    $diff = -$diff;
                }
                return $diff !== 0 ? $diff : (int)($b['id'] ?? 0) <=> (int)($a['id'] ?? 0);
            case 'score':
            default:
                $diff = sg_average_score($b) <=> sg_average_score($a);
                return $diff !== 0 ? $diff : (int)($b['id'] ?? 0) <=> (int)($a['id'] ?? 0);
        }
    });

    if ($limit > 0) {
        $rows = array_slice($rows, 0, $limit);
    }

    return $rows;
}

/** Одна модель по id. */
function fetch_phone($conn, int $id): ?array
{
    if ($id <= 0) {
        return null;
    }

    if ($conn instanceof PDO) {
        $stmt = $conn->prepare('SELECT * FROM phones WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? normalize_phone_row($row) : null;
    }

    foreach (fallback_phones() as $row) {
        if ((int)($row['id'] ?? 0) === $id) {
            return normalize_phone_row($row);
        }
    }
    return null;
}

/** Похожие модели: тот же бренд или класс, кроме текущей. */
function fetch_similar($conn, array $phone, int $limit = 4): array
{
    $rows = fetch_phones($conn, ['sort' => 'score']);
    $result = [];
    $brand = (string)($phone['brand'] ?? '');
    $tier = (string)($phone['tier'] ?? '');
    $id = (int)($phone['id'] ?? 0);

    foreach ($rows as $row) {
        if ((int)($row['id'] ?? 0) === $id) {
            continue;
        }
        if ((string)($row['brand'] ?? '') === $brand || (string)($row['tier'] ?? '') === $tier) {
            $result[] = $row;
        }
        if (count($result) >= $limit) {
            break;
        }
    }

    if (count($result) < $limit) {
        foreach ($rows as $row) {
            if ((int)($row['id'] ?? 0) === $id) {
                continue;
            }
            $already = false;
            foreach ($result as $item) {
                if ((int)$item['id'] === (int)$row['id']) {
                    $already = true;
                    break;
                }
            }
            if (!$already) {
                $result[] = $row;
            }
            if (count($result) >= $limit) {
                break;
            }
        }
    }

    return array_slice($result, 0, $limit);
}

/** Бренды и количество моделей. */
function fetch_brands($conn, int $limit = 0): array
{
    $brands = [];

    if ($conn instanceof PDO) {
        $sql = 'SELECT brand, COUNT(*) AS count FROM phones GROUP BY brand ORDER BY count DESC, brand ASC';
        if ($limit > 0) {
            $sql .= ' LIMIT ' . $limit;
        }

        $stmt = $conn->query($sql);
        if ($stmt) {
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $brands[] = [
                    'brand' => (string)$row['brand'],
                    'count' => (int)$row['count'],
                ];
            }
        }
        return $brands;
    }

    $counts = [];
    foreach (fallback_phones() as $row) {
        $name = (string)($row['brand'] ?? '');
        if ($name === '') {
            continue;
        }
        $counts[$name] = ($counts[$name] ?? 0) + 1;
    }

    foreach ($counts as $name => $count) {
        $brands[] = ['brand' => $name, 'count' => $count];
    }
    usort($brands, static function (array $a, array $b): int {
        $byCount = $b['count'] <=> $a['count'];
        return $byCount !== 0 ? $byCount : strcasecmp($a['brand'], $b['brand']);
    });

    if ($limit > 0) {
        $brands = array_slice($brands, 0, $limit);
    }
    return $brands;
}

/** Статистика для главной страницы. */
function get_catalog_stats($conn): array
{
    $rows = fetch_phones($conn);
    $brands = [];

    foreach ($rows as $row) {
        $brands[(string)$row['brand']] = true;
    }

    return [
        'total'  => count($rows),
        'brands' => count($brands),
    ];
}

/** Параметры фильтра из адресной строки. */
function current_query(): array
{
    $allowed = ['q', 'brand', 'tier', 'sort', 'page'];
    $params = [];

    foreach ($allowed as $key) {
        if (!isset($_GET[$key]) || !is_scalar($_GET[$key])) {
            continue;
        }

        $value = trim((string)$_GET[$key]);
        if ($value === '') {
            continue;
        }

        if ($key === 'page' && (!ctype_digit($value) || (int)$value < 1)) {
            continue;
        }

        if ($key === 'sort' && !in_array($value, ['score', 'new', 'name', 'price_asc', 'price_desc'], true)) {
            continue;
        }

        $params[$key] = $value;
    }
    return $params;
}

/** Ссылка на каталог с учётом текущих фильтров. */
function catalog_url(array $changes = []): string
{
    $params = current_query();

    if (!array_key_exists('page', $changes)) {
        unset($params['page']);
    }

    foreach ($changes as $key => $value) {
        if ($value === null || $value === '') {
            unset($params[$key]);
        } else {
            $params[$key] = (string)$value;
        }
    }
    return 'catalog.php' . ($params ? '?' . http_build_query($params) : '');
}

/** Активен ли фильтр. */
function filter_active(string $key, $value): bool
{
    $current = current_query();
    return (string)($current[$key] ?? '') === (string)$value;
}

/* =========================================================
   Стартовые данные
   ========================================================= */

/** Транслитерация для ключей и имён файлов. */
function sg_slug(string $value): string
{
    $value = mb_strtolower(trim($value), 'UTF-8');
    $value = str_replace(['+', '&'], [' plus ', ' and '], $value);
    $value = preg_replace('/[^a-z0-9а-яё]+/u', '-', $value) ?? '';
    return trim($value, '-');
}

/** Класс устройства по названию модели. */
function sg_detect_tier(array $row): string
{
    $name = mb_strtolower(trim(($row['brand'] ?? '') . ' ' . ($row['model'] ?? '')), 'UTF-8');

    if (preg_match('/rog|red magic|black shark/u', $name)) {
        return 'Игровой';
    }
    if (preg_match('/(pro max|ultra|fold|flip|find x|pura|magic ?\d+ (pro|ultimate)|magic v\d|galaxy s\d|iphone (1\d|duo)|xperia 1|x\d{3} pro|pixel \d pro|oneplus 1[2-9](?!r)|gt \d+ pro)/u', $name)) {
        return 'Флагман';
    }
    if (preg_match('/(redmi \d+c|galaxy a1\d|galaxy a2\d|realme c|infinix|tecno|cmf|iphone se)/u', $name)) {
        return 'Бюджетный';
    }
    return 'Средний класс';
}

/** Ручные данные для ключевых моделей. */
function sg_seed_overrides(): array
{
    static $overrides = null;
    if ($overrides !== null) {
        return $overrides;
    }

    $overrides = [
        'apple-iphone-16-pro-max' => [
            'year' => 2024, 'tier' => 'Флагман', 'chipset' => 'Apple A18 Pro',
            'ram' => '8 ГБ', 'charging' => '30 Вт', 'weight' => '227 г',
            'protection' => 'IP68, титан', 'connectivity' => '5G, Wi-Fi 7, eSIM',
            'camera_main' => '48 МП, OIS', 'camera_ultra' => '48 МП', 'camera_tele' => '12 МП, 5× зум', 'camera_front' => '12 МП',
            'summary' => 'Эталон удобства: самая предсказуемая система, длинная поддержка и лучший набор приложений.',
            'highlights' => ['Самая понятная операционная система', 'Видео и портреты без сюрпризов', 'Долгая поддержка обновлений'],
            'scores' => ['usability' => 99, 'camera' => 97, 'performance' => 98, 'battery' => 87, 'display' => 97],
        ],
        'apple-iphone-18-pro-max' => [
            'year' => 2026, 'tier' => 'Флагман', 'chipset' => 'Apple A20 Pro',
            'ram' => '12 ГБ', 'charging' => '40 Вт', 'weight' => '221 г',
            'protection' => 'IP68, титан', 'connectivity' => '5G, Wi-Fi 7, eSIM',
            'camera_main' => '48 МП, OIS', 'camera_ultra' => '48 МП', 'camera_tele' => '48 МП, 5× зум', 'camera_front' => '24 МП',
            'summary' => 'Новейший iPhone с упором на камеру, автономность и ещё более плавный интерфейс.',
            'highlights' => ['Флагманская камера', 'Плавная система', 'Отличная поддержка'],
            'scores' => ['usability' => 98, 'camera' => 98, 'performance' => 99, 'battery' => 91, 'display' => 98],
        ],
        'vivo-x200-pro' => [
            'year' => 2024, 'tier' => 'Флагман', 'chipset' => 'MediaTek Dimensity 9400',
            'ram' => '16 ГБ', 'charging' => '90 Вт', 'weight' => '223 г',
            'protection' => 'IP68/IP69', 'connectivity' => '5G, Wi-Fi 7',
            'camera_main' => '50 МП, OIS', 'camera_ultra' => '50 МП', 'camera_tele' => '200 МП, 3.7× зум', 'camera_front' => '32 МП',
            'summary' => 'Лучший камерофон для зума и портретов: 200-мегапиксельный перископ и оптика ZEISS.',
            'highlights' => ['Лучший зум в классе', 'Портреты с оптикой ZEISS', 'Ёмкая батарея 6000 мА·ч'],
            'scores' => ['usability' => 91, 'camera' => 99, 'performance' => 96, 'battery' => 95, 'display' => 96],
        ],
        'vivo-x100-pro' => [
            'year' => 2023, 'tier' => 'Флагман', 'chipset' => 'MediaTek Dimensity 9300',
            'ram' => '16 ГБ', 'charging' => '100 Вт', 'weight' => '221 г', 'protection' => 'IP68',
            'camera_main' => '50 МП, OIS', 'camera_ultra' => '50 МП', 'camera_tele' => '50 МП, 4.3× зум', 'camera_front' => '32 МП',
            'summary' => 'Камерофон прошлого поколения, который до сих пор даёт отличные портреты и зум.',
            'highlights' => ['Сильная камера', 'Быстрая зарядка', 'Качественный экран'],
            'scores' => ['usability' => 89, 'camera' => 96, 'performance' => 93, 'battery' => 92, 'display' => 93],
        ],
        'samsung-galaxy-s25-ultra' => [
            'year' => 2025, 'tier' => 'Флагман', 'chipset' => 'Snapdragon 8 Elite for Galaxy',
            'ram' => '12 ГБ', 'charging' => '45 Вт', 'weight' => '218 г',
            'protection' => 'IP68, титан', 'connectivity' => '5G, Wi-Fi 7',
            'camera_main' => '200 МП, OIS', 'camera_ultra' => '50 МП', 'camera_tele' => '50 МП, 5× зум + 10 МП 3×', 'camera_front' => '12 МП',
            'summary' => 'Самый универсальный Android-флагман: лучший экран, S Pen и очень гибкая камера.',
            'highlights' => ['Один из лучших экранов на рынке', 'S Pen в комплекте', 'Гибкая система камер'],
            'scores' => ['usability' => 96, 'camera' => 98, 'performance' => 97, 'battery' => 92, 'display' => 99],
        ],
        'samsung-galaxy-s25' => [
            'year' => 2025, 'tier' => 'Флагман', 'chipset' => 'Snapdragon 8 Elite',
            'ram' => '12 ГБ', 'charging' => '25 Вт', 'weight' => '162 г', 'protection' => 'IP68',
            'summary' => 'Компактный флагман с отличным экраном и чипсетом, но без выдающейся автономности.',
            'highlights' => ['Компактный корпус', 'Яркий экран', 'Флагманская скорость'],
            'scores' => ['usability' => 94, 'camera' => 91, 'performance' => 95, 'battery' => 84, 'display' => 97],
        ],
        'oneplus-13' => [
            'year' => 2025, 'tier' => 'Флагман', 'chipset' => 'Snapdragon 8 Elite',
            'ram' => '16 ГБ', 'charging' => '100 Вт', 'weight' => '210 г', 'protection' => 'IP69',
            'camera_main' => '50 МП, OIS', 'camera_ultra' => '50 МП', 'camera_tele' => '50 МП, 3× зум', 'camera_front' => '32 МП',
            'summary' => 'Флагман с огромной батареей и быстрой зарядкой: спокойно живёт полтора-два дня.',
            'highlights' => ['Батарея 6000 мА·ч', 'Зарядка 100 Вт', 'Плавный 120-Гц экран'],
            'scores' => ['usability' => 94, 'camera' => 93, 'performance' => 96, 'battery' => 98, 'display' => 95],
        ],
        'asus-rog-phone-8' => [
            'year' => 2024, 'tier' => 'Игровой', 'chipset' => 'Snapdragon 8 Gen 3',
            'ram' => '16 ГБ', 'charging' => '65 Вт', 'weight' => '225 г', 'protection' => 'IP68',
            'camera_main' => '50 МП, OIS', 'camera_ultra' => '13 МП', 'camera_front' => '32 МП',
            'summary' => 'Игровой монстр с активным охлаждением, триггерами и максимальной стабильностью в играх.',
            'highlights' => ['Лучшая производительность в играх', 'Активное охлаждение', 'Экран 165 Гц'],
            'scores' => ['usability' => 88, 'camera' => 84, 'performance' => 99, 'battery' => 94, 'display' => 94],
        ],
        'xiaomi-14-ultra' => [
            'year' => 2024, 'tier' => 'Флагман', 'chipset' => 'Snapdragon 8 Gen 3',
            'ram' => '16 ГБ', 'charging' => '90 Вт', 'weight' => '224 г', 'protection' => 'IP68',
            'camera_main' => '50 МП, переменная диафрагма', 'camera_ultra' => '50 МП', 'camera_tele' => '50 МП, 5× зум', 'camera_front' => '32 МП',
            'summary' => 'Камерофон с топовой оптикой Leica и большим набором ручных настроек.',
            'highlights' => ['Оптика Leica', 'Переменная диафрагма', 'Быстрая зарядка 90 Вт'],
            'scores' => ['usability' => 90, 'camera' => 97, 'performance' => 96, 'battery' => 91, 'display' => 96],
        ],
        'google-pixel-9-pro' => [
            'year' => 2024, 'tier' => 'Флагман', 'chipset' => 'Google Tensor G4',
            'ram' => '16 ГБ', 'charging' => '27 Вт', 'weight' => '199 г', 'protection' => 'IP68',
            'camera_main' => '50 МП, OIS', 'camera_ultra' => '48 МП', 'camera_tele' => '48 МП, 5× зум', 'camera_front' => '42 МП',
            'summary' => 'Самый «умный» Android с лучшей обработкой фото и длинной поддержкой обновлений.',
            'highlights' => ['Вычислительная фотография Google', 'Чистый Android', '7 лет обновлений'],
            'scores' => ['usability' => 95, 'camera' => 96, 'performance' => 90, 'battery' => 88, 'display' => 95],
        ],
        'google-pixel-8a' => [
            'year' => 2024, 'tier' => 'Средний класс', 'chipset' => 'Google Tensor G3',
            'ram' => '8 ГБ', 'charging' => '18 Вт', 'weight' => '188 г', 'protection' => 'IP67',
            'camera_main' => '64 МП, OIS', 'camera_ultra' => '13 МП', 'camera_front' => '13 МП',
            'summary' => 'Компактный Pixel с отличной камерой и чистым Android.',
            'highlights' => ['Камера уровня флагмана', 'Чистый Android', 'Компактный корпус'],
            'scores' => ['usability' => 93, 'camera' => 93, 'performance' => 84, 'battery' => 86, 'display' => 90],
        ],
        'oppo-find-x8-pro' => [
            'year' => 2024, 'tier' => 'Флагман', 'chipset' => 'MediaTek Dimensity 9400',
            'ram' => '16 ГБ', 'charging' => '80 Вт', 'weight' => '215 г', 'protection' => 'IP68/IP69',
            'camera_main' => '50 МП, OIS', 'camera_ultra' => '50 МП', 'camera_tele' => '50 МП, 3× зум', 'camera_front' => '32 МП',
            'summary' => 'Сбалансированный камерофон с двумя перископами и очень ёмкой батареей.',
            'highlights' => ['Два телеобъектива', 'Батарея 5910 мА·ч', 'Быстрая зарядка'],
            'scores' => ['usability' => 92, 'camera' => 97, 'performance' => 95, 'battery' => 96, 'display' => 96],
        ],
        'xiaomi-redmi-note-14-pro-plus-5g' => [
            'year' => 2024, 'tier' => 'Средний класс', 'chipset' => 'Snapdragon 7s Gen 3',
            'ram' => '12 ГБ', 'charging' => '90 Вт', 'weight' => '205 г', 'protection' => 'IP68',
            'camera_main' => '200 МП, OIS', 'camera_ultra' => '8 МП', 'camera_tele' => '2 МП', 'camera_front' => '20 МП',
            'summary' => 'Главный народный выбор: 200-МП камера, яркий экран и быстрая зарядка.',
            'highlights' => ['Хороший баланс возможностей', 'Камера 200 МП', 'Зарядка 90 Вт'],
            'scores' => ['usability' => 88, 'camera' => 88, 'performance' => 81, 'battery' => 90, 'display' => 89],
        ],
        'xiaomi-redmi-note-14-pro-5g' => [
            'year' => 2024, 'tier' => 'Средний класс', 'chipset' => 'MediaTek Dimensity 7300',
            'ram' => '12 ГБ', 'charging' => '45 Вт', 'weight' => '198 г', 'protection' => 'IP64',
            'camera_main' => '50 МП, OIS', 'camera_ultra' => '8 МП', 'camera_front' => '20 МП',
            'summary' => 'Сбалансированный середняк с хорошей автономностью и нормальной камерой.',
            'highlights' => ['Автономность', 'Экран 120 Гц', 'Быстрая зарядка 45 Вт'],
            'scores' => ['usability' => 86, 'camera' => 82, 'performance' => 79, 'battery' => 92, 'display' => 88],
        ],
        'apple-iphone-16' => [
            'year' => 2024, 'tier' => 'Флагман', 'chipset' => 'Apple A18',
            'ram' => '8 ГБ', 'charging' => '20 Вт', 'weight' => '170 г', 'protection' => 'IP68',
            'camera_main' => '48 МП, OIS', 'camera_ultra' => '12 МП', 'camera_front' => '12 МП',
            'summary' => 'Компактный iPhone с быстрым чипом и очень понятной системой.',
            'highlights' => ['Компактный и лёгкий', 'Отличная система', 'Хорошая камера'],
            'scores' => ['usability' => 97, 'camera' => 91, 'performance' => 93, 'battery' => 83, 'display' => 92],
        ],
        'apple-iphone-16-pro' => [
            'year' => 2024, 'tier' => 'Флагман', 'chipset' => 'Apple A18 Pro',
            'ram' => '8 ГБ', 'charging' => '25 Вт', 'weight' => '199 г', 'protection' => 'IP68, титан',
            'camera_main' => '48 МП, OIS', 'camera_ultra' => '48 МП', 'camera_tele' => '12 МП, 5× зум', 'camera_front' => '12 МП',
            'summary' => 'Компактный флагман Apple с телеобъективом и топовой производительностью.',
            'highlights' => ['Телеобъектив 5×', 'Титановый корпус', 'Мощный чип A18 Pro'],
            'scores' => ['usability' => 97, 'camera' => 94, 'performance' => 96, 'battery' => 85, 'display' => 95],
        ],
        'nothing-phone-2a' => [
            'year' => 2024, 'tier' => 'Средний класс', 'chipset' => 'MediaTek Dimensity 7200 Pro',
            'ram' => '8/12 ГБ', 'charging' => '45 Вт', 'weight' => '190 г', 'protection' => 'IP54',
            'camera_main' => '50 МП, OIS', 'camera_ultra' => '50 МП', 'camera_front' => '32 МП',
            'summary' => 'Самый необычный дизайн в среднем классе и чистый Android без лишнего софта.',
            'highlights' => ['Узнаваемый дизайн', 'Чистый Android', 'Хорошая автономность'],
            'scores' => ['usability' => 89, 'camera' => 84, 'performance' => 80, 'battery' => 90, 'display' => 87],
        ],
        'realme-gt-7-pro' => [
            'year' => 2024, 'tier' => 'Флагман', 'chipset' => 'Snapdragon 8 Elite',
            'ram' => '12/16 ГБ', 'charging' => '120 Вт', 'weight' => '222 г', 'protection' => 'IP69',
            'camera_main' => '50 МП, OIS', 'camera_ultra' => '8 МП', 'camera_tele' => '50 МП, 3× зум', 'camera_front' => '16 МП',
            'summary' => 'Быстрый флагман с огромной батареей и зарядкой 120 Вт.',
            'highlights' => ['Батарея 5800 мА·ч', 'Зарядка 120 Вт', 'Высокая производительность'],
            'scores' => ['usability' => 89, 'camera' => 89, 'performance' => 96, 'battery' => 96, 'display' => 93],
        ],
    ];

    return $overrides;
}

/** Оценки по умолчанию для моделей без ручных данных. */
function sg_default_scores(array $row): array
{
    $keys = array_keys(sg_categories());
    $tier = mb_strtolower((string)($row['tier'] ?? ''), 'UTF-8');

    $base = 64;
    if (str_contains($tier, 'флагман')) {
        $base = 78;
    } elseif (str_contains($tier, 'игров')) {
        $base = 72;
    } elseif (str_contains($tier, 'средн')) {
        $base = 68;
    } elseif (str_contains($tier, 'бюджет')) {
        $base = 58;
    }

    $scores = array_fill_keys($keys, $base);
    $haystack = mb_strtolower(($row['brand'] ?? '') . ' ' . ($row['model'] ?? ''), 'UTF-8');

    if (str_contains($haystack, 'iphone')) {
        $scores['usability'] += 12;
        $scores['performance'] += 9;
        $scores['camera'] += 7;
        $scores['battery'] -= 6;
    }
    if (str_contains($haystack, 'pixel')) {
        $scores['camera'] += 10;
        $scores['usability'] += 7;
        $scores['performance'] -= 3;
    }
    if (preg_match('/vivo|oppo|xiaomi|huawei/u', $haystack)) {
        $scores['camera'] += 6;
        $scores['battery'] += 3;
    }
    if (preg_match('/samsung|galaxy/u', $haystack)) {
        $scores['display'] += 8;
    }
    if (preg_match('/oneplus|realme|redmi|poco/u', $haystack)) {
        $scores['battery'] += 5;
    }
    if (preg_match('/rog|asus/u', $haystack)) {
        $scores['performance'] += 10;
    }
    if (str_contains($haystack, 'nothing')) {
        $scores['usability'] += 5;
    }

    // Небольшая детерминированная вариативность, чтобы модели не выглядели одинаково.
    $seed = crc32(($row['brand'] ?? '') . ($row['model'] ?? ''));
    foreach ($keys as $index => $key) {
        $scores[$key] += (($seed >> ($index * 3)) % 5) - 2;
    }

    foreach ($scores as $key => $value) {
        $scores[$key] = max(45, min(92, (int)$value));
    }

    return $scores;
}

/** Обогащает строку из JSON перед сохранением в базу. */
function sg_enrich_seed_row(array $row): array
{
    $slug = sg_slug(($row['brand'] ?? '') . ' ' . ($row['model'] ?? ''));
    $overrides = sg_seed_overrides();
    $manual = $overrides[$slug] ?? [];

    // Ручные поля не должны затирать уже заполненные значения из JSON.
    foreach ($manual as $key => $value) {
        if ($key === 'scores') {
            continue;
        }
        if ($value !== '' && $value !== null) {
            $row[$key] = $value;
        }
    }

    if (empty($row['year'])) {
        $row['year'] = 2024;
    }

    if (empty($row['tier'])) {
        $row['tier'] = sg_detect_tier($row);
    }

    if (empty($row['summary'])) {
        $tierText = [
            'Флагман'       => 'флагманского класса',
            'Средний класс' => 'среднего класса',
            'Бюджетный'     => 'бюджетного класса',
            'Игровой'       => 'игрового класса',
        ][$row['tier']] ?? 'среднего класса';

        $row['summary'] = trim(sprintf(
            '%s %s — смартфон %s с экраном %s и аккумулятором %s.',
            $row['brand'] ?? '',
            $row['model'] ?? '',
            $tierText,
            $row['screen'] ?? '—',
            $row['battery'] ?? '—'
        ));
    }

    $highlights = phone_highlights($row);
    if (!$highlights) {
        $highlights = [];
        if (!empty($row['screen'])) {
            $highlights[] = 'Экран: ' . $row['screen'];
        }
        if (!empty($row['battery'])) {
            $highlights[] = 'Аккумулятор: ' . $row['battery'];
        }
        if (!empty($row['os'])) {
            $highlights[] = 'Система: ' . $row['os'];
        }
        if (!$highlights) {
            $highlights[] = 'Характеристики уточняются';
        }
    }
    $row['highlights'] = $highlights;

    $scores = $manual['scores'] ?? sg_default_scores($row);
    foreach (array_keys(sg_categories()) as $key) {
        $row['score_' . $key] = max(0, min(100, (int)($scores[$key] ?? 60)));
    }

    if (trim((string)($row['details'] ?? '')) === '') {
        $row['details'] = implode("\n\n", phone_details($row));
    }

    if (trim((string)($row['prices_json'] ?? '')) === '') {
        $estimatedPrices = sg_estimate_prices($row);
        $row['prices_json'] = $estimatedPrices
            ? json_encode($estimatedPrices, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : '';
    }

    $row['created_at'] = $row['created_at'] ?? date('c');
    $row['updated_at'] = $row['updated_at'] ?? date('c');
    $row['image_url'] = $row['image_url'] ?? '';
    $row['color'] = $row['color'] ?? '';
    $row['cpu'] = $row['cpu'] ?? '';
    $row['camera'] = $row['camera'] ?? '';
    $row['camera_main'] = $row['camera_main'] ?? '';
    $row['camera_ultra'] = $row['camera_ultra'] ?? '';
    $row['camera_tele'] = $row['camera_tele'] ?? '';
    $row['camera_front'] = $row['camera_front'] ?? '';
    $row['charging'] = $row['charging'] ?? '';
    $row['weight'] = $row['weight'] ?? '';
    $row['protection'] = $row['protection'] ?? '';
    $row['connectivity'] = $row['connectivity'] ?? '';
    $row['chipset'] = $row['chipset'] ?? '';
    $row['ram'] = $row['ram'] ?? '';
    $row['storage_options'] = $row['storage_options'] ?? '';
    $row['os'] = $row['os'] ?? '';
    $row['screen'] = $row['screen'] ?? '';
    $row['battery'] = $row['battery'] ?? '';

    return $row;
}

/** Аккуратно обрезает оценку. */
function sg_clamp_score($value): int
{
    return max(0, min(100, (int)$value));
}

/* =========================================================
   Подбор «для меня»
   ========================================================= */

/** Допустимые ответы анкеты. */
function sg_picker_options(): array
{
    return [
        'tier' => [
            '' => 'Любой класс',
            'Флагман' => 'Флагман',
            'Средний класс' => 'Средний класс',
            'Бюджетный' => 'Бюджетный',
            'Игровой' => 'Игровой',
        ],
        'priority' => [
            'usability' => ['title' => 'Удобство каждый день', 'icon' => '🧠', 'hint' => 'Понятный интерфейс и софт'],
            'camera' => ['title' => 'Камера и фото', 'icon' => '📷', 'hint' => 'Зум, портреты, ночная съёмка'],
            'performance' => ['title' => 'Производительность', 'icon' => '⚡', 'hint' => 'Игры, монтаж, тяжёлые приложения'],
            'battery' => ['title' => 'Автономность', 'icon' => '🔋', 'hint' => 'Долго держит заряд'],
            'display' => ['title' => 'Экран', 'icon' => '🖥️', 'hint' => 'Яркость, плавность, цвета'],
        ],
    ];
}

/**
 * Подбор моделей по ответам анкеты.
 * Возвращает список ['phone' => row, 'match' => 0-100, 'reasons' => string[]].
 */
function sg_pick_phones(array $phones, array $answers, int $limit = 5): array
{
    $options = sg_picker_options();
    $categories = array_keys(sg_categories());

    $tier = (string)($answers['tier'] ?? '');
    if ($tier !== '' && !isset($options['tier'][$tier])) {
        $tier = '';
    }

    $primary = (string)($answers['priority'] ?? '');
    if ($primary === '' || !isset($options['priority'][$primary])) {
        $primary = 'usability';
    }

    $secondary = (string)($answers['priority2'] ?? '');
    if ($secondary === $primary || !isset($options['priority'][$secondary])) {
        $secondary = '';
    }

    $preferNew = !empty($answers['new']);

    $weights = [];
    foreach ($categories as $key) {
        $weights[$key] = 1.0;
    }
    $weights[$primary] = 3.0;
    if ($secondary !== '') {
        $weights[$secondary] = 2.0;
    }

    $weightSum = array_sum($weights);
    $results = [];

    foreach ($phones as $phone) {
        if ($tier !== '' && (string)($phone['tier'] ?? '') !== $tier) {
            continue;
        }

        $weighted = 0.0;
        foreach ($categories as $key) {
            $weighted += sg_score($phone, $key) * $weights[$key];
        }
        $base = $weightSum > 0 ? ($weighted / $weightSum) : sg_average_score($phone);

        $bonus = 0.0;
        if ($preferNew) {
            $year = (int)($phone['year'] ?? 0);
            if ($year >= 2025) {
                $bonus += 4;
            } elseif ($year >= 2024) {
                $bonus += 2;
            }
        }

        // Небольшой бонус, если главный приоритет действительно сильный
        $primaryScore = sg_score($phone, $primary);
        if ($primaryScore >= 95) {
            $bonus += 3;
        } elseif ($primaryScore >= 90) {
            $bonus += 1.5;
        }

        $match = (int)round(min(100, $base + $bonus));

        $reasons = [];
        $cat = sg_category($primary);
        $reasons[] = $cat['short'] . ': ' . $primaryScore . '/100';
        if ($secondary !== '') {
            $cat2 = sg_category($secondary);
            $reasons[] = $cat2['short'] . ': ' . sg_score($phone, $secondary) . '/100';
        }
        $avg = sg_average_score($phone);
        $reasons[] = 'Средний балл: ' . $avg;
        $phoneTier = (string)($phone['tier'] ?? '');
        if ($phoneTier !== '') {
            $reasons[] = 'Класс: ' . $phoneTier;
        }

        $results[] = [
            'phone' => $phone,
            'match' => $match,
            'reasons' => $reasons,
            'primary_score' => $primaryScore,
            'average' => $avg,
        ];
    }

    usort($results, static function (array $a, array $b): int {
        $diff = $b['match'] <=> $a['match'];
        if ($diff !== 0) {
            return $diff;
        }
        $diff = $b['primary_score'] <=> $a['primary_score'];
        if ($diff !== 0) {
            return $diff;
        }
        return $b['average'] <=> $a['average'];
    });

    return array_slice($results, 0, max(1, $limit));
}
