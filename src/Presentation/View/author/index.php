<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><?= htmlspecialchars($title) ?></h1>
    <a href="/authors/create" class="btn btn-success">+ Добавить автора</a>
</div>
<div class="card mb-4">
    <div class="card-body">
        <form method="get" action="/authors" class="row g-2">
            <div class="col-md-4">
                <label class="form-label small text-muted">Имя автора</label>
                <input type="text" name="name" class="form-control"
                       value="<?= htmlspecialchars($filters['name']) ?>"
                       placeholder="Поиск по имени...">
            </div>
            <div class="col-md-4">
                <label class="form-label small text-muted">Страна</label>
                <select name="country_id" class="form-select js-select2">
                    <option value="">Все страны</option>
                    <?php foreach ($allCountries as $country): ?>
                        <option value="<?= $country->id() ?>"
                                <?= $filters['country_id'] === $country->id() ? 'selected' : '' ?>>
                            <?= htmlspecialchars($country->name()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted">Год от</label>
                <input type="number" name="year_from" class="form-control"
                       placeholder="1800"
                       min="1000" max="2100"
                       value="<?= $filters['year_from'] !== null ? $filters['year_from'] : '' ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted">Год до</label>
                <input type="number" name="year_to" class="form-control"
                       placeholder="1900"
                       min="1000" max="2100"
                       value="<?= $filters['year_to'] !== null ? $filters['year_to'] : '' ?>">
            </div>
            <div class="col-md-3 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary">Найти</button>
                <a href="/authors" class="btn btn-outline-secondary">Сбросить</a>
            </div>
        </form>
    </div>
</div>
<?php if ($activeFilters !== []): ?>
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <span class="text-muted">Фильтры:</span>
        <?php foreach ($activeFilters as $filter): ?>
            <?php
            $params = $filters;
            $params[$filter['key']] = null;
            if ($filter['key'] === 'year') {
                unset($params['year_from'], $params['year_to']);
            } else {
                unset($params[$filter['key']]);
            }
            $query = array_filter($params, function ($v) {
                return $v !== null && $v !== '' && $v !== 0;
            });
            $url = '/authors' . ($query === [] ? '' : '?' . http_build_query($query));
            ?>
            <a href="<?= htmlspecialchars($url) ?>" class="badge bg-primary text-decoration-none">
                <?= htmlspecialchars($filter['label']) ?> ✕
            </a>
        <?php endforeach; ?>
        <a href="/authors" class="btn btn-sm btn-link">Сбросить всё</a>
    </div>
<?php endif; ?>
<?php if ($authors === []): ?>
    <div class="alert alert-info">
        Пока нет авторов. <a href="/authors/create">Добавьте первого</a>.
    </div>
<?php else: ?>
    <p class="text-muted">Всего авторов: <?= $total ?></p>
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
    <table class="table table-striped">
        <thead>
        <tr>
            <th>
                <a href="<?= htmlspecialchars(buildSortUrl('/authors', 'id', $filters, $sort, $dir, $currentPage)) ?>" class="text-decoration-none text-dark">
                    ID <?= $sortArrow('id') ?>
                </a>
            </th>
            <th>
                <a href="<?= htmlspecialchars(buildSortUrl('/authors', 'name', $filters, $sort, $dir, $currentPage)) ?>" class="text-decoration-none text-dark">
                    Имя <?= $sortArrow('name') ?>
                </a>
            </th>
            <th>
                <a href="<?= htmlspecialchars(buildSortUrl('/authors', 'birth_year', $filters, $sort, $dir, $currentPage)) ?>" class="text-decoration-none text-dark">
                    Годы жизни <?= $sortArrow('birth_year') ?>
                </a>
            </th>
            <th>
                <a href="<?= htmlspecialchars(buildSortUrl('/authors', 'country', $filters, $sort, $dir, $currentPage)) ?>" class="text-decoration-none text-dark">
                    Страна автора<?= $sortArrow('country') ?>
                </a>
            </th>
            <th>
                <a href="<?= htmlspecialchars(buildSortUrl('/authors', 'created_at', $filters, $sort, $dir, $currentPage)) ?>" class="text-decoration-none text-dark">
                    Дата создания <?= $sortArrow('created_at') ?>
                </a>
            </th>
            <?/*?><th>Дата изменения</th><?*/?>
            <th></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($authors as $author): ?>
            <tr>
                <td><?= $author->id() ?></td>
                <td><a href="/authors/<?= $author->id() ?>"><?= htmlspecialchars($author->name()) ?></a></td>
                <td><?=$author->birthYear()?> - <?=$author->deathYear() !== null ? $author->deathYear() : '...'?></td>
                <td>
                    <?php if ($author->countryId() !== null && isset($countriesById[$author->countryId()])): ?>
                        <?= htmlspecialchars($countriesById[$author->countryId()]->name()) ?>
                    <?php else: ?>
                        —
                    <?php endif; ?>
                </td>
                <td><?=$author->createdAt()->format('d.m.Y H:i:s')?></td>
                <?/*?><td><?=$author->updatedAt()->format('d.m.Y H:i:s')?></td><?*/?>
                <td class="text-end">
                    <a href="/authors/<?= $author->id() ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                    <a href="/authors/<?= $author->id()?>/edit" class="btn btn-sm btn-secondary"><i class="bi bi-pencil"></i></a>
                    <form method="post" action="/authors/<?= $author->id() ?>/delete" class="d-inline" onsubmit="return confirm('Удалить автора?')">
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
            'baseUrl' => '/authors',
            'query' => array_filter($filters, function ($v) {
                return $v !== null && $v !== '' && $v !== 0;
            }),
    ]) ?>
<?php endif; ?>

