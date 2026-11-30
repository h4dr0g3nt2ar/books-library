<?php
declare(strict_types=1);

namespace App\Infrastructure\Database;

use App\Domain\Location\Location;
use App\Domain\Location\LocationRepositoryInterface;
final class PdoLocationRepository implements LocationRepositoryInterface
{
    public function __construct(private readonly \PDO $pdo){}

    public function findById(int $id): ?Location{
        $stmt = $this->pdo->prepare('SELECT * FROM locations WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        if($row === false){
            return null;
        }
        return Location::reconstitute(
            id: (int) $row['id'],
            room: $row['room'],
            wall: $row['wall'],
            shelf: (int) $row['shelf'],
            section: (int) $row['section'],
        );
    }
    public function all(): array{
        $stmt = $this->pdo->query(
            'SELECT * FROM locations ORDER BY room, wall, shelf, section'
        );
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $locations = [];
        foreach($rows as $row){
            $locations[] = Location::reconstitute(
                id: (int) $row['id'],
                room: $row['room'],
                wall: $row['wall'],
                shelf: $row['shelf'],
                section: $row['section']
            );
        }
        return $locations;
    }
}