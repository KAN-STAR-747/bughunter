<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Проекты · BugHunter</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<header><div class="wrap bar">
    <a class="brand" href="/">Bug<span>Hunter</span></a>
    <nav><a href="/?page=dashboard">Рабочая область</a><a href="/?page=projects">Проекты</a></nav>
</div></header>
<main class="wrap">
    <p class="eyebrow">Управление проектами</p>
    <h1><?= match ($page) {
        'projects' => 'Проекты',
        'project-new' => 'Новый проект',
        'project-edit' => 'Редактирование проекта',
        'project-delete' => 'Удаление проекта',
        default => 'Карточка проекта'
    } ?></h1>
    <?php foreach ($errors as $error): ?><p class="error" role="alert"><?= escape($error) ?></p><?php endforeach; ?>
    <?php if ($page === 'projects'): ?>
        <?php if (canCreateProject($user)): ?><p><a class="button" href="/?page=project-new">Создать проект</a></p><?php endif; ?>
        <?php if (!$projects): ?><section class="panel">Проектов пока нет.</section><?php endif; ?>
        <?php foreach ($projects as $item): ?>
            <article class="panel">
                <h2><a href="/?page=project-view&amp;id=<?= (int) $item['id'] ?>"><?= escape($item['name']) ?></a></h2>
                <p class="muted">Владелец: <?= escape($item['owner_name'] ?? 'Не назначен') ?> · Дефектов: <?= (int) $item['bug_count'] ?></p>
                <p><?= escape($item['description']) ?></p>
            </article>
        <?php endforeach; ?>
    <?php elseif ($page === 'project-view' && $project): ?>
        <section class="panel">
            <h2><?= escape($project['name']) ?></h2>
            <p><?= nl2br(escape($project['description'])) ?></p>
            <p class="muted">Владелец: <?= escape($project['owner_name'] ?? 'Не назначен') ?> · Дефектов: <?= (int) $project['bug_count'] ?></p>
            <?php if (canManageProject($project, $user)): ?>
                <p><a class="button" href="/?page=project-edit&amp;id=<?= (int) $project['id'] ?>">Редактировать</a>
                <a href="/?page=project-delete&amp;id=<?= (int) $project['id'] ?>">Удалить</a></p>
            <?php endif; ?>
        </section>
    <?php elseif (in_array($page, ['project-new', 'project-edit'], true) && !$errors): ?>
        <section class="panel">
            <form method="post">
                <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
                <label>Название<input name="name" required maxlength="150" value="<?= escape($project['name'] ?? '') ?>"></label>
                <label>Описание<textarea name="description" maxlength="2000"><?= escape($project['description'] ?? '') ?></textarea></label>
                <button>Сохранить</button>
            </form>
        </section>
    <?php elseif ($page === 'project-delete' && $project && !$errors): ?>
        <section class="panel">
            <p>Удалить проект «<?= escape($project['name']) ?>»?</p>
            <?php if ((int) $project['bug_count'] > 0): ?>
                <p class="error">Удаление невозможно, у проекта есть дефекты.</p>
            <?php else: ?>
                <form method="post"><input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"><button>Подтвердить удаление</button></form>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <p><a href="/?page=projects">К списку проектов</a></p>
</main>
</body>
</html>
