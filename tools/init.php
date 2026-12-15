<?php
declare(strict_types=1);

require dirname(__DIR__) . '/config/database.php';

try {
    $pdo = database();
    $version = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    if ($version === 0) {
        $pdo->beginTransaction();
        $pdo->exec((string) file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
        $pdo->exec('PRAGMA user_version = 1');
        $pdo->commit();
    } elseif ($version !== 1) {
        throw new RuntimeException('Неизвестная версия схемы');
    }
    echo "База BugHunter готова. Версия схемы 1." . PHP_EOL;
} catch (Throwable $error) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Ошибка инициализации: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
