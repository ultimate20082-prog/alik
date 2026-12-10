<?php
/**
 * Подключение к базе данных Zhurtanov Tech.
 *
 * Сайт работает на SQLite: база лежит в data/zhurtanov.sqlite и не требует
 * запущенного MySQL. Если PDO/SQLite недоступны, каталог показывается
 * из резервного data/phones.json, а вход и админка честно сообщат об ошибке.
 */

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

sg_session_start();

$dbError = null;
$conn = null;
$pdo = null;

/** Описание таблицы users. */
function sg_users_columns(): array
{
    return [
        'id'            => 'INTEGER PRIMARY KEY AUTOINCREMENT',
        'name'          => "TEXT NOT NULL DEFAULT ''",
        'email'         => "TEXT NOT NULL DEFAULT ''",
        'password_hash' => "TEXT NOT NULL DEFAULT ''",
        'role'          => "TEXT NOT NULL DEFAULT 'user'",
        'created_at'    => 'TEXT NOT NULL',
    ];
}

/** Описание таблицы phones. */
function sg_phones_columns(): array
{
    return [
        'id'              => 'INTEGER PRIMARY KEY AUTOINCREMENT',
        'brand'           => "TEXT NOT NULL DEFAULT ''",
        'model'           => "TEXT NOT NULL DEFAULT ''",
        'year'            => 'INTEGER NOT NULL DEFAULT 0',
        'tier'            => "TEXT NOT NULL DEFAULT ''",
        'os'              => "TEXT NOT NULL DEFAULT ''",
        'screen'          => "TEXT NOT NULL DEFAULT ''",
        'chipset'         => "TEXT NOT NULL DEFAULT ''",
        'cpu'             => "TEXT NOT NULL DEFAULT ''",
        'ram'             => "TEXT NOT NULL DEFAULT ''",
        'storage_options' => "TEXT NOT NULL DEFAULT ''",
        'prices_json'     => "TEXT NOT NULL DEFAULT ''",
        'camera'          => "TEXT NOT NULL DEFAULT ''",
        'camera_main'     => "TEXT NOT NULL DEFAULT ''",
        'camera_ultra'    => "TEXT NOT NULL DEFAULT ''",
        'camera_tele'     => "TEXT NOT NULL DEFAULT ''",
        'camera_front'    => "TEXT NOT NULL DEFAULT ''",
        'battery'         => "TEXT NOT NULL DEFAULT ''",
        'charging'        => "TEXT NOT NULL DEFAULT ''",
        'weight'          => "TEXT NOT NULL DEFAULT ''",
        'color'           => "TEXT NOT NULL DEFAULT ''",
        'protection'      => "TEXT NOT NULL DEFAULT ''",
        'connectivity'    => "TEXT NOT NULL DEFAULT ''",
        'image_url'       => "TEXT NOT NULL DEFAULT ''",
        'summary'         => "TEXT NOT NULL DEFAULT ''",
        'details'         => "TEXT NOT NULL DEFAULT ''",
        'highlights'      => "TEXT NOT NULL DEFAULT ''",
        'score_usability'   => 'INTEGER NOT NULL DEFAULT 0',
        'score_camera'      => 'INTEGER NOT NULL DEFAULT 0',
        'score_performance' => 'INTEGER NOT NULL DEFAULT 0',
        'score_battery'     => 'INTEGER NOT NULL DEFAULT 0',
        'score_display'     => 'INTEGER NOT NULL DEFAULT 0',
        'hide_on_home'    => 'INTEGER NOT NULL DEFAULT 0',
        'created_at'      => 'TEXT NOT NULL',
        'updated_at'      => 'TEXT NOT NULL',
    ];
}

/** Создаёт таблицу и добавляет недостающие колонки. */
function sg_migrate_table(PDO $pdo, string $table, array $columns): void
{
    $definitions = [];
    foreach ($columns as $name => $definition) {
        $definitions[] = '"' . $name . '" ' . $definition;
    }

    $pdo->exec('CREATE TABLE IF NOT EXISTS "' . $table . '" (' . implode(', ', $definitions) . ')');

    $existing = [];
    foreach ($pdo->query('PRAGMA table_info("' . $table . '")')->fetchAll(PDO::FETCH_ASSOC) as $column) {
        $existing[(string)$column['name']] = true;
    }

    foreach ($columns as $name => $definition) {
        if (!isset($existing[$name])) {
            $pdo->exec('ALTER TABLE "' . $table . '" ADD COLUMN "' . $name . '" ' . $definition);
        }
    }
}

