<?php
declare(strict_types=1);
putenv('BUGHUNTER_DB=:memory:');
require dirname(__DIR__) . '/config/database.php';
require dirname(__DIR__) . '/src/analytics.php';
try {
    $pdo = database();
    $pdo->exec((string) file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
    $pdo->exec("INSERT INTO users(id,email,name,password_hash,role) VALUES (1,'t@test','Тестировщик','x','tester')");
    $pdo->exec("INSERT INTO projects(id,name) VALUES (1,'Core'),(2,'Web'),(3,'Пустой')");
    $insert = $pdo->prepare('INSERT INTO bugs(project_id,reporter_id,title,description,steps,priority,status,created_at)
        VALUES (?,1,?,?,?,?,?,?)');
    $insert->execute([1,'Ошибка входа','Форма авторизации','Нажать кнопку','critical','New','2026-01-01']);
    $insert->execute([2,'Ошибка оплаты','Сбой платежа','Повторить оплату','high','Closed','2026-01-02']);
    for ($i=3; $i<=23; $i++) {
        $insert->execute([1,"Дефект $i",'Описание','Шаги','medium','Review',sprintf('2026-02-%02d',$i)]);
    }
    $pdo->exec("INSERT INTO comments(bug_id,author_id,body) VALUES (1,1,'Текст'),(1,1,'Ещё')");
    $check = static function (bool $ok, string $label): void {
        if (!$ok) { throw new RuntimeException($label); }
        echo "[OK] $label" . PHP_EOL;
    };
    $search = static fn(array $q): array => searchBugs(searchFilters($q));
    $check($search(['q'=>'Ошибка входа'])['total'] === 1, '1 Точное название');
    $check($search(['q'=>'ОШИБКА'])['total'] === 2, '2 Часть названия без учёта регистра');
    $check($search(['q'=>'авторизации'])['total'] === 1, '3 Поиск по описанию');
    $check($search(['q'=>'Нажать кнопку'])['total'] === 1 && $search(['q'=>'нет такого'])['total'] === 0, '4 Шаги и пустая выдача');
    $check($search(['status'=>'Closed'])['total'] === 1, '5 Фильтр статуса');
    $check($search(['priority'=>'critical'])['total'] === 1, '6 Фильтр приоритета');
    $check($search(['project'=>'1','status'=>'New','priority'=>'critical','author'=>'1'])['total'] === 1
        && $search(['project'=>'2','status'=>'New'])['total'] === 0, '7 Комбинация фильтров');
    $check($search(['sort'=>'date','dir'=>'asc'])['rows'][0]['title'] === 'Ошибка входа'
        && $search(['sort'=>'priority','dir'=>'desc'])['rows'][0]['priority'] === 'critical'
        && $search(['sort'=>'status','dir'=>'asc'])['rows'][0]['status'] === 'Closed', '8 Сортировка');
    $first=$search([]); $second=$search(['p'=>'2']); $last=$search(['p'=>'999']);
    $check(count($first['rows']) === 10 && count($second['rows']) === 10 && $last['page'] === 3
        && count($last['rows']) === 3 && $first['rows'][0]['id'] !== $second['rows'][0]['id'], '9 Пагинация');
    $m=dashboardMetrics();
    $check((int)$m['summary']['total'] === 23 && (int)$m['summary']['closed'] === 1
        && (int)$m['projects'][0]['total'] === 22 && abs((float)$m['average']-2/23)<0.00001
        && count($m['statuses']) === 3 && count($m['priorities']) === 3, '10 Метрики Dashboard');
    $invalid=0;
    foreach ([['q'=>['x']],['sort'=>'date DESC'],['status'=>'oops'],['p'=>'-1'],['project'=>'0'],['dir'=>'DROP']] as $q) {
        try { searchFilters($q); } catch (InvalidArgumentException $expected) { $invalid++; }
    }
    $check($invalid === 6, '11 Некорректные GET-параметры');
    $check($search(['q'=>"' OR 1=1 --"])['total'] === 0 && $search(['q'=>'<script>'])['total'] === 0
        && htmlspecialchars('<script>', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') === '&lt;script&gt;'
        && $search(['q'=>'%'])['total'] === 0, '12 SQLi, XSS и спецсимволы LIKE');
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
