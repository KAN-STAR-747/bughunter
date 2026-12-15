<?php
declare(strict_types=1);

function canManageBug(array $bug, array $user): bool
{
    return $user['role'] === 'admin' || (int) $bug['reporter_id'] === (int) $user['id'];
}

function bugById(int $id): ?array
{
    $stmt = database()->prepare('SELECT b.*, p.name AS project_name, u.name AS author_name,
        a.name AS assignee_name FROM bugs b JOIN projects p ON p.id = b.project_id
        JOIN users u ON u.id = b.reporter_id LEFT JOIN users a ON a.id = b.assignee_id WHERE b.id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function bugList(array $user): array
{
    $sql = 'SELECT b.id, b.title, b.priority, b.status, b.created_at, b.reporter_id,
        p.name AS project_name, u.name AS author_name FROM bugs b
        JOIN projects p ON p.id = b.project_id JOIN users u ON u.id = b.reporter_id';
    if ($user['role'] === 'admin') {
        return database()->query($sql . ' ORDER BY b.id DESC')->fetchAll();
    }
    $stmt = database()->prepare($sql . ' WHERE b.reporter_id = ? ORDER BY b.id DESC');
    $stmt->execute([$user['id']]);
    return $stmt->fetchAll();
}

function saveBug(?int $id, array $user, array $data): void
{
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
    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (in_array($page, ['bug-view', 'bug-edit'], true)) {
        $bug = $id ? bugById($id) : null;
        if (!$bug) {
            http_response_code(404);
            $errors[] = 'Дефект не найден.';
        } elseif (!canManageBug($bug, $user)) {
            http_response_code(403);
            $errors[] = 'Недостаточно прав.';
        }
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$errors) {
        if (!validCsrf(input('csrf'))) {
            http_response_code(400);
            $errors[] = 'Форма устарела. Обновите страницу.';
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
            if ($assignee !== null) {
                $stmt = $pdo->prepare('SELECT 1 FROM users WHERE id = ?');
                $stmt->execute([$assignee ?: 0]);
                if (!$assignee || !$stmt->fetchColumn()) {
                    $errors[] = 'Исполнитель не найден.';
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
            http_response_code(422);
        } else {
            http_response_code(405);
            $errors[] = 'Метод не поддерживается.';
        }
    }
    if ($page === 'bugs') {
        $bugs = bugList($user);
    }
    if (in_array($page, ['bug-create','bug-edit'], true)) {
        $projects = projectList();
        $assignees = database()->query('SELECT id,name FROM users ORDER BY name')->fetchAll();
        if (!$data && $bug) {
            $data = $bug;
            $data['project'] = $bug['project_id'];
            $data['assignee'] = $bug['assignee_id'] ?? '';
        }
    }
    require dirname(__DIR__) . '/views/bugs.php';
}
