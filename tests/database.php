<?php
declare(strict_types=1);

require dirname(__DIR__) . '/config/database.php';
putenv('BUGHUNTER_DB=:memory:');

try {
    $pdo = database();
    $pdo->exec((string) file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
    $pdo->exec("INSERT INTO users (id, email, name, password_hash, role)
                VALUES (1, 'tester@example.test', 'Тестировщик', 'test-hash', 'tester')");
    $pdo->exec("INSERT INTO projects (id, name) VALUES (1, 'Учебный проект')");
    $pdo->exec("INSERT INTO bugs (project_id, reporter_id, title, description, priority)
                VALUES (1, 1, 'Ошибка входа', 'Форма не отправляется', 'high')");
    if ($pdo->query('SELECT status FROM bugs')->fetchColumn() !== 'New') {
        throw new RuntimeException('Не установлен статус по умолчанию');
    }
    try {
        $pdo->exec("INSERT INTO bugs (project_id, reporter_id, title, description, priority)
                    VALUES (999, 1, 'Ошибка', 'Описание', 'high')");
        throw new RuntimeException('Внешний ключ не проверяется');
    } catch (PDOException $expected) {
    }
    try {
        $pdo->exec("INSERT INTO bugs (project_id, reporter_id, title, description, priority)
                    VALUES (1, 1, 'Ошибка', 'Описание', 'invalid')");
        throw new RuntimeException('CHECK не проверяется');
    } catch (PDOException $expected) {
    }
    echo "Проверки SQLite пройдены." . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
