<?php
declare(strict_types=1);

const BUG_STATUSES = ['New','Review','Confirmed','Rejected','In Progress','Fixed','Closed'];
const BUG_PRIORITIES = ['critical','high','medium','low'];
const BUG_PAGE_SIZE = 10;

/** Validate URL parameters before constructing any SQL. */
function searchFilters(array $query): array
{
    $get = static function (string $key, string $default = '') use ($query): string {
        if (!array_key_exists($key, $query)) { return $default; }
        if (!is_string($query[$key])) { throw new InvalidArgumentException('Некорректные параметры поиска.'); }
        return trim($query[$key]);
    };
    $f = ['q' => $get('q'), 'status' => $get('status'), 'priority' => $get('priority'),
        'sort' => $get('sort', 'date'), 'dir' => $get('dir', 'desc')];
    if (strlen($f['q']) > 800 || !in_array($f['status'], ['', ...BUG_STATUSES], true)
        || !in_array($f['priority'], ['', ...BUG_PRIORITIES], true)
        || !in_array($f['sort'], ['date','priority','status'], true)
        || !in_array($f['dir'], ['asc','desc'], true)) {
        throw new InvalidArgumentException('Некорректные параметры поиска.');
    }
    foreach (['project','author','assignee'] as $key) {
        $value = $get($key);
        if ($value !== '' && !preg_match('/^[1-9][0-9]{0,8}$/D', $value)) {
            throw new InvalidArgumentException('Некорректный идентификатор фильтра.');
        }
        $f[$key] = $value;
    }
    $page = $get('p', '1');
    if (!preg_match('/^[1-9][0-9]{0,6}$/D', $page)) {
        throw new InvalidArgumentException('Некорректный номер страницы.');
    }
    $f['p'] = (int) $page;
    return $f;
}

function searchBugs(array $f): array
{
    $pdo = database();
    // SQLite's built-in LIKE only folds ASCII. Fold both operands for Cyrillic search.
    $pdo->sqliteCreateFunction('unicode_fold', static fn($s) => mb_strtolower((string) $s, 'UTF-8'), 1);
    $where = [];
    $params = [];
    if ($f['q'] !== '') {
        $where[] = "(unicode_fold(b.title) LIKE :q ESCAPE '!' OR unicode_fold(b.description) LIKE :q ESCAPE '!' OR unicode_fold(b.steps) LIKE :q ESCAPE '!')";
        $params[':q'] = '%' . strtr(mb_strtolower($f['q'], 'UTF-8'), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    }
    foreach (['project' => 'project_id', 'author' => 'reporter_id', 'assignee' => 'assignee_id',
              'status' => 'status', 'priority' => 'priority'] as $key => $column) {
        if ($f[$key] !== '') {
            $where[] = "b.$column = :$key";
            $params[":$key"] = $f[$key];
        }
    }
    $condition = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $count = $pdo->prepare('SELECT COUNT(*) FROM bugs b' . $condition);
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $pages = max(1, (int) ceil($total / BUG_PAGE_SIZE));
    $page = min($f['p'], $pages);
    $columns = ['date' => 'b.created_at', 'priority' => "CASE b.priority WHEN 'critical' THEN 4 WHEN 'high' THEN 3 WHEN 'medium' THEN 2 ELSE 1 END", 'status' => 'b.status'];
    $column = $columns[$f['sort']];
    $direction = $f['dir'] === 'asc' ? 'ASC' : 'DESC';
    $stmt = $pdo->prepare("SELECT b.id,b.title,b.priority,b.status,b.created_at,b.reporter_id,
        p.name AS project_name,u.name AS author_name FROM bugs b
        JOIN projects p ON p.id=b.project_id JOIN users u ON u.id=b.reporter_id"
        . $condition . " ORDER BY $column $direction, b.id $direction LIMIT :lim OFFSET :off");
    foreach ($params as $key => $value) { $stmt->bindValue($key, $value, PDO::PARAM_STR); }
    $stmt->bindValue(':lim', BUG_PAGE_SIZE, PDO::PARAM_INT);
    $stmt->bindValue(':off', ($page - 1) * BUG_PAGE_SIZE, PDO::PARAM_INT);
    $stmt->execute();
    return ['rows' => $stmt->fetchAll(), 'total' => $total, 'pages' => $pages, 'page' => $page];
}

function dashboardMetrics(): array
{
    $pdo = database();
    $summary = $pdo->query("SELECT COUNT(*) AS total,
        COALESCE(SUM(CASE WHEN status='Closed' THEN 1 ELSE 0 END),0) AS closed,
        COALESCE(SUM(CASE WHEN priority='critical' THEN 1 ELSE 0 END),0) AS critical FROM bugs")->fetch();
    $statuses = $pdo->query('SELECT status,COUNT(*) AS cnt FROM bugs GROUP BY status ORDER BY cnt DESC,status')->fetchAll();
    $priorities = $pdo->query('SELECT priority,COUNT(*) AS cnt FROM bugs GROUP BY priority ORDER BY cnt DESC,priority')->fetchAll();
    $projects = $pdo->query("SELECT p.id,p.name,COUNT(b.id) AS total,
        SUM(CASE WHEN b.status='New' THEN 1 ELSE 0 END) AS new_count,
        SUM(CASE WHEN b.status='In Progress' THEN 1 ELSE 0 END) AS progress_count,
        SUM(CASE WHEN b.status='Fixed' THEN 1 ELSE 0 END) AS fixed_count,
        SUM(CASE WHEN b.status='Closed' THEN 1 ELSE 0 END) AS closed_count
        FROM projects p LEFT JOIN bugs b ON b.project_id=p.id
        GROUP BY p.id,p.name ORDER BY total DESC,p.name")->fetchAll();
    $average = $pdo->query('SELECT AVG(c_cnt) FROM (SELECT b.id,COUNT(c.id) AS c_cnt
        FROM bugs b LEFT JOIN comments c ON c.bug_id=b.id GROUP BY b.id)')->fetchColumn();
    return compact('summary','statuses','priorities','projects','average');
}

function searchUrl(array $filters, array $changes = []): string
{
    return '/?' . http_build_query(['page' => 'bugs', ...$filters, ...$changes], '', '&', PHP_QUERY_RFC3986);
}
