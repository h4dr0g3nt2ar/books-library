<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><?= htmlspecialchars($title) ?></h1>
    <a href="/translators/create" class="btn btn-success">+ Добавить переводчика</a>
</div>
<!-- Форма фильтров -->
<div class="card mb-4">
    <div class="card-body">
        <form method="get" action="/translators" class="row g-2">
            <div class="col-md-9">
                <label class="form-label small text-muted">Название</label>
                <input type="text" name="name" class="form-control"
                       placeholder="Поиск по названию..."
                       value="<?= htmlspecialchars($filters['name']) ?>">
            </div>
            <div class="col-md-3 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary">Найти</button>
                <a href="/translators" class="btn btn-outline-secondary">Сбросить</a>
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
            $url = '/translators' . ($query === [] ? '' : '?' . http_build_query($query));
            ?>
            <a href="<?= htmlspecialchars($url) ?>" class="badge bg-primary text-decoration-none">
                <?= htmlspecialchars($filter['label']) ?> ✕
            </a>
        <?php endforeach; ?>
        <a href="/translators" class="btn btn-sm btn-link">Сбросить всё</a>
    </div>
<?php endif; ?>
<?php if ($translators === []): ?>
    <div class="alert alert-info">Пока нет переводчиков.</div>
<?php else: ?>
    <p class="text-muted">Всего переводчиков: <?= $total ?></p>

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
        <?php foreach ($translators as $translator): ?>
            <tr>
                <td><?= $translator->id() ?></td>
                <td><a href="/translators/<?= $translator->id() ?>"><?= htmlspecialchars($translator->name()) ?></a></td>
                <td><?= $translator->createdAt()->format('d.m.Y H:i') ?></td>
                <td class="text-end">
                    <a href="/translators/<?= $translator->id() ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                    <a href="/translators/<?= $translator->id() ?>/edit" class="btn btn-sm btn-secondary"><i class="bi bi-pencil"></i></a>
                    <form action="/translators/<?= $translator->id() ?>/delete" method="post" class="d-inline" onsubmit="return confirm('Удалить переводчика?')">
                        <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <?= render('partials/pagination', [
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'baseUrl' => '/translators',
    ]) ?>

<?php endif; ?>