<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/auth.php';
require dirname(__DIR__) . '/src/projects.php';
require dirname(__DIR__) . '/src/bugs.php';
require dirname(__DIR__) . '/src/workflow.php';
require dirname(__DIR__) . '/src/analytics.php';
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
try {
    $user = currentUser();
    if (in_array($page, ['bugs','bug-create','bug-view','bug-edit','dashboard','projects',
        'project-new','project-view','project-edit','project-delete','logout'], true) && !$user) {
        go('login');
    }
    if (in_array($page, ['bugs','bug-create','bug-view','bug-edit'], true)) {
        bugPage($page, $user);
        exit;
    }
    if (in_array($page, ['projects','project-new','project-view','project-edit','project-delete'], true)) {
        projectPage($page, $user);
        exit;
    }
    if ($page === 'dashboard') {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            exit;
        }
        $metrics = dashboardMetrics();
        require dirname(__DIR__) . '/views/dashboard.php';
        exit;
    }
    if (!in_array($page, ['register','login','logout'], true)) {
        http_response_code(404);
        $page = 'missing';
    } elseif ($page === 'logout' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        $page = 'missing';
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!validCsrf(input('csrf'))) {
            http_response_code(400);
            $errors[] = 'Форма устарела. Обновите страницу.';
        } elseif ($page === 'register') {
            $errors = registerUser(input('email'), input('password'));
            if (!$errors) { go('login'); }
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
        }
    }
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);
    $page = 'missing';
    $errors[] = 'Не удалось обработать запрос. Проверьте инициализацию базы.';
}
require dirname(__DIR__) . '/views/page.php';
