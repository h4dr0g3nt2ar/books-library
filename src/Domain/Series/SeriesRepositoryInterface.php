<?php
declare(strict_types=1);

namespace App\Domain\Series;

interface SeriesRepositoryInterface
{
    public function save(Series $series): void;
    public function findById(int $id): ?Series;

    /**
     * @return Series[]
     */
    public function all(int $limit = 100, int $offset = 0): array;

    public function delete(Series $series): void;
    public function count(): int;

    public function search(array $filters, string $sort = 'id', string $dir = 'asc', int $limit = 100, int $offset = 0): array;

    /** @param array $filters */
    public function countWithFilters(array $filters): int;

    /** @param int[] $ids  @return Series[] */
    public function findByIds(array $ids): array;
}