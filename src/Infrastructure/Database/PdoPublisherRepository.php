<?php
declare(strict_types=1);

namespace App\Infrastructure\Database;

use App\Domain\Publisher\Publisher;
use App\Domain\Publisher\PublisherRepositoryInterface;

final class PdoPublisherRepository implements PublisherRepositoryInterface
{
    private const ALLOWED_SORTS = [
        'id'         => 'publishers.id',
        'name'       => 'publishers.name',
        'created_at' => 'publishers.created_at',
    ];
    public function __construct(private readonly \PDO $pdo){ }

    public function save(Publisher $publisher): void{
        try{
            if($publisher->isNew()){
                $this->insertPublisher($publisher);
            }else{
                $this->updatePublisher($publisher);
            }
        }catch(\Throwable $e){
            throw $e;
        }
    }
    private function insertPublisher(Publisher $publisher): void{
        $stmt = $this->pdo->prepare(
            "INSERT INTO publishers (name, description, created_at, updated_at) 
            VALUES (:name, :description, :created_at, :updated_at)");
        $stmt->execute(            [
                'name' => $publisher->name(),
                'description' => $publisher->description(),
                'created_at' => $publisher->createdAt()->format('Y-m-d H:i:s'),
                'updated_at' => $publisher->updatedAt()->format('Y-m-d H:i:s')
            ]
        );
        $publisher->assignId((int) $this->pdo->lastInsertId());
    }
    private function updatePublisher(Publisher $publisher): void{
        $stmt = $this->pdo->prepare(
            "UPDATE publishers SET name = :name, description = :description, updated_at = :updated_at WHERE id = :id"
        );
        $stmt->execute(
            [
                'name' => $publisher->name(),
                'description' => $publisher->description(),
                'updated_at' => $publisher->updatedAt()->format('Y-m-d H:i:s'),
                'id' => $publisher->id()
            ]
        );
    }
    public function findById(int $id): ?Publisher{
        $stmt = $this->pdo->prepare(
            "SELECT * FROM publishers WHERE id = :id "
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

        return $this->publisherFromRow($row);
    }
    public function findByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $ids = array_values($ids);
        $placeholders = \implode(',', \array_fill(0, \count($ids), '?'));

        $stmt = $this->pdo->prepare("SELECT * FROM publishers WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $publishers = [];
        $publishers = $this->publishersFromRows($rows);

        return $publishers;
    }
    public function all(int $limit = 100, int $offset = 0): array{
        $stmt = $this->pdo->prepare(
            "SELECT * FROM publishers ORDER BY name LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue('limit', (int)$limit, \PDO::PARAM_INT);
        $stmt->bindValue('offset', (int)$offset, \PDO::PARAM_INT);

        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $publishers = [];

        $publishers = $this->publishersFromRows($rows);

        return $publishers;
    }
    public function delete(Publisher $publisher): void{

        if($publisher->isNew()){
            throw new \InvalidArgumentException('Cannot delete unsaved publisher');
        }

        $stmt = $this->pdo->prepare(
            "DELETE FROM publishers WHERE id = :id"
        );
        $stmt->execute(
            ['id' => $publisher->id()]
        );
    }
    public function count(): int{
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM publishers"
        );
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    public function topByBookCount(int $limit = 5): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.*, COUNT(ba.book_id) AS book_count
         FROM authors a
         LEFT JOIN book_author ba ON ba.author_id = a.id
         GROUP BY a.id
         ORDER BY book_count DESC, a.name
         LIMIT :limit'
        );
        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $result = [];
        $result = $this->publishersFromRows($rows);
        return $result;
    }
    public function search(array $filters, string $sort = 'id', string $dir = 'asc', int $limit = 100, int $offset = 0): array{
        [$whereSql, $params] = $this->buildWhere($filters);

        $sortColumn = self::ALLOWED_SORTS[$sort] ?? 'authors.id';
        $sortDir = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';

        $sql = "SELECT * FROM publishers {$whereSql} 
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
        return $this->publishersFromRows($rows);
    }
    public function countWithFilters(array $filters): int{
        [$whereSql, $params] = $this->buildWhere($filters);
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM publishers {$whereSql}"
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
            $conditions[] = "name LIKE :name";
            $params[':name'] = '%' . \addslashes(\trim($filters['name'])) . '%';
        }
        $whereSql = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);
        return [$whereSql, $params];
    }
    private function publisherFromRow(array $row): Publisher
    {
        return Publisher::reconstitute(
            id: (int) $row['id'],
            name: $row['name'],
            description: $row['description'],
            createdAt: new \DateTimeImmutable($row['created_at']),
            updatedAt: new \DateTimeImmutable($row['updated_at']),
        );
    }

    private function publishersFromRows(array $rows): array
    {
        $publishers = [];
        foreach ($rows as $row) {
            $publishers[] = $this->publisherFromRow($row);
        }
        return $publishers;
    }
}