<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><?= htmlspecialchars($title) ?></h1>
    <a href="/series/create" class="btn btn-success">+ Добавить серию</a>
</div>
<!-- Форма фильтров -->
<div class="card mb-4">
    <div class="card-body">
        <form method="get" action="/series" class="row g-2">
            <div class="col-md-9">
                <label class="form-label small text-muted">Название</label>
                <input type="text" name="name" class="form-control"
                       placeholder="Поиск по названию..."
                       value="<?= htmlspecialchars($filters['name']) ?>">
            </div>
            <div class="col-md-3 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary">Найти</button>
                <a href="/series" class="btn btn-outline-secondary">Сбросить</a>
            </div>
        </form>
    </div>
</div>

<!-- Бейджи активных фильтров -->
<?php if ($activeFilters !== []): ?>
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <span class="text-muted">Фильтры:</span>
        <?php foreach ($activeFilters as $filter): ?>
            <?php
            $params = $filters;
            unset($params[$filter['key']]);
            $query = array_filter($params, function ($v) {
                return $v !== null && $v !== '' && $v !== 0;
            });
            $url = '/series' . ($query === [] ? '' : '?' . http_build_query($query));
            ?>
            <a href="<?= htmlspecialchars($url) ?>" class="badge bg-primary text-decoration-none">
                <?= htmlspecialchars($filter['label']) ?> ✕
            </a>
        <?php endforeach; ?>
        <a href="/series" class="btn btn-sm btn-link">Сбросить всё</a>
    </div>
<?php endif; ?>
<?php if ($series === []): ?>
    <div class="alert alert-info">Пока нет серий.</div>
<?php else: ?>
    <p class="text-muted">Всего серий: <?= $total ?></p>
    <?php
    $sortArrow = function (string $column) use ($sort, $dir): string {
        if ($sort !== $column) {
            return '<i class="bi bi-arrow-down-up text-muted small"></i>';
        }
        return $dir === 'asc'
                ? '<i class="bi bi-arrow-up"></i>'
                : '<i class="bi bi-arrow-down"></i>';
    };
    ?>
    <table class="table table-striped table-hover">
        <thead>
        <tr>
            <th>
                <a href="<?= htmlspecialchars(buildSortUrl('/publishers', 'id', $filters, $sort, $dir, $currentPage)) ?>" class="text-decoration-none text-dark">
                    ID <?= $sortArrow('id') ?>
                </a>
            </th>
            <th>
                <a href="<?= htmlspecialchars(buildSortUrl('/publishers', 'name', $filters, $sort, $dir, $currentPage)) ?>" class="text-decoration-none text-dark">
                    Название <?= $sortArrow('name') ?>
                </a>
            </th>
            <th>
                <a href="<?= htmlspecialchars(buildSortUrl('/publishers', 'created_at', $filters, $sort, $dir, $currentPage)) ?>" class="text-decoration-none text-dark">
                    Дата создания <?= $sortArrow('created_at') ?>
                </a>
            </th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($series as $series): ?>
            <tr>
                <td><?= $series->id() ?></td>
                <td><a href="/series/<?= $series->id() ?>" ><?= htmlspecialchars($series->name()) ?></a></td>
                <td><?= $series->createdAt()->format('d.m.Y H:i') ?></td>
                <td class="text-end">
                    <a href="/series/<?= $series->id() ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                    <a href="/series/<?= $series->id() ?>/edit" class="btn btn-sm btn-secondary"><i class="bi bi-pencil"></i></a>
                    <form action="/series/<?= $series->id() ?>/delete" method="post" class="d-inline" onsubmit="return confirm('Удалить серию?')">
                        <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Пагинация -->
    <?= render('partials/pagination', [
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'baseUrl' => '/series',
            'query' => array_filter($filters, function ($v) {
                return $v !== null && $v !== '' && $v !== 0;
            }),
    ]) ?>
<?php endif; ?>