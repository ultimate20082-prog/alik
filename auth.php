<?php
/**
 * Авторизация и аккаунты Zhurtanov Tech.
 * Пароли хранятся в виде хешей bcrypt, сессия — стандартная PHP-сессия.
 */

/** Запускает сессию с безопасными cookie. */
function sg_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    session_start();
}

/** Текущий пользователь или null. */
function sg_current_user(?PDO $pdo): ?array
{
    if (!$pdo instanceof PDO || empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT id, name, email, role, created_at FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int)$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }

    return $user;
}

/** Пользователь — администратор? */
function sg_is_admin(?PDO $pdo): bool
{
    $user = sg_current_user($pdo);
    return $user !== null && (string)$user['role'] === 'admin';
}

/** Вход по e-mail и паролю. */
function sg_login(PDO $pdo, string $email, string $password): array
{
    $email = mb_strtolower(trim($email), 'UTF-8');

    if ($email === '' || $password === '') {
        return ['ok' => false, 'error' => 'Введите e-mail и пароль.'];
    }

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, (string)$user['password_hash'])) {
        return ['ok' => false, 'error' => 'Неверный e-mail или пароль. Проверьте раскладку и регистр.'];
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];

    return ['ok' => true, 'user' => $user];
}

/** Регистрация нового пользователя. */
function sg_register(PDO $pdo, string $name, string $email, string $password): array
{
    $name = trim($name);
    $email = mb_strtolower(trim($email), 'UTF-8');

    if (mb_strlen($name, 'UTF-8') < 2) {
        return ['ok' => false, 'error' => 'Имя должно быть не короче 2 символов.'];
    }
    if (mb_strlen($name, 'UTF-8') > 60) {
        return ['ok' => false, 'error' => 'Имя слишком длинное — максимум 60 символов.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Введите корректный e-mail, например name@example.com.'];
    }
    if (strlen($password) < 6) {
        return ['ok' => false, 'error' => 'Пароль должен содержать минимум 6 символов.'];
    }

    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    if ($stmt->fetchColumn()) {
        return ['ok' => false, 'error' => 'Аккаунт с таким e-mail уже существует. Попробуйте войти.'];
    }

    $stmt = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, role, created_at)
         VALUES (:name, :email, :hash, :role, :created)'
    );
    $stmt->execute([
        ':name'    => $name,
        ':email'   => $email,
        ':hash'    => password_hash($password, PASSWORD_DEFAULT),
        ':role'    => 'user',
        ':created' => date('c'),
    ]);

    $userId = (int)$pdo->lastInsertId();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;

    return [
        'ok'   => true,
        'user' => ['id' => $userId, 'name' => $name, 'email' => $email, 'role' => 'user'],
    ];
}

/** Выход. */
function sg_logout(): void
{
    $_SESSION = [];

    if (session_status() === PHP_SESSION_ACTIVE) {
        // Новый идентификатор защищает от фиксации сессии, а cookie
        // остаётся рабочей — значит, флеш-сообщение о выходе не потеряется.
        session_regenerate_id(true);
    }
}

/** CSRF-токен текущей сессии. */
function sg_csrf_token(): string
{
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}

/** Скрытое поле с CSRF-токеном. */
function sg_csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(sg_csrf_token()) . '">';
}

/** Проверка CSRF-токена из POST. */
function sg_verify_csrf(): bool
{
    $posted = $_POST['csrf'] ?? '';
    $stored = $_SESSION['csrf'] ?? '';
    return is_string($posted) && is_string($stored) && $stored !== '' && hash_equals($stored, $posted);
}

/** Добавляет сообщение, которое покажется после перехода. */
function sg_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Забирает и очищает накопленные сообщения. */
function sg_take_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($flashes) ? $flashes : [];
}

/** Разрешённый относительный адрес для редиректа. */
function sg_safe_next(string $next, string $fallback = 'index.php'): string
{
    $next = trim($next);
    if ($next === '') {
        return $fallback;
    }
    if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $next) || str_starts_with($next, '//')) {
        return $fallback;
    }
    if (str_contains($next, "\n") || str_contains($next, "\r")) {
        return $fallback;
    }
    return $next;
}

/** Перенаправление и выход. */
function sg_redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}
