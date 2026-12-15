<?php
declare(strict_types=1);

require dirname(__DIR__) . '/config/database.php';

try {
    $pdo = database();
    $enabled = (int) $pdo->query('PRAGMA foreign_keys')->fetchColumn();
    if ($enabled !== 1) {
        throw new RuntimeException('Внешние ключи отключены');
    }
    $rows = $pdo->query('SELECT b.id, b.title, b.status, b.priority, p.name AS project,
                                u.name AS reporter
                         FROM bugs b JOIN projects p ON p.id = b.project_id
                         JOIN users u ON u.id = b.reporter_id ORDER BY b.id')->fetchAll();
    $violations = $pdo->query('PRAGMA foreign_key_check')->fetchAll();
    if ($violations !== []) {
        throw new RuntimeException('Обнаружены нарушения внешних ключей');
    }
    echo "Внешние ключи включены. Записей дефектов: " . count($rows) . PHP_EOL;
    foreach ($rows as $row) {
        echo json_encode($row, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL;
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'Ошибка проверки: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
