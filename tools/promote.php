<?php
declare(strict_types=1);

require dirname(__DIR__) . '/config/database.php';
if (PHP_SAPI !== 'cli' || !isset($argv[1])) {
    fwrite(STDERR, "Использование: php tools/promote.php email [customer|tester|developer|admin]\n");
    exit(1);
}
try {
    $role = $argv[2] ?? 'admin';
    if (!in_array($role, ['customer', 'tester', 'developer', 'admin'], true)) {
        throw new RuntimeException('Неизвестная роль');
    }
    $stmt = database()->prepare("UPDATE users SET role = ? WHERE email = ?");
    $stmt->execute([$role, strtolower(trim($argv[1]))]);
    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException('Пользователь не найден');
    }
    echo "Роль назначена.\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
