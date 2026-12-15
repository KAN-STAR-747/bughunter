<!doctype html>
<html lang="ru"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Аналитика · BugHunter</title><link rel="stylesheet" href="/style.css">
</head><body>
<header><div class="wrap bar">
<a class="brand" href="/">Bug<span>Hunter</span></a>
<nav><a href="/?page=dashboard">Аналитика</a><a href="/?page=projects">Проекты</a><a href="/?page=bugs">Дефекты</a>
<form method="post" action="/?page=logout"><input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"><button class="secondary">Выйти</button></form></nav>
</div></header>
<main class="wrap">
<p class="eyebrow">Рабочая область</p>
<h1>Аналитика дефектов</h1>
<p class="muted"><?= escape($user['name']) ?> · <?= escape($user['role']) ?></p>
<div class="metric-grid">
    <section class="panel"><p class="eyebrow">Всего дефектов</p><strong class="metric"><?= (int) $metrics['summary']['total'] ?></strong></section>
    <section class="panel"><p class="eyebrow">Критических</p><strong class="metric"><?= (int) $metrics['summary']['critical'] ?></strong></section>
    <section class="panel"><p class="eyebrow">Закрыто</p><strong class="metric"><?= (int) $metrics['summary']['closed'] ?></strong></section>
    <section class="panel"><p class="eyebrow">Комментариев на дефект</p><strong class="metric"><?= number_format((float) $metrics['average'], 1, ',', ' ') ?></strong></section>
</div>
<div class="chart-grid">
<?php foreach (['statuses' => ['По статусам','status'], 'priorities' => ['По приоритетам','priority']] as $key => [$label,$field]): ?>
<section class="panel"><h2><?= $label ?></h2>
<?php if (!$metrics[$key]): ?><p class="muted">Данных пока нет.</p><?php endif; ?>
<?php foreach ($metrics[$key] as $row): ?>
<div class="chart-row"><span><?= escape($row[$field]) ?></span><strong><?= (int) $row['cnt'] ?></strong></div>
<progress max="<?= max(1, (int) $metrics['summary']['total']) ?>" value="<?= (int) $row['cnt'] ?>"></progress>
<?php endforeach; ?>
</section>
<?php endforeach; ?>
</div>
<section class="panel"><h2>По проектам</h2>
<div class="table-wrap"><table><thead><tr><th>Проект</th><th>Всего</th><th>New</th><th>In Progress</th><th>Fixed</th><th>Closed</th></tr></thead>
<tbody><?php foreach ($metrics['projects'] as $project): ?>
<tr><td><a href="<?= escape(searchUrl(searchFilters([]), ['project' => $project['id']])) ?>"><?= escape($project['name']) ?></a></td>
<?php foreach (['total','new_count','progress_count','fixed_count','closed_count'] as $key): ?><td><?= (int) $project[$key] ?></td><?php endforeach; ?></tr>
<?php endforeach; ?></tbody></table></div>
</section>
<p><a class="button" href="/?page=bugs">Открыть список дефектов</a></p>
</main></body></html>
