<?php
declare(strict_types=1);

namespace App\Infrastructure\Database;

use App\Domain\Series\Series;
use App\Domain\Series\SeriesRepositoryInterface;

final class PdoSeriesRepository implements SeriesRepositoryInterface
{
    private const ALLOWED_SORTS = [
        'id'         => 'series.id',
        'name'       => 'series.name',
        'created_at' => 'series.created_at',
    ];
    public function __construct(private readonly \PDO $pdo){ }

    public function save(Series $series): void{
        try{
            if($series->isNew()){
                $this->insertSeries($series);
            }else{
                $this->updateSeries($series);
            }
        }catch(\Throwable $e){
            throw $e;
        }
    }
    private function insertSeries(Series $series): void{
        $stmt = $this->pdo->prepare(
            "INSERT INTO series (name, description, created_at, updated_at) 
            VALUES (:name, :description, :created_at, :updated_at)");
        $stmt->execute(            [
                'name' => $series->name(),
                'description' => $series->description(),
                'created_at' => $series->createdAt()->format('Y-m-d H:i:s'),
                'updated_at' => $series->updatedAt()->format('Y-m-d H:i:s')
            ]
        );
        $series->assignId((int) $this->pdo->lastInsertId());
    }
    private function updateSeries(Series $series): void{
        $stmt = $this->pdo->prepare(
            "UPDATE series SET name = :name, description = :description, updated_at = :updated_at WHERE id = :id"
        );
        $stmt->execute(
            [
                'name' => $series->name(),
                'description' => $series->description(),
                'updated_at' => $series->updatedAt()->format('Y-m-d H:i:s'),
                'id' => $series->id()
            ]
        );
    }
    public function findById(int $id): ?Series{
        $stmt = $this->pdo->prepare(
            "SELECT * FROM series WHERE id = :id "
        );
        $stmt->execute(
            [
                'id' => $id
            ]
        );
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if($row === false){
            return null;
        }

        return $this->seriesFromRow($row);
    }
    public function all(int $limit = 100, int $offset = 0): array{
        $stmt = $this->pdo->prepare(
            "SELECT * FROM series ORDER BY name LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue('limit', (int)$limit, \PDO::PARAM_INT);
        $stmt->bindValue('offset', (int)$offset, \PDO::PARAM_INT);

        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $series = [];

        $series = $this->seriesFromRows($rows);

        return $series;
    }
    public function delete(Series $series): void{

        if($series->isNew()){
            throw new \InvalidArgumentException('Cannot delete unsaved series');
        }

        $stmt = $this->pdo->prepare(
            "DELETE FROM series WHERE id = :id"
        );
        $stmt->execute(
            ['id' => $series->id()]
        );
    }
    public function count(): int{
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM series"
        );
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    public function search(array $filters, string $sort = 'id', string $dir = 'asc', int $limit = 100, int $offset = 0): array{
        [$whereSql, $params] = $this->buildWhere($filters);

        $sortColumn = self::ALLOWED_SORTS[$sort] ?? 'series.id';
        $sortDir = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';

        $sql = "SELECT * FROM series {$whereSql} 
         ORDER BY {$sortColumn} IS NULL, {$sortColumn} {$sortDir}
         LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach($params as $key => $value){
            $stmt->bindValue($key, $value, \PDO::PARAM_STR);
        }
        $stmt->bindValue('limit', (int)$limit, \PDO::PARAM_INT);
        $stmt->bindValue('offset', (int)$offset, \PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        return $this->seriesFromRows($rows);
    }
    public function countWithFilters(array $filters): int{
        [$whereSql, $params] = $this->buildWhere($filters);
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM series {$whereSql}"
        );
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }
    private function buildWhere(array $filters): array{
        $conditions = [];
        $params = [];

        $name = '';
        if (isset($filters['name'])) {
            $name = trim($filters['name']);
            $conditions[] = "series.name LIKE :name";
            $params[':name'] = '%' . \addslashes(\trim($filters['name'])) . '%';
        }
        $whereSql = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);
        return [$whereSql, $params];
    }
    private function seriesFromRow(array $row): Series
    {
        return Series::reconstitute(
            id: (int) $row['id'],
            name: $row['name'],
            description: $row['description'],
            createdAt: new \DateTimeImmutable($row['created_at']),
            updatedAt: new \DateTimeImmutable($row['updated_at']),
        );
    }

    private function seriesFromRows(array $rows): array
    {
        $series = [];
        foreach ($rows as $row) {
            $series[] = $this->seriesFromRow($row);
        }
        return $series;
    }
    public function findByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $ids = array_values($ids);
        $placeholders = \implode(',', \array_fill(0, \count($ids), '?'));

        $stmt = $this->pdo->prepare("SELECT * FROM series WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $series = [];
        $series = $this->seriesFromRows($rows);

        return $series;
    }

}