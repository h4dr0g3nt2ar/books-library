<?php
declare(strict_types=1);

namespace App\Domain\Publisher;

interface PublisherRepositoryInterface
{
    public function save(Publisher $publisher): void;
    public function findById(int $id): ?Publisher;

    /** @param int[] $ids  @return Publisher[] */
    public function findByIds(array $ids): array;

    /**
     * @return Publisher[]
     */
    public function all(int $limit = 100, int $offset = 0): array;

    public function delete(Publisher $publisher): void;
    public function count(): int;

    public function search(array $filters, string $sort = 'id', string $dir = 'asc', int $limit = 100, int $offset = 0): array;

    /** @param array $filters */
    public function countWithFilters(array $filters): int;

    /** @param int[] $ids  @return Publisher[] */

}