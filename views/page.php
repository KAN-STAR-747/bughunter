<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>BugHunter</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<header><div class="wrap bar">
    <a class="brand" href="/">Bug<span>Hunter</span></a>
    <nav>
    <?php if ($user): ?>
        <a href="/?page=dashboard">Рабочая область</a>
        <a href="/?page=projects">Проекты</a>
        <a href="/?page=bugs">Дефекты</a>
        <form method="post" action="/?page=logout">
            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
            <button class="secondary">Выйти</button>
        </form>
    <?php else: ?>
        <a href="/?page=login">Вход</a>
        <a href="/?page=register">Регистрация</a>
    <?php endif; ?>
    </nav>
</div></header>
<main class="wrap">
    <?php foreach ($errors as $error): ?><p class="error" role="alert"><?= escape($error) ?></p><?php endforeach; ?>
    <?php if ($page === 'login' || $page === 'register'): ?>
        <section class="panel auth">
            <p class="eyebrow">Доступ к системе</p>
            <h1><?= $page === 'login' ? 'Вход в BugHunter' : 'Создать аккаунт' ?></h1>
            <p class="muted">Рабочее пространство для учёта дефектов.</p>
            <form method="post" action="/?page=<?= escape($page) ?>">
                <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                <label>Email<input type="email" name="email" required autocomplete="email" maxlength="254"></label>
                <label>Пароль<input type="password" name="password" required minlength="8" autocomplete="<?= $page === 'login' ? 'current-password' : 'new-password' ?>"></label>
                <button><?= $page === 'login' ? 'Войти' : 'Зарегистрироваться' ?></button>
            </form>
            <p class="muted"><a href="/?page=<?= $page === 'login' ? 'register' : 'login' ?>"><?= $page === 'login' ? 'Создать аккаунт' : 'Уже есть аккаунт? Войти' ?></a></p>
        </section>
    <?php elseif ($page === 'dashboard' && $user): ?>
        <section class="intro">
            <p class="eyebrow">Рабочая область</p>
            <h1>Журнал дефектов</h1>
            <p><a class="button" href="/?page=projects">Управление проектами</a></p>
            <p><a class="button" href="/?page=bugs">Открыть список дефектов</a></p>
            <p class="muted"><?= escape($user['name']) ?> · <?= escape($user['role']) ?></p>
        </section>
        <section class="panel">
            <h2>Карточки дефектов</h2>
            <?php if (!$bugs): ?><p class="muted">Пока нет доступных карточек.</p><?php endif; ?>
            <?php foreach ($bugs as $bug): ?>
                <article class="bug">
                    <p class="eyebrow">#<?= (int) $bug['id'] ?> · <?= escape($bug['project']) ?></p>
                    <h3><a href="/?page=bug-view&amp;id=<?= (int) $bug['id'] ?>"><?= escape($bug['title']) ?></a></h3>
                    <span class="badge"><?= escape($bug['status']) ?></span>
                    <span class="muted"><?= escape($bug['priority']) ?></span>
                    <?php if ($user['role'] === 'admin'): ?>
                        <form method="post" action="/?page=status">
                            <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                            <input type="hidden" name="id" value="<?= (int) $bug['id'] ?>">
                            <label>Статус<select name="status">
                            <?php foreach (['New', 'Assigned', 'In Progress', 'Fixed', 'Closed', 'Reopened'] as $status): ?>
                                <option <?= $status === $bug['status'] ? 'selected' : '' ?>><?= escape($status) ?></option>
                            <?php endforeach; ?>
                            </select></label>
                            <button class="secondary">Сохранить</button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </section>
        <p><a class="button" href="/?page=bug-create">Зарегистрировать дефект</a></p>
        <?php if ($user['role'] === 'admin'): ?>
        <section class="panel">
            <h2>Новый проект</h2>
            <form method="post" action="/?page=project">
                <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                <label>Название<input name="name" required maxlength="150"></label>
                <button>Создать проект</button>
            </form>
        </section>
        <?php endif; ?>
    <?php else: ?>
        <section class="panel"><h1>Страница недоступна</h1><a href="/">На главную</a></section>
    <?php endif; ?>
</main>
<footer class="wrap muted">BugHunter · Учёт дефектов</footer>
</body>
</html>
