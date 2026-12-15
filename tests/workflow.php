<?php
declare(strict_types=1);
putenv('BUGHUNTER_DB=:memory:');
require dirname(__DIR__) . '/config/database.php';
require dirname(__DIR__) . '/src/workflow.php';
try {
    $pdo = database();
    $pdo->exec((string) file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
    $pdo->exec("INSERT INTO users (id,email,name,password_hash,role) VALUES
        (1,'t@example.test','Tester','x','tester'),(2,'d@example.test','Developer','x','developer'),
        (3,'a@example.test','Admin','x','admin'),(4,'c@example.test','Customer','x','customer')");
    $pdo->exec("INSERT INTO projects (id,owner_id,name) VALUES (1,1,'Project')");
    $pdo->exec("INSERT INTO bugs (id,project_id,reporter_id,assignee_id,title,description,priority) VALUES (1,1,1,2,'Bug','Details','high')");
    $t=['id'=>1,'role'=>'tester']; $d=['id'=>2,'role'=>'developer'];
    $a=['id'=>3,'role'=>'admin']; $c=['id'=>4,'role'=>'customer'];
    $check = static function (bool $ok, string $label): void {
        if (!$ok) { throw new RuntimeException($label); }
        echo "[OK] $label" . PHP_EOL;
    };
    $check(allowedStatuses('New','tester') === ['Review'], '1 New: тестировщик видит Review');
    $check(!changeBugStatus(1,$c,'Review'), '2 Заказчик не меняет статус');
    $check(!changeBugStatus(1,$d,'Review'), '3 Разработчик не переводит New');
    $check(changeBugStatus(1,$t,'Review'), '4 New → Review');
    $check(!changeBugStatus(1,$t,'Closed'), '5 Недопустимый переход отклонён');
    $check(changeBugStatus(1,$t,'Confirmed'), '6 Review → Confirmed');
    $check(changeBugStatus(1,$d,'In Progress'), '7 Confirmed → In Progress');
    $check(changeBugStatus(1,$d,'Fixed'), '8 In Progress → Fixed');
    $check(changeBugStatus(1,$t,'In Progress'), '9 Fixed → In Progress');
    $check(changeBugStatus(1,$a,'Fixed') && changeBugStatus(1,$a,'Closed'), '10 Администратор выполняет допустимые переходы');
    addBugComment(1,$c,'<script>alert(1)</script>');
    $check(count(bugDiscussion(1)[0]) === 1 && count(bugDiscussion(1)[1]) === 7, '11 Комментарий и история сохранены');
    $pdo->exec("UPDATE bugs SET status='Review' WHERE id=1");
    $pdo->exec("CREATE TRIGGER fail_history BEFORE INSERT ON bug_history BEGIN SELECT RAISE(FAIL,'test'); END");
    try { changeBugStatus(1,$t,'Rejected'); } catch (PDOException $expected) {}
    $check($pdo->query('SELECT status FROM bugs WHERE id=1')->fetchColumn() === 'Review', '12 Ошибка истории откатывает статус');
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
