<!doctype html>
<html lang="ru"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Дефекты · BugHunter</title><link rel="stylesheet" href="/style.css">
</head><body>
<header><div class="wrap bar"><a class="brand" href="/">Bug<span>Hunter</span></a>
<nav><a href="/?page=dashboard">Рабочая область</a><a href="/?page=projects">Проекты</a><a href="/?page=bugs">Дефекты</a></nav>
</div></header>
<main class="wrap">
<p class="eyebrow">Журнал дефектов</p>
<h1><?= match ($page) {
    'bugs' => 'Список дефектов', 'bug-create' => 'Регистрация дефекта',
    'bug-edit' => 'Редактирование дефекта', default => 'Карточка дефекта'
} ?></h1>
<?php foreach ($errors as $error): ?><p class="error" role="alert"><?= escape($error) ?></p><?php endforeach; ?>
<?php if ($page === 'bugs'): ?>
    <p><a class="button" href="/?page=bug-create">Зарегистрировать дефект</a></p>
    <?php if (!$bugs): ?><section class="panel">Дефектов пока нет.</section><?php endif; ?>
    <?php foreach ($bugs as $item): ?>
    <article class="panel">
        <p class="eyebrow">#<?= (int) $item['id'] ?> · <?= escape($item['project_name']) ?></p>
        <h2><a href="/?page=bug-view&amp;id=<?= (int) $item['id'] ?>"><?= escape($item['title']) ?></a></h2>
        <p class="muted">Автор: <?= escape($item['author_name']) ?> · <?= escape($item['created_at']) ?></p>
        <span class="badge"><?= escape($item['priority']) ?></span> <span class="badge"><?= escape($item['status']) ?></span>
    </article>
    <?php endforeach; ?>
<?php elseif ($page === 'bug-view' && $bug && !$errors): ?>
    <article class="panel">
        <h2><?= escape($bug['title']) ?></h2>
        <p class="muted">Проект: <?= escape($bug['project_name']) ?> · Автор: <?= escape($bug['author_name']) ?></p>
        <p class="muted">Создан: <?= escape($bug['created_at']) ?> · Исполнитель: <?= escape($bug['assignee_name'] ?? 'Не назначен') ?></p>
        <span class="badge"><?= escape($bug['priority']) ?></span> <span class="badge"><?= escape($bug['status']) ?></span>
        <?php foreach (['description'=>'Описание','steps'=>'Шаги воспроизведения','expected_result'=>'Ожидаемый результат','actual_result'=>'Фактический результат'] as $key=>$label): ?>
            <h3><?= $label ?></h3><p><?= nl2br(escape($bug[$key] ?: 'Не указано')) ?></p>
        <?php endforeach; ?>
        <a class="button" href="/?page=bug-edit&amp;id=<?= (int) $bug['id'] ?>">Редактировать</a>
    </article>
<?php elseif (in_array($page, ['bug-create','bug-edit'], true) && (!$errors || $page === 'bug-create' || $bug && canManageBug($bug, $user))): ?>
    <section class="panel"><form method="post">
        <input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>">
        <label>Проект<select name="project" required><option value="">Выберите проект</option>
        <?php foreach ($projects as $project): ?><option value="<?= (int) $project['id'] ?>" <?= (int) ($data['project'] ?? 0) === (int) $project['id'] ? 'selected' : '' ?>><?= escape($project['name']) ?></option><?php endforeach; ?>
        </select></label>
        <label>Название<input name="title" required maxlength="200" value="<?= escape($data['title'] ?? '') ?>"></label>
        <?php foreach (['description'=>['Описание',5000],'steps'=>['Шаги воспроизведения',5000],'expected_result'=>['Ожидаемый результат',2000],'actual_result'=>['Фактический результат',2000]] as $key=>[$label,$limit]): ?>
            <label><?= $label ?><textarea name="<?= $key ?>" required maxlength="<?= $limit ?>"><?= escape($data[$key] ?? '') ?></textarea></label>
        <?php endforeach; ?>
        <label>Приоритет<select name="priority" required>
        <?php foreach (['critical'=>'Critical','high'=>'High','medium'=>'Medium','low'=>'Low'] as $key=>$label): ?>
            <option value="<?= $key ?>" <?= ($data['priority'] ?? 'medium') === $key ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?></select></label>
        <label>Исполнитель<select name="assignee"><option value="">Не назначен</option>
        <?php foreach ($assignees as $person): ?><option value="<?= (int) $person['id'] ?>" <?= (int) ($data['assignee'] ?? 0) === (int) $person['id'] ? 'selected' : '' ?>><?= escape($person['name']) ?></option><?php endforeach; ?>
        </select></label>
        <button>Сохранить</button>
    </form></section>
<?php endif; ?>
<p><a href="/?page=bugs">К списку дефектов</a></p>
</main></body></html>
