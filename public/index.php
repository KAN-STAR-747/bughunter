<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/auth.php';
require dirname(__DIR__) . '/src/projects.php';
require dirname(__DIR__) . '/src/bugs.php';
require dirname(__DIR__) . '/src/workflow.php';
session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
    'path' => '/',
]);
session_start();
header('Content-Type: text/html; charset=UTF-8');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; form-action 'self'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function go(string $page): never
{
    header('Location: /?page=' . $page, true, 303);
    exit;
}
function input(string $key): string
{
    return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
}

$page = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'dashboard';
$errors = [];
$user = null;
$bugs = [];
$projects = [];
try {
    $user = currentUser();
    if (in_array($page, ['bugs', 'bug-create', 'bug-view', 'bug-edit'], true)) {
        if (!$user) {
            go('login');
        }
        bugPage($page, $user);
        exit;
    }
    if (in_array($page, ['projects', 'project-new', 'project-view', 'project-edit', 'project-delete'], true)) {
        if (!$user) {
            go('login');
        }
        projectPage($page, $user);
        exit;
    }
    if (!in_array($page, ['register', 'login', 'dashboard', 'logout', 'project'], true)) {
        http_response_code(404);
        $page = 'missing';
    }
    if (in_array($page, ['dashboard', 'create', 'logout', 'status', 'project'], true) && !$user) {
        go('login');
    }
    if (in_array($page, ['status', 'project'], true) && $user['role'] !== 'admin') {
        http_response_code(403);
        $page = 'missing';
        $errors[] = 'Недостаточно прав.';
    }
    if (in_array($page, ['logout', 'create', 'status', 'project'], true)
        && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        $page = 'missing';
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!validCsrf(input('csrf'))) {
            http_response_code(400);
            $errors[] = 'Форма устарела. Обновите страницу.';
        } elseif ($page === 'register') {
            $errors = registerUser(input('email'), input('password'));
            if (!$errors) {
                go('login');
            }
        } elseif ($page === 'login') {
            $authenticated = authenticate(input('email'), input('password'));
            if ($authenticated) {
                session_regenerate_id(true);
                $_SESSION = ['user_id' => (int) $authenticated['id']];
                go('dashboard');
            }
            $errors[] = 'Неверный email или пароль.';
        } elseif ($page === 'logout') {
            $_SESSION = [];
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $params['path'], '', $params['secure'], true);
            session_destroy();
            go('login');
        } elseif ($page === 'project' && $user['role'] === 'admin') {
            $name = trim(input('name'));
            if ($name === '' || strlen($name) > 450) {
                $errors[] = 'Введите название проекта.';
            } else {
                $stmt = database()->prepare('INSERT INTO projects (name, owner_id) VALUES (?, ?)');
                $stmt->execute([$name, $user['id']]);
                go('dashboard');
            }
        } elseif ($page === 'status' && $user['role'] === 'admin') {
            $id = filter_var(input('id'), FILTER_VALIDATE_INT);
            $status = input('status');
            if (!$id || !in_array($status, ['New', 'Assigned', 'In Progress', 'Fixed', 'Closed', 'Reopened'], true)) {
                $errors[] = 'Некорректный статус или карточка.';
            } else {
                $pdo = database();
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('SELECT status FROM bugs WHERE id = ?');
                $stmt->execute([$id]);
                $old = $stmt->fetchColumn();
                if ($old === false) {
                    $pdo->rollBack();
                    $errors[] = 'Карточка не найдена.';
                } else {
                    $stmt = $pdo->prepare('UPDATE bugs SET status = ? WHERE id = ?');
                    $stmt->execute([$status, $id]);
                    $stmt = $pdo->prepare("INSERT INTO bughistory (bug_id, actor_id, field, old_value, new_value) VALUES (?, ?, 'status', ?, ?)");
                    $stmt->execute([$id, $user['id'], $old, $status]);
                    $pdo->commit();
                    go('dashboard');
                }
            }
        } elseif ($page === 'create' && $user) {
            $title = trim(input('title'));
            $description = trim(input('description'));
            $project = filter_var(input('project'), FILTER_VALIDATE_INT);
            $priority = input('priority');
            if (strlen($title) < 5 || strlen($title) > 200 || $description === ''
                || !in_array($priority, ['low', 'medium', 'high', 'critical'], true)
                || !$project) {
                $errors[] = 'Заполните заголовок, описание, проект и приоритет.';
            } else {
                $pdo = database();
                $stmt = $pdo->prepare('SELECT id FROM projects WHERE id = ?');
                $stmt->execute([$project]);
                if (!$stmt->fetch()) {
                    $errors[] = 'Проект не найден.';
                } else {
                    $pdo->beginTransaction();
                    $stmt = $pdo->prepare('INSERT INTO bugs (project_id, reporter_id, title, description, priority) VALUES (?, ?, ?, ?, ?)');
                    $stmt->execute([$project, $user['id'], $title, $description, $priority]);
                    $id = $pdo->lastInsertId();
                    $stmt = $pdo->prepare("INSERT INTO bughistory (bug_id, actor_id, field, new_value) VALUES (?, ?, 'status', 'New')");
                    $stmt->execute([$id, $user['id']]);
                    $pdo->commit();
                    go('dashboard');
                }
            }
        }
    }
    if ($user && in_array($page, ['dashboard', 'create', 'status', 'project'], true)) {
        $pdo = database();
        $projects = $pdo->query('SELECT id, name FROM projects ORDER BY name')->fetchAll();
        if ($user['role'] === 'admin') {
            $bugs = $pdo->query('SELECT b.id, b.title, b.status, b.priority, p.name AS project FROM bugs b JOIN projects p ON p.id = b.project_id ORDER BY b.id DESC')->fetchAll();
        } else {
            $stmt = $pdo->prepare('SELECT b.id, b.title, b.status, b.priority, p.name AS project FROM bugs b JOIN projects p ON p.id = b.project_id WHERE b.reporter_id = ? ORDER BY b.id DESC');
            $stmt->execute([$user['id']]);
            $bugs = $stmt->fetchAll();
        }
    }
} catch (Throwable $error) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log((string) $error);
    http_response_code(500);
    $errors[] = 'Не удалось обработать запрос. Проверьте инициализацию базы.';
}
if (in_array($page, ['create', 'status', 'project', 'logout'], true)) {
    $page = 'dashboard';
}
require dirname(__DIR__) . '/views/page.php';