/** Удаляет устаревшие колонки, оставшиеся от старой версии сайта. */
function sg_drop_obsolete_columns(PDO $pdo, string $table, array $columns): void
{
    $existing = [];
    foreach ($pdo->query('PRAGMA table_info("' . $table . '")')->fetchAll(PDO::FETCH_ASSOC) as $column) {
        $existing[(string)$column['name']] = true;
    }

    foreach ($columns as $name) {
        if (!isset($existing[$name])) {
            continue;
        }
        try {
            $pdo->exec('ALTER TABLE "' . $table . '" DROP COLUMN "' . $name . '"');
        } catch (Throwable $exception) {
            // Старая версия SQLite не умеет удалять колонки — оставляем как есть.
        }
    }
}

/** Готовит базу и заполняет её стартовыми данными. */
function sg_bootstrap(PDO $pdo): void
{
    sg_migrate_table($pdo, 'users', sg_users_columns());
    sg_migrate_table($pdo, 'phones', sg_phones_columns());
    sg_drop_obsolete_columns($pdo, 'phones', ['price', 'price_per_gb', 'score_value']);

    $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_users_email ON users (email)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_phones_brand ON phones (brand)');

    /* ---------- ориентировочные цены по памяти для старых записей ---------- */

    $priceStmt = $pdo->prepare('UPDATE phones SET prices_json = :prices WHERE id = :id');
    $priceRows = $pdo->query("SELECT id, brand, model, tier, storage_options FROM phones WHERE COALESCE(prices_json, '') = ''")
        ->fetchAll(PDO::FETCH_ASSOC) ?: [];
    foreach ($priceRows as $priceRow) {
        $prices = sg_estimate_prices($priceRow);
        if ($prices) {
            $priceStmt->execute([
                ':prices' => json_encode($prices, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ':id'     => (int)$priceRow['id'],
            ]);
        }
    }

    /* ---------- аккаунт администратора ---------- */

    $adminEmail = 'admin@zhurtanov.tech';
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $adminEmail]);
    $adminId = $stmt->fetchColumn();

    if ($adminId) {
        $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = :id")
            ->execute([':id' => (int)$adminId]);
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role, created_at)
             VALUES (:name, :email, :hash, :role, :created)'
        );
        $stmt->execute([
            ':name'    => 'Администратор',
            ':email'   => $adminEmail,
            ':hash'    => password_hash('Admin#2026', PASSWORD_DEFAULT),
            ':role'    => 'admin',
            ':created' => date('c'),
        ]);
    }

    /* ---------- стартовый каталог ---------- */

    $count = (int)$pdo->query('SELECT COUNT(*) FROM phones')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $file = __DIR__ . '/data/phones.json';
    if (!is_file($file)) {
        return;
    }

    $decoded = json_decode((string)file_get_contents($file), true);
    if (!is_array($decoded)) {
        return;
    }

    $columns = array_keys(sg_phones_columns());
    $placeholders = array_map(static fn($column) => ':' . $column, $columns);
    $sql = 'INSERT INTO phones (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')';
    $stmt = $pdo->prepare($sql);

    $pdo->beginTransaction();
    try {
        foreach ($decoded as $item) {
            if (!is_array($item)) {
                continue;
            }
            $row = sg_enrich_seed_row($item);
            $params = [];
            foreach ($columns as $column) {
                $value = $row[$column] ?? '';
                if ($column === 'highlights') {
                    $value = json_encode(phone_highlights($row), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }
                if (is_array($value)) {
                    $value = implode(', ', $value);
                }
                if (in_array($column, ['year', 'score_usability', 'score_camera', 'score_performance', 'score_battery', 'score_display'], true)) {
                    $value = (int)$value;
                }
                $params[':' . $column] = $value;
            }
            $stmt->execute($params);
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}

/* ---------- подключение ---------- */

$dbFile = __DIR__ . '/data/zhurtanov.sqlite';

try {
    if (!extension_loaded('pdo_sqlite')) {
        throw new RuntimeException('Расширение pdo_sqlite не подключено.');
    }

    if (!is_dir(dirname($dbFile))) {
        mkdir(dirname($dbFile), 0775, true);
    }

    $pdo = new PDO('sqlite:' . $dbFile, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');

    sg_bootstrap($pdo);
    $conn = $pdo;
} catch (Throwable $exception) {
    $dbError = $exception->getMessage();
    $conn = null;
}
