<?php
declare(strict_types=1);

namespace App\Domain\Tag;

interface TagRepositoryInterface
{
    public function save(Tag $tag): void;
    public function findById(int $id): ?Tag;

    /**
     * @return Tag[]
     */
    public function all(int $limit = 100, int $offset = 0): array;

    public function delete(Tag $tag): void;
    public function count(): int;

    public function search(array $filters, int $limit = 100, int $offset = 0): array;

    /** @param array $filters */
    public function countWithFilters(array $filters): int;

    /** @param int[] $ids  @return Tag[] */
    public function findByIds(array $ids): array;
}