
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><?= htmlspecialchars($title) ?></h1>
    <a href="/books/create" class="btn btn-success">+ Добавить книгу</a>
</div>

<!-- Форма фильтров -->
<div class="card mb-4">
    <div class="card-body">

        <?php if ($activeFilters !== []): ?>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <span class="text-muted">Фильтры:</span>
                <?php foreach ($activeFilters as $filter): ?>
                    <a href="<?= htmlspecialchars(buildFilterUrl($filters, [$filter['key'] => null])) ?>"
                       class="badge bg-primary text-decoration-none">
                        <?= htmlspecialchars($filter['label']) ?> ✕
                    </a>
                <?php endforeach; ?>
                <a href="/books" class="btn btn-sm btn-link">Сбросить всё</a>
            </div>
        <?php endif; ?>

        <form method="get" action="/books" class="row g-2">
            <div class="col-md-4">
                <label class="form-label small text-muted">Название</label>
                <input type="text" name="title" class="form-control<?= $isActive('title') ? ' border-success' : '' ?>"
                       value="<?= htmlspecialchars($filters['title']) ?>"
                       placeholder="Поиск по названию...">
            </div>
            <div class="col-md-4">
                <label class="form-label small text-muted">Автор</label>
                <select name="author_id" class="form-select js-select2<?= $isActive('author_id') ? ' border-success' : '' ?>">
                    <option value="">Все авторы</option>
                    <?php foreach ($allAuthors as $author): ?>
                        <option value="<?= $author->id() ?>" <?= $filters['author_id'] === $author->id() ? 'selected' : '' ?>>
                            <?= htmlspecialchars($author->name()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small text-muted">Страна автора</label>
                <select name="author_country_id" class="form-select js-select2 <?= in_array('author_country_id', $activeKeys, true) ? 'border-success' : '' ?>">
                    <option value="">Все страны авторов</option>
                    <?php foreach ($allCountries as $country): ?>
                        <option value="<?= $country->id() ?>"
                            <?= $filters['author_country_id'] === $country->id() ? 'selected' : '' ?>>
                            <?= htmlspecialchars($country->name()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small text-muted">Издательство</label>
                <select name="publisher_id" class="form-select js-select2<?= $isActive('publisher_id') ? ' border-success' : '' ?>">
                    <option value="">Все издательства</option>
                    <?php foreach ($allPublishers as $publisher): ?>
                        <option value="<?= $publisher->id() ?>" <?= $filters['publisher_id'] === $publisher->id() ? 'selected' : '' ?>>
                            <?= htmlspecialchars($publisher->name()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small text-muted">Серия</label>
                <select name="series_id" class="form-select js-select2<?= $isActive('series_id') ? ' border-success' : '' ?>">
                    <option value="">Все серии</option>
                    <?php foreach ($allSeries as $seriesItem): ?>
                        <option value="<?= $seriesItem->id() ?>" <?= $filters['series_id'] === $seriesItem->id() ? 'selected' : '' ?>>
                            <?= htmlspecialchars($seriesItem->name()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small text-muted">Тег</label>
                <select name="tag_id" class="form-select js-select2<?= $isActive('tag_id') ? ' border-success' : '' ?>">
                    <option value="">Все теги</option>
                    <?php foreach ($allTags as $tag): ?>
                        <option value="<?= $tag->id() ?>" <?= $filters['tag_id'] === $tag->id() ? 'selected' : '' ?>>
                            <?= htmlspecialchars($tag->name()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small text-muted">Страна издания</label>
                <select name="country_id" class="form-select<?= $isActive('country_id') ? ' border-success' : '' ?>">
                    <option value="">Все страны</option>
                    <?php foreach ($allCountries as $country): ?>
                        <option value="<?= $country->id() ?>" <?= $filters['country_id'] === $country->id() ? 'selected' : '' ?>>
                            <?= htmlspecialchars($country->name()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted">Год от</label>
                <input type="number" name="year_from" class="form-control<?= $isActive('year_from') ? ' border-success' : '' ?>" min="1000" max="2100"
                       value="<?= $filters['year_from'] ?? '' ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted">Год до</label>
                <input type="number" name="year_to" class="form-control<?= $isActive('year_to') ? ' border-success' : '' ?>" min="1000" max="2100"
                       value="<?= $filters['year_to'] ?? '' ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted">Переплёт</label>
                <select name="binding" class="form-select<?= $isActive('binding') ? ' border-success' : '' ?>">
                    <option value="">Все</option>
                    <option value="hardcover" <?= $filters['binding'] === 'hardcover' ? 'selected' : '' ?>>Твёрдый</option>
                    <option value="paperback" <?= $filters['binding'] === 'paperback' ? 'selected' : '' ?>>Мягкий</option>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2">Найти</button>
                <a href="/books" class="btn btn-outline-secondary">Сбросить</a>
            </div>
        </form>
    </div>
</div>

<!-- Результаты -->
<?php if ($books === []): ?>
    <div class="alert alert-info">
        По вашему запросу ничего не найдено. <a href="/books">Сбросить фильтры</a>.
    </div>
<?php else: ?>
    <p class="text-muted">Найдено книг: <?= $total ?></p>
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
        <colgroup>
            <col style="width: 60px;">    <!-- ID -->
            <col>                          <!-- Название -->
            <col style="width: 80px;">    <!-- Издательство -->
            <col style="width: 80px;">    <!-- Год -->
            <col style="width: 250px;">   <!-- Авторы -->
            <col style="width: 140px;">   <!-- Дата создания -->
            <col style="width: 140px;">   <!-- Кнопки -->
        </colgroup>
        <thead>
        <thead>
        <tr>
            <th>
                <a href="<?= htmlspecialchars(buildSortUrl('/books', 'id', $filters, $sort, $dir, $currentPage)) ?>" class="text-decoration-none text-dark">
                    ID <?= $sortArrow('id') ?>
                </a>
            </th>
            <th>
                <a href="<?= htmlspecialchars(buildSortUrl('/books', 'title', $filters, $sort, $dir, $currentPage)) ?>" class="text-decoration-none text-dark">
                    Название <?= $sortArrow('title') ?>
                </a>
            </th>
            <th>
                <a href="<?= htmlspecialchars(buildSortUrl('/books', 'publisher', $filters, $sort, $dir, $currentPage)) ?>" class="text-decoration-none text-dark">
                    Издательство <?= $sortArrow('publisher') ?>
                </a>
            </th>
            <th>
                <a href="<?= htmlspecialchars(buildSortUrl('/books', 'year', $filters, $sort, $dir, $currentPage)) ?>" class="text-decoration-none text-dark">
                    Год <?= $sortArrow('year') ?>
                </a>
            </th>
            <th>Авторы</th>

            <th>
                <a href="<?= htmlspecialchars(buildSortUrl('/books', 'created_at', $filters, $sort, $dir, $currentPage)) ?>" class="text-decoration-none text-dark">
                    Дата создания <?= $sortArrow('created_at') ?>
                </a>
            </th>
            <th></th>
        </tr>
        </thead>
        </thead>
        <tbody>
        <?php foreach ($books as $book): ?>
            <tr>
                <td><?= $book->id() ?></td>
                <td><a href="/books/<?= $book->id() ?>"><?= htmlspecialchars($book->title()) ?></a></td>

                <td class="text-truncate" title="<?= isset($publishersById[$book->publisherId() ?? 0]) ? htmlspecialchars($publishersById[$book->publisherId()]->name()) : '' ?>">
                    <?php if ($book->publisherId() !== null && isset($publishersById[$book->publisherId()])): ?>
                        <a href="/publishers/<?= $publishersById[$book->publisherId()]->id() ?>">
                            <?= htmlspecialchars($publishersById[$book->publisherId()]->name()) ?>
                        </a>
                    <?php else: ?>
                        —
                    <?php endif; ?>
                </td>
                <td><a href="/books?year_from=<?=$book->year()?>&year_to=<?=$book->year()?>"><?= $book->year() ?></a></td>

                <td>
                    <?php
                    $authorLinks = [];
                    foreach ($book->authorIds() as $authorId) {
                        if (isset($authorsById[$authorId])) {
                            $author = $authorsById[$authorId];
                            $authorLinks[] = '<a href="/authors/' . $author->id() . '">'
                                    . htmlspecialchars($author->name())
                                    . '</a>';
                        }
                    }

                    $total = count($authorLinks);
                    $visible = 2;
                    ?>

                    <?php if ($total === 0): ?>
                        —
                    <?php elseif ($total <= $visible): ?>
                        <?= implode(', ', $authorLinks) ?>
                    <?php else: ?>
                        <?= implode(', ', array_slice($authorLinks, 0, $visible)) ?>

                        <a href="#more-authors-<?= $book->id() ?>"
                           data-bs-toggle="collapse"
                           aria-expanded="false"
                           class="text-decoration-none more-authors-link"
                           data-target-link="more-authors-link-<?= $book->id() ?>"
                           id="more-authors-link-<?= $book->id() ?>">
                            , и ещё <?= $total - $visible ?>
                        </a>

                        <div class="collapse" id="more-authors-<?= $book->id() ?>">
                            , <?= implode(', ', array_slice($authorLinks, $visible)) ?>
                        </div>
                    <?php endif; ?>
                </td>
                <td><?= $book->createdAt()->format('d.m.Y H:i') ?></td>
                <td class="text-end">
                    <a href="/books/<?= $book->id() ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a>
                    <a href="/books/<?= $book->id() ?>/edit" class="btn btn-sm btn-secondary"><i class="bi bi-pencil"></i></a>
                    <form action="/books/<?= $book->id() ?>/delete" method="post" class="d-inline" onsubmit="return confirm('Удалить книгу?')">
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
            'baseUrl' => '/books',
            'query' => array_filter($filters, function ($v) {
                return $v !== null && $v !== '' && $v !== 0;
            }),
    ]) ?>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.more-authors-link').forEach(function (link) {
            var target = document.querySelector(link.getAttribute('href'));

            if (!target) {
                return;
            }

            // При раскрытии — скрываем ссылку
            target.addEventListener('shown.bs.collapse', function () {
                link.style.display = 'none';
            });

            // При сворачивании — показываем обратно
            target.addEventListener('hidden.bs.collapse', function () {
                link.style.display = '';
            });
        });
    });
</script>

<?endif;?>