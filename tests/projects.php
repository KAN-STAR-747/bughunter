<?php
declare(strict_types=1);
putenv('BUGHUNTER_DB=:memory:');
require dirname(__DIR__) . '/config/database.php';
require dirname(__DIR__) . '/src/projects.php';

try {
    $pdo = database();
    $pdo->exec((string) file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
    $pdo->exec("INSERT INTO users (id,email,name,password_hash,role) VALUES
        (1,'one@example.test','One','test','tester'),
        (2,'two@example.test','Two','test','tester'),
        (3,'admin@example.test','Admin','test','admin')");
    $check = static function (bool $ok, string $message): void {
        if (!$ok) {
            throw new RuntimeException($message);
        }
    };
    $owner = ['id' => 1, 'role' => 'tester'];
    $other = ['id' => 2, 'role' => 'tester'];
    $admin = ['id' => 3, 'role' => 'admin'];
    projectSave(null, $owner, 'Первый проект', 'Описание');
    $project = projectById(1);
    $check((int) $project['owner_id'] === 1, 'Владелец не сохранён');
    $check(canManageProject($project, $owner) && !canManageProject($project, $other)
        && canManageProject($project, $admin), 'Ошибка прав');
    projectSave(1, $other, 'Чужое изменение', '');
    $check(projectById(1)['name'] === 'Первый проект', 'Чужое изменение разрешено');
    projectSave(1, $admin, 'Обновлённый проект', '');
    $check(projectById(1)['name'] === 'Обновлённый проект', 'Изменение администратора не выполнено');
    $check(!projectDelete(1, $other), 'Чужое удаление разрешено');
    $pdo->exec("INSERT INTO bugs (project_id,reporter_id,title,description,priority)
        VALUES (1,1,'Ошибка','Описание','high')");
    $check(!projectDelete(1, $owner) && !projectDelete(1, $admin), 'Удаление проекта с дефектом разрешено');
    projectSave(null, $owner, 'Пустой проект', '');
    $check(projectDelete(2, $owner), 'Удаление пустого проекта не выполнено');
    echo "Проверки CRUD и прав проектов пройдены." . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
