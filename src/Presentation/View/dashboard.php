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
            <a href="/countries" class="text-decoration-none">
                <div class="card">
                    <div class="card-body">
                        <h6 class="text-uppercase small mb-1">Страны</h6>
                        <p class="h4 mb-0"><?= $counts['countries'] ?></p>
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
    <!-- График добавления книг за 30 дней -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Добавлено книг за последние 30 дней</h5>
        </div>
        <div class="card-body">
            <div style="position: relative; height: 300px;">
                <canvas id="booksChart"></canvas>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var canvas = document.getElementById('booksChart');
        if (!canvas) {
            return;   // графика нет на странице — выходим
        }

        var ctx = canvas.getContext('2d');

        // Данные из PHP → JS
        var isoDates = <?= json_encode(array_keys($dailyBooks)) ?>;
        var counts = <?= json_encode(array_values($dailyBooks)) ?>;

        // Форматируем даты для подписей: 2026-12-01 → 01.12
        var shortLabels = isoDates.map(function (iso) {
            var parts = iso.split('-');
            return parts[2] + '.' + parts[1];
        });

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: shortLabels,
                datasets: [{
                    label: 'Книг добавлено',
                    data: counts,
                    backgroundColor: 'rgba(0, 57, 166, 0.7)',
                    borderColor: 'rgba(0, 57, 166, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            precision: 0
                        }
                    },
                    x: {
                        ticks: {
                            autoSkip: true,
                            maxRotation: 45,
                            minRotation: 0
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            title: function (context) {
                                var idx = context[0].dataIndex;
                                return isoDates[idx];   // полная дата в подсказке
                            }
                        }
                    },
                    legend: {
                        display: false
                    }
                }
            }
        });
    });
</script>