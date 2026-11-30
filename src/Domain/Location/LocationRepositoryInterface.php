<?php

namespace App\Domain\Location;

interface LocationRepositoryInterface
{
    public function findById(int $id): ?Location;

    /**
     * @return Location[]
     */
    public function all(): array;
}