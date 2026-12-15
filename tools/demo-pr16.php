<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || getenv('BUGHUNTER_DEMO') !== '1' || !getenv('BUGHUNTER_DB')) {
    exit("Для демонстрации задайте BUGHUNTER_DEMO=1 и отдельный BUGHUNTER_DB.\n");
}
require dirname(__DIR__) . '/config/database.php';
$pdo = database();
$hash = password_hash('demo-password-16', PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT OR IGNORE INTO users (id,email,name,password_hash,role) VALUES (1,?,?,?,'admin')");
$stmt->execute(['demo@example.test', 'Демо администратор', $hash]);
$stmt = $pdo->prepare("INSERT OR IGNORE INTO users (id,email,name,password_hash,role) VALUES (2,?,?,?,'tester')");
$stmt->execute(['tester@example.test', 'Демо тестировщик', $hash]);
$pdo->exec("INSERT OR IGNORE INTO projects (id,owner_id,name,description) VALUES
    (1,1,'Портал колледжа','Дефекты личного кабинета и каталога.'),
    (2,1,'Мобильное приложение','Проверка интерфейса и входа.')");
