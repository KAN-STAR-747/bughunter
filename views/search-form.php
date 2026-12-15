<section class="panel">
    <h2>Поиск и фильтры</h2>
    <form method="get" action="/">
        <input type="hidden" name="page" value="bugs">
        <label>Текст дефекта<input name="q" value="<?= escape($filters['q']) ?>" placeholder="Название, описание или шаги" maxlength="200"></label>
        <?php $labels = ['date'=>'Дата','priority'=>'Приоритет','status'=>'Статус','desc'=>'По убыванию','asc'=>'По возрастанию']; ?>
        <div class="filter-grid">
        <?php foreach (['project' => ['Проект', $projects], 'author' => ['Автор', $people], 'assignee' => ['Исполнитель', $people]] as $key => [$label, $items]): ?>
            <label><?= $label ?><select name="<?= $key ?>"><option value="">Все</option>
            <?php foreach ($items as $item): ?><option value="<?= (int) $item['id'] ?>" <?= $filters[$key] === (string) $item['id'] ? 'selected' : '' ?>><?= escape($item['name']) ?></option><?php endforeach; ?>
            </select></label>
        <?php endforeach; ?>
        <?php foreach (['status' => ['Статус', BUG_STATUSES], 'priority' => ['Приоритет', BUG_PRIORITIES],
            'sort' => ['Сортировка', ['date','priority','status']], 'dir' => ['Направление', ['desc','asc']]] as $key => [$label, $items]): ?>
            <label><?= $label ?><select name="<?= $key ?>">
            <?php if (in_array($key, ['status','priority'], true)): ?><option value="">Все</option><?php endif; ?>
            <?php foreach ($items as $item): ?><option value="<?= escape($item) ?>" <?= $filters[$key] === $item ? 'selected' : '' ?>><?= escape(in_array($key, ['sort','dir'], true) ? $labels[$item] : $item) ?></option><?php endforeach; ?>
            </select></label>
        <?php endforeach; ?>
        </div>
        <button>Найти</button> <a href="/?page=bugs">Сбросить</a>
    </form>
</section>
