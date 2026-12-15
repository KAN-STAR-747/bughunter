<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || !getenv('BUGHUNTER_DB')) {
    fwrite(STDERR, "Укажите отдельную демонстрационную базу в BUGHUNTER_DB.\n");
    exit(1);
}
require dirname(__DIR__) . '/config/database.php';
$pdo = database();
if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() !== 0
    || (int)$pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn() !== 0) {
    fwrite(STDERR, "Демонстрационная база должна быть пустой.\n"); exit(1);
}
$pdo->beginTransaction();
try {
    $stmt=$pdo->prepare('INSERT INTO users(id,email,name,password_hash,role) VALUES (1,?,?,?,?)');
    $stmt->execute(['demo@example.test','Тестировщик',password_hash('demo-password-19', PASSWORD_DEFAULT),'tester']);
    $pdo->exec("INSERT INTO projects(id,name,owner_id) VALUES (1,'Core API',1),(2,'Web UI',1),(3,'Mobile Sync',1)");
    $titles=['Ошибка входа','Ошибка оплаты','Ошибка загрузки','Ошибка синхронизации'];
    $statuses=['New','Review','Confirmed','In Progress','Fixed','Closed','Rejected'];
    $priorities=['critical','high','medium','low'];
    $stmt=$pdo->prepare('INSERT INTO bugs(project_id,reporter_id,title,description,steps,priority,status,created_at)
        VALUES (?,1,?,?,?,?,?,?)');
    for ($i=0;$i<32;$i++) {
        $stmt->execute([$i%3+1,$titles[$i%4].' · '.($i+1),'Сбой при обработке запроса',
            'Открыть страницу и повторить действие',$priorities[$i%4],$statuses[$i%7],sprintf('2026-11-%02d 10:00:00',$i%28+1)]);
    }
    $pdo->exec("INSERT INTO comments(bug_id,author_id,body) VALUES (1,1,'Проверено'),(2,1,'В работе')");
    $pdo->commit();
    echo "Демонстрационная база ПР 19 заполнена.\n";
} catch (Throwable $e) { $pdo->rollBack(); throw $e; }
