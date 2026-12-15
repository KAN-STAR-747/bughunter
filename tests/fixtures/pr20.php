<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || !getenv('BUGHUNTER_DB')) {
    exit(1);
}
require dirname(__DIR__, 2) . '/src/auth.php';
$pdo = database();
if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() !== 0
    || (int) $pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn() !== 0
    || (int) $pdo->query('SELECT COUNT(*) FROM bugs')->fetchColumn() !== 0) {
    fwrite(STDERR, "Fixture requires an empty database.\n");
    exit(1);
}
foreach (['tester', 'developer', 'customer', 'admin', 'other'] as $name) {
    $email = $name . '@example.test';
    if (registerUser($email, 'test-password-20')) { exit(1); }
    $role = $name === 'other' ? 'tester' : $name;
    $pdo->prepare('UPDATE users SET role=? WHERE email=?')->execute([$role, $email]);
}
$pdo->exec("INSERT INTO projects(id,owner_id,name) VALUES (1,1,'Core API'),(2,5,'Другой проект'),(3,1,'Пустой проект')");
$stmt = $pdo->prepare('INSERT INTO bugs(id,project_id,reporter_id,assignee_id,title,description,steps,priority,status,created_at)
    VALUES (?,1,1,2,?,?,?,?,?,?)');
for ($i = 1; $i <= 23; $i++) {
    $stmt->execute([$i, "Ошибка входа $i", 'Форма авторизации', 'Нажать кнопку', 'high',
        $i === 1 ? 'New' : 'Review', sprintf('2026-01-%02d 10:00:00', $i)]);
}
$pdo->exec('UPDATE bugs SET reporter_id=2 WHERE id=23');
