<?php

function buildPageUrl(string $baseUrl, int $page, array $filters, string $sort = 'id', string $dir = 'asc'): string
{
    $query = [];

    foreach ($filters as $key => $value) {
        if ($value !== null && $value !== '' && $value !== '0') {
            $query[$key] = $value;
        }
    }

    if ($sort !== 'id') {
        $query['sort'] = $sort;
        $query['dir'] = $dir;
    }

    $query['page'] = $page;

    return $baseUrl . '?' . http_build_query($query);
}
?>

<?php if ($totalPages > 1): ?>
    <nav class="mt-4">
        <ul class="pagination justify-content-center">
            <?php if ($currentPage > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="<?=htmlspecialchars(buildPageUrl($baseUrl, $currentPage - 1 , $filters, $sort, $dir)) ?>">←</a>
                </li>
            <?php else: ?>
                <li class="page-item disabled"><span class="page-link">←</span></li>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= $i === $currentPage ? 'active' : '' ?>">
                    <a class="page-link" href="<?= htmlspecialchars(buildPageUrl($baseUrl, $i, $filters, $sort, $dir)) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>

            <?php if ($currentPage < $totalPages): ?>
                <li class="page-item">
                    <a class="page-link" href="<?= htmlspecialchars(buildPageUrl($baseUrl, $currentPage + 1, $filters, $sort, $dir)) ?>">→</a>
                </li>
            <?php else: ?>
                <li class="page-item disabled"><span class="page-link">→</span></li>
            <?php endif; ?>
        </ul>
    </nav>
<?php endif; ?>