<?php
declare(strict_types=1);

function projectById(int $id): ?array
{
    $stmt = database()->prepare('SELECT p.*, u.name AS owner_name,
        (SELECT COUNT(*) FROM bugs b WHERE b.project_id = p.id) AS bug_count
        FROM projects p LEFT JOIN users u ON u.id = p.owner_id WHERE p.id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function canManageProject(array $project, array $user): bool
{
    return $user['role'] === 'admin' || ($user['role'] !== 'customer'
        && $project['owner_id'] !== null && (int) $project['owner_id'] === (int) $user['id']);
}

function canCreateProject(array $user): bool
{
    return in_array($user['role'], ['tester', 'developer', 'admin'], true);
}

function projectList(): array
{
    return database()->query('SELECT p.*, u.name AS owner_name,
        (SELECT COUNT(*) FROM bugs b WHERE b.project_id = p.id) AS bug_count
        FROM projects p LEFT JOIN users u ON u.id = p.owner_id ORDER BY p.id DESC')->fetchAll();
}

function projectSave(?int $id, array $user, string $name, string $description): void
{
    if ($id === null && !canCreateProject($user)) {
        throw new RuntimeException('Недостаточно прав.');
    }
    if ($id === null) {
        $stmt = database()->prepare('INSERT INTO projects (name, description, owner_id) VALUES (?, ?, ?)');
        $stmt->execute([$name, $description, $user['id']]);
    } else {
        $stmt = database()->prepare("UPDATE projects SET name = ?, description = ? WHERE id = ? AND
            ((owner_id = ? AND ? <> 'customer') OR ? = 'admin')");
        $stmt->execute([$name, $description, $id, $user['id'], $user['role'], $user['role']]);
    }
}

function projectDelete(int $id, array $user): bool
{
    $stmt = database()->prepare("DELETE FROM projects WHERE id = ? AND ((owner_id = ? AND ? <> 'customer') OR ? = 'admin')
        AND NOT EXISTS (SELECT 1 FROM bugs WHERE project_id = projects.id)");
    $stmt->execute([$id, $user['id'], $user['role'], $user['role']]);
    return $stmt->rowCount() === 1;
}

function projectPage(string $page, array $user): void
{
    $errors = [];
    $project = null;
    $projects = [];
    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($page === 'project-new' && !canCreateProject($user)) {
        http_response_code(403);
        $errors[] = 'Недостаточно прав.';
    }
    if (in_array($page, ['project-view', 'project-edit', 'project-delete'], true)) {
        $project = $id ? projectById($id) : null;
        if (!$project) {
            http_response_code(404);
            $errors[] = 'Проект не найден.';
        } elseif ($page !== 'project-view' && !canManageProject($project, $user)) {
            http_response_code(403);
            $errors[] = 'Недостаточно прав.';
        }
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$errors) {
        if (!validCsrf(input('csrf'))) {
            http_response_code(400);
            $errors[] = 'Форма устарела. Обновите страницу.';
        } elseif ($page === 'project-delete' && $project) {
            if (projectDelete((int) $id, $user)) {
                go('projects');
            }
            http_response_code(409);
            $errors[] = 'Удаление заблокировано: у проекта есть дефекты.';
        } elseif ($page === 'project-new' || ($page === 'project-edit' && $project)) {
            $name = trim(input('name'));
            $description = trim(input('description'));
            $nameLength = preg_match_all('/./us', $name);
            $descriptionLength = preg_match_all('/./us', $description);
            if ($nameLength === false || $nameLength < 1 || $nameLength > 150
                || $descriptionLength === false || $descriptionLength > 2000) {
                http_response_code(422);
                $errors[] = 'Укажите название до 150 символов и описание до 2000 символов.';
            } else {
                projectSave($page === 'project-new' ? null : (int) $id, $user, $name, $description);
                go('projects');
            }
        } else {
            http_response_code(405);
            $errors[] = 'Метод не поддерживается.';
        }
    }
    if ($page === 'projects') {
        $projects = projectList();
    }
    require dirname(__DIR__) . '/views/projects.php';
}
