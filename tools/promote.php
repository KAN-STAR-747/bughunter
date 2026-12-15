<?php
declare(strict_types=1);

require dirname(__DIR__) . '/config/database.php';
if (PHP_SAPI !== 'cli' || !isset($argv[1])) {
    fwrite(STDERR, "Использование: php tools/promote.php email\n");
    exit(1);
}
try {
    $stmt = database()->prepare("UPDATE users SET role = 'admin' WHERE email = ?");
    $stmt->execute([strtolower(trim($argv[1]))]);
    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException('Пользователь не найден');
    }
    echo "Роль администратора назначена.\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
