<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

function registerUser(string $email, string $password): array
{
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        return ['Введите корректный email.'];
    }
    $length = preg_match_all('/./us', $password);
    if ($length === false || $length < 8 || strlen($password) > 72) {
        return ['Пароль должен содержать не менее 8 символов и не более 72 байт.'];
    }
    $pdo = database();
    $stmt = $pdo->prepare('SELECT id FROM users WHERE lower(email) = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        return ['Этот email уже зарегистрирован.'];
    }
    $stmt = $pdo->prepare('INSERT INTO users (email, name, password_hash, role) VALUES (?, ?, ?, ?)');
    $stmt->execute([$email, $email, password_hash($password, PASSWORD_DEFAULT), 'tester']);
    return [];
}

function authenticate(string $email, string $password): ?array
{
    $stmt = database()->prepare('SELECT id, name, password_hash, role FROM users WHERE lower(email) = ?');
    $stmt->execute([strtolower(trim($email))]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return null;
    }
    unset($user['password_hash']);
    return $user;
}

function currentUser(): ?array
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    $stmt = database()->prepare('SELECT id, name, role FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function csrfToken(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function validCsrf(mixed $token): bool
{
    return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}
