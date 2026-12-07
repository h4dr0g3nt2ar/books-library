<?php
/**
 * Ожидает: $currentPage, $totalPages, $baseUrl (например, '/authors'),
 *          $query (доп. параметры, например, фильтры; опционально)
 */
$query = $query ?? [];
$queryStr = $query === [] ? '' : '&' . http_build_query($query);

function buildPageUrl(string $baseUrl, int $page, string $queryStr): string
{
    return $baseUrl . '?page=' . $page . $queryStr;
}
?>

<?php if ($totalPages > 1): ?>
    <nav class="mt-4">
        <ul class="pagination justify-content-center">
            <?php if ($currentPage > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="<?= htmlspecialchars(buildPageUrl($baseUrl, $currentPage - 1, $queryStr)) ?>">←</a>
                </li>
            <?php else: ?>
                <li class="page-item disabled"><span class="page-link">←</span></li>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?= $i === $currentPage ? 'active' : '' ?>">
                    <a class="page-link" href="<?= htmlspecialchars(buildPageUrl($baseUrl, $i, $queryStr)) ?>"><?= $i ?></a>
                </li>
            <?php endfor; ?>

            <?php if ($currentPage < $totalPages): ?>
                <li class="page-item">
                    <a class="page-link" href="<?= htmlspecialchars(buildPageUrl($baseUrl, $currentPage + 1, $queryStr)) ?>">→</a>
                </li>
            <?php else: ?>
                <li class="page-item disabled"><span class="page-link">→</span></li>
            <?php endif; ?>
        </ul>
    </nav>
<?php endif; ?>