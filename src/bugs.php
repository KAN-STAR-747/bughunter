<?php
declare(strict_types=1);

function canManageBug(array $bug, array $user): bool
{
    return $user['role'] === 'admin' || ($user['role'] !== 'customer' && (int) $bug['reporter_id'] === (int) $user['id']);
}

function canCreateBug(array $user): bool
{
    return in_array($user['role'], ['tester', 'admin'], true);
}

function canAssignBug(array $user): bool
{
    return in_array($user['role'], ['tester', 'admin'], true);
}

function bugById(int $id): ?array
{
    $stmt = database()->prepare('SELECT b.*, p.name AS project_name, u.name AS author_name,
        a.name AS assignee_name FROM bugs b JOIN projects p ON p.id = b.project_id
        JOIN users u ON u.id = b.reporter_id LEFT JOIN users a ON a.id = b.assignee_id WHERE b.id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function saveBug(?int $id, array $user, array $data): void
{
    if ($id === null && !canCreateBug($user)) {
        throw new RuntimeException('Недостаточно прав.');
    }
    $pdo = database();
    $pdo->beginTransaction();
    try {
        $values = [$data['project'], $data['title'], $data['description'], $data['steps'],
            $data['expected_result'], $data['actual_result'], $data['priority'], $data['assignee']];
        if ($id === null) {
            $stmt = $pdo->prepare('INSERT INTO bugs (project_id,title,description,steps,expected_result,
                actual_result,priority,assignee_id,reporter_id) VALUES (?,?,?,?,?,?,?,?,?)');
            $stmt->execute([...$values, $user['id']]);
            $id = (int) $pdo->lastInsertId();
        } else {
            $stmt = $pdo->prepare("UPDATE bugs SET project_id=?,title=?,description=?,steps=?,
                expected_result=?,actual_result=?,priority=?,assignee_id=? WHERE id=? AND (reporter_id=? OR ?='admin')");
            $stmt->execute([...$values, $id, $user['id'], $user['role']]);
            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('Недостаточно прав.');
            }
        }
        $stmt = $pdo->prepare("INSERT INTO bughistory (bug_id,actor_id,field,new_value) VALUES (?,?,'card',?)");
        $stmt->execute([$id, $user['id'], 'saved']);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function bugPage(string $page, array $user): void
{
    $errors = [];
    $bug = null;
    $bugs = [];
    $projects = [];
    $assignees = [];
    $data = [];
    $comments = [];
    $history = [];
    $nextStatuses = [];
    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($page === 'bug-create' && !canCreateBug($user)) {
        http_response_code(403);
        $errors[] = 'Недостаточно прав.';
    }
    if (in_array($page, ['bug-view', 'bug-edit'], true)) {
        $bug = $id ? bugById($id) : null;
        if (!$bug) {
            http_response_code(404);
            $errors[] = 'Дефект не найден.';
        } elseif ($page === 'bug-edit' && !canManageBug($bug, $user)) {
            http_response_code(403);
            $errors[] = 'Недостаточно прав.';
        }
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$errors) {
        if (!validCsrf(input('csrf'))) {
            http_response_code(400);
            $errors[] = 'Форма устарела. Обновите страницу.';
        } elseif ($page === 'bug-view' && $bug) {
            $operation = input('operation');
            if ($operation === 'comment') {
                $body = trim(input('body'));
                $length = preg_match_all('/./us', $body);
                if ($length === false || $length < 1 || $length > 2000) {
                    http_response_code(422);
                    $errors[] = 'Введите комментарий до 2000 символов.';
                } else {
                    addBugComment((int) $id, $user, $body);
                    header('Location: /?page=bug-view&id=' . (int) $id, true, 303);
                    exit;
                }
            } elseif ($operation === 'status') {
                if (changeBugStatus((int) $id, $user, input('status'))) {
                    header('Location: /?page=bug-view&id=' . (int) $id, true, 303);
                    exit;
                }
                http_response_code(403);
                $errors[] = 'Переход статуса недоступен для этой роли или состояния.';
            } else {
                http_response_code(400);
                $errors[] = 'Неизвестное действие.';
            }
        } elseif (in_array($page, ['bug-create', 'bug-edit'], true)) {
            foreach (['title','description','steps','expected_result','actual_result','priority','project','assignee'] as $key) {
                $data[$key] = trim(input($key));
            }
            $project = filter_var($data['project'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $assignee = $data['assignee'] === '' ? null : filter_var($data['assignee'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $pdo = database();
            $stmt = $pdo->prepare('SELECT 1 FROM projects WHERE id = ?');
            $stmt->execute([$project ?: 0]);
            if (!$project || !$stmt->fetchColumn()) {
                $errors[] = 'Выберите существующий проект.';
            }
            if (!canAssignBug($user)) {
                $currentAssignee = $bug['assignee_id'] ?? null;
                if ($data['assignee'] !== '' && (string) $currentAssignee !== $data['assignee']) {
                    http_response_code(403);
                    $errors[] = 'Недостаточно прав для назначения исполнителя.';
                }
                $assignee = $currentAssignee;
            } elseif ($assignee !== null) {
                $stmt = $pdo->prepare("SELECT 1 FROM users WHERE id = ? AND role = 'developer'");
                $stmt->execute([$assignee ?: 0]);
                if (!$assignee || !$stmt->fetchColumn()) {
                    $errors[] = 'Выберите существующего разработчика.';
                }
            }
            foreach (['title' => 200, 'description' => 5000, 'steps' => 5000, 'expected_result' => 2000, 'actual_result' => 2000] as $key => $limit) {
                $length = preg_match_all('/./us', $data[$key]);
                if ($length === false || $length < 1 || $length > $limit) {
                    $errors[] = 'Заполните все поля карточки в пределах допустимой длины.';
                    break;
                }
            }
            if (!in_array($data['priority'], ['critical','high','medium','low'], true)) {
                $errors[] = 'Выберите приоритет.';
            }
            if (!$errors) {
                $data['project'] = $project;
                $data['assignee'] = $assignee;
                saveBug($page === 'bug-edit' ? (int) $id : null, $user, $data);
                go('bugs');
            }
            if (http_response_code() !== 403) { http_response_code(422); }
        } else {
            http_response_code(405);
            $errors[] = 'Метод не поддерживается.';
        }
    }
    if ($page === 'bugs') {
        try {
            $filters = searchFilters($_GET);
        } catch (InvalidArgumentException $error) {
            http_response_code(400);
            $errors[] = $error->getMessage();
            $filters = searchFilters([]);
        }
        $result = searchBugs($filters);
        $bugs = $result['rows'];
        $projects = database()->query('SELECT id,name FROM projects ORDER BY name')->fetchAll();
        $people = database()->query('SELECT id,name FROM users ORDER BY name')->fetchAll();
    }
    if ($page === 'bug-view' && $bug) {
        [$comments, $history] = bugDiscussion((int) $id);
        $nextStatuses = allowedBugStatuses($bug, $user);
    }
    if (in_array($page, ['bug-create','bug-edit'], true)) {
        $projects = projectList();
        $assignees = database()->query("SELECT id,name FROM users WHERE role='developer' ORDER BY name")->fetchAll();
        if (!$data && $bug) {
            $data = $bug;
            $data['project'] = $bug['project_id'];
            $data['assignee'] = $bug['assignee_id'] ?? '';
        }
    }
    require dirname(__DIR__) . '/views/bugs.php';
}
