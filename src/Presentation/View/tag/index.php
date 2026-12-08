<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><?= htmlspecialchars($title) ?></h1>
    <a href="/tags/create" class="btn btn-success">+ Добавить тег</a>
</div>
<!-- Форма фильтров -->
<div class="card mb-4">
    <div class="card-body">
        <form method="get" action="/tags" class="row g-2">
            <div class="col-md-9">
                <label class="form-label small text-muted">Название</label>
                <input type="text" name="name" class="form-control"
                       placeholder="Поиск по названию..."
                       value="<?= htmlspecialchars($filters['name']) ?>">
            </div>
            <div class="col-md-3 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary">Найти</button>
                <a href="/tags" class="btn btn-outline-secondary">Сбросить</a>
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
            $url = '/tags' . ($query === [] ? '' : '?' . http_build_query($query));
            ?>
            <a href="<?= htmlspecialchars($url) ?>" class="badge bg-primary text-decoration-none">
                <?= htmlspecialchars($filter['label']) ?> ✕
            </a>
        <?php endforeach; ?>
        <a href="/tags" class="btn btn-sm btn-link">Сбросить всё</a>
    </div>
<?php endif; ?>


<?php if ($tags === []): ?>
    <div class="alert alert-info">Пока нет тегов.</div>
<?php else: ?>
    <p class="text-muted">Всего тегов: <?= $total ?></p>

    <table class="table table-striped table-hover">
        <thead>
        <tr>
            <th>ID</th>
            <th>Название</th>
            <th>Добавлено</th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($tags as $tag): ?>
            <tr>
                <td><?= $tag->id() ?></td>
                <td><a href="/tags/<?= $tag->id() ?>"><?= htmlspecialchars($tag->name()) ?></a></td>
                <td><?= $tag->createdAt()->format('d.m.Y H:i') ?></td>
                <td class="text-end">
                    <a href="/tags/<?= $tag->id() ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                    <a href="/tags/<?= $tag->id() ?>/edit" class="btn btn-sm btn-secondary"><i class="bi bi-pencil"></i></a>
                    <form action="/tags/<?= $tag->id() ?>/delete" method="post" class="d-inline" onsubmit="return confirm('Удалить тег?')">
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
            'baseUrl' => '/tags',
            'query' => array_filter($filters, function ($v) {
                return $v !== null && $v !== '' && $v !== 0;
            }),
    ]) ?>
<?php endif; ?>