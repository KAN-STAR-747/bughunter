<?php
declare(strict_types=1);
putenv('BUGHUNTER_DB=:memory:');
require dirname(__DIR__) . '/src/auth.php';
try {
    $pdo = database();
    $pdo->exec((string) file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
    $check = static function (bool $ok, string $message): void {
        if (!$ok) {
            throw new RuntimeException($message);
        }
    };
    $check(registerUser('bad', 'password123') !== [], 'Некорректный email принят');
    $check(registerUser('test@example.test', 'short') !== [], 'Короткий пароль принят');
    $check(registerUser('Test@example.test', 'password123') === [], 'Регистрация не удалась');
    $check(registerUser('test@example.test', 'password123') !== [], 'Дубликат принят');
    $hash = $pdo->query('SELECT password_hash FROM users')->fetchColumn();
    $check($hash !== 'password123' && password_verify('password123', $hash), 'Пароль не хеширован');
    $check(authenticate('test@example.test', 'wrong') === null, 'Неверный пароль принят');
    $user = authenticate('TEST@example.test', 'password123');
    $check($user !== null && $user['role'] === 'tester' && !isset($user['password_hash']), 'Вход не удался');
    $_SESSION = ['user_id' => (int) $user['id']];
    $check(currentUser()['id'] === $user['id'], 'Сессия не распознана');
    $check(validCsrf(csrfToken()) && !validCsrf('invalid'), 'Ошибка CSRF');
    echo "Проверки регистрации, входа и сессии пройдены." . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
