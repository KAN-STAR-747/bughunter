<?php
declare(strict_types=1);

require dirname(__DIR__) . '/config/database.php';

try {
    $pdo = database();
    $version = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    if ($version === 0) {
        $pdo->beginTransaction();
        $pdo->exec((string) file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
        $pdo->exec('PRAGMA user_version = 4');
        $pdo->commit();
    } elseif ($version === 1) {
        $pdo->beginTransaction();
        $pdo->exec('ALTER TABLE projects ADD COLUMN owner_id INTEGER REFERENCES users(id)');
        $pdo->exec('ALTER TABLE bugs ADD COLUMN expected_result TEXT NOT NULL DEFAULT ""');
        $pdo->exec('ALTER TABLE bugs ADD COLUMN actual_result TEXT NOT NULL DEFAULT ""');
        $pdo->exec('PRAGMA user_version = 3');
        $pdo->commit();
    } elseif ($version === 2) {
        $pdo->beginTransaction();
        $pdo->exec("ALTER TABLE bugs ADD COLUMN expected_result TEXT NOT NULL DEFAULT ''");
        $pdo->exec("ALTER TABLE bugs ADD COLUMN actual_result TEXT NOT NULL DEFAULT ''");
        $pdo->exec('PRAGMA user_version = 3');
        $pdo->commit();
    } elseif ($version !== 3 && $version !== 4 && $version !== 5) {
        throw new RuntimeException('Неизвестная версия схемы');
    }
    if ($version >= 1 && $version <= 3) {
        $pdo->exec('PRAGMA foreign_keys = OFF');
        $pdo->beginTransaction();
        $pdo->exec((string) file_get_contents(dirname(__DIR__) . '/database/migrate4.sql'));
        if ($pdo->query('PRAGMA foreign_key_check')->fetchAll()) {
            throw new RuntimeException('Нарушены внешние ключи после миграции');
        }
        $pdo->exec('PRAGMA user_version = 4');
        $pdo->commit();
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    if ($version < 5) {
        $pdo->beginTransaction();
        $pdo->exec((string) file_get_contents(dirname(__DIR__) . '/database/migrate5.sql'));
        $pdo->exec('PRAGMA user_version = 5');
        $pdo->commit();
    }
    echo "База BugHunter готова. Версия схемы 5." . PHP_EOL;
} catch (Throwable $error) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Ошибка инициализации: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
