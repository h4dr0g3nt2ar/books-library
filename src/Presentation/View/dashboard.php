<div class="container my-4">

    <h1 class="mb-4">📚 Моя библиотека</h1>

    <!-- Счётчики -->
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <a href="/books" class="text-decoration-none">
                <div class="card" style="background-color: #0039A6; color: #FFFFFF;">
                    <div class="card-body">
                        <h5 class="card-title">Книги</h5>
                        <p class="display-6 mb-0"><?= $counts['books'] ?></p>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-md-3">
            <a href="/authors" class="text-decoration-none">
                <div class="card" style="background-color: #00843D; color: #FFFFFF;">
                    <div class="card-body">
                        <h5 class="card-title">Авторы</h5>
                        <p class="display-6 mb-0"><?= $counts['authors'] ?></p>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-md-3">
            <a href="/publishers" class="text-decoration-none">
                <div class="card" style="background-color: #FFFFFF; border: 2px solid #0039A6; color: #0039A6;">
                    <div class="card-body">
                        <h5 class="card-title">Издательства</h5>
                        <p class="display-6 mb-0"><?= $counts['publishers'] ?></p>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-md-3">
            <a href="/series" class="text-decoration-none">
                <div class="card" style="background-color: #212529; color: #FFFFFF;">
                    <div class="card-body">
                        <h5 class="card-title">Серии</h5>
                        <p class="display-6 mb-0"><?= $counts['series'] ?></p>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <a href="/countries" class="text-decoration-none">
                <div class="card">
                    <div class="card-body">
                        <h6 class="text-uppercase small mb-1">Страны</h6>
                        <p class="h4 mb-0"><?= $counts['countries'] ?></p>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-md-4">
            <a href="/tags" class="text-decoration-none">
                <div class="card" >
                    <div class="card-body">
                        <h6 class="text-uppercase small mb-1">Теги</h6>
                        <p class="h4 mb-0"><?= $counts['tags'] ?></p>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-md-4">
            <a href="/translators" class="text-decoration-none">
                <div class="card">
                    <div class="card-body">
                        <h6 class="text-uppercase small mb-1">Переводчики</h6>
                        <p class="h4 mb-0"><?= $counts['translators'] ?></p>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Последние добавленные книги -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Последние добавленные книги</h5>
        </div>
        <ul class="list-group list-group-flush">
            <?php foreach ($recentBooks as $book): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                        <a href="/books/<?= $book->id() ?>"><?= htmlspecialchars($book->title()) ?></a>
                        <small class="text-muted">(<?= $book->year() ?>)</small>
                        <?php
                        $names = [];
                        foreach ($book->authorIds() as $aId) {
                            if (isset($authorsById[$aId])) {
                                $names[] = htmlspecialchars($authorsById[$aId]->name());
                            }
                        }
                        if ($names !== []) {
                            echo '<small class="text-muted"> — ' . implode(', ', $names) . '</small>';
                        }
                        ?>
                    </div>
                    <small class="text-muted"><?= $book->createdAt()->format('d.m.Y') ?></small>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

</div>