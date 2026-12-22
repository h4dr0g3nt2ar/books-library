<?php

declare(strict_types=1);

namespace App\Infrastructure\Database;

use App\Domain\Author\Author;
use App\Domain\Author\AuthorRepositoryInterface;

final class PdoAuthorRepository implements AuthorRepositoryInterface
{
    private const ALLOWED_SORTS = [
        'id'         => 'authors.id',
        'name'       => 'authors.name',
        'birth_year' => 'authors.birth_year',
        'country'    => 'country_name',
        'created_at' => 'authors.created_at',
    ];
    public function __construct(private readonly \PDO $pdo){ }
    public function save(Author $author): void
    {
        if($author->isNew()){
            $this->insertAuthor($author);
        }else{
            $this->updateAuthor($author);
        }
    }
    public function findById(int $id): ?Author
    {
        $stmt = $this->pdo->prepare("SELECT * FROM authors WHERE id = :id");
        $stmt->execute(['id'=>$id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        if($row === false){
            return null;
        }

        return $this->authorFromRow($row);
    }
    public function findByIds(array $ids): array{

        if($ids ===[]){
            return [];
        }
        $ids = \array_values($ids);


        $placeholders = \implode(',', \array_fill(0, \count($ids), '?'));

        $stmt = $this->pdo->prepare("SELECT * FROM authors WHERE id IN ($placeholders)");

        $stmt->execute($ids);

        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        if($rows === []){
            return [];
        }

        $authors = [];

        foreach($rows as $row){
            $authors[]= $this->authorFromRow($row);
        }

        return $authors;
    }
    public function findByName(string $name): ?Author{
        $stmt = $this->pdo->prepare("SELECT * FROM authors WHERE name=:name");
        $stmt->execute(['name' => $name]);

        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        if($row === false){
            return null;
        }

        return $this->authorFromRow($row);
    }
    public function all(int $limit = 1000, int $offset = 0): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM authors ORDER BY id DESC LIMIT :limit OFFSET :offset");
        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        if($rows === []){
            return [];
        }

        $authors = [];
        foreach($rows as $row){

            $authors[] = $this->authorFromRow($row);
        }
        return $authors;
    }
    public function delete(Author $author): void
    {
        if($author->isNew()){
            throw new \InvalidArgumentException('Cannot delete unsaved author');
        }
        $stmt = $this->pdo->prepare("DELETE FROM authors WHERE id = :id");
        $stmt->execute(['id' => $author->id()]);

    }
    public function count(): int
    {
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM authors");
        return (int)$stmt->fetchColumn();
    }
    private function insertAuthor(Author $author): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO authors (name, description, birth_year, death_year, country_id, photo_path, created_at, updated_at)
         VALUES (:name, :description, :birth_year, :death_year, :country_id, :photo_path, :created_at, :updated_at)'
        );
        $stmt->execute([
            'name'        => $author->name(),
            'description' => $author->description(),
            'birth_year'  => $author->birthYear(),
            'death_year'  => $author->deathYear(),
            'country_id'  => $author->countryId(),
            'photo_path'  => $author->photoPath(),
            'created_at'  => $author->createdAt()->format('Y-m-d H:i:s'),
            'updated_at'  => $author->updatedAt()->format('Y-m-d H:i:s'),
        ]);
        $author->assignId((int) $this->pdo->lastInsertId());
    }
    private function updateAuthor(Author $author): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE authors
         SET name = :name, description = :description,
             birth_year = :birth_year, death_year = :death_year,
             country_id = :country_id, 
             photo_path = :photo_path,
             updated_at = :updated_at
         WHERE id = :id'
        );
        $stmt->execute([
            'id'          => $author->id(),
            'name'        => $author->name(),
            'description' => $author->description(),
            'birth_year'  => $author->birthYear(),
            'death_year'  => $author->deathYear(),
            'country_id'  => $author->countryId(),
            'photo_path'  => $author->photoPath(),
            'updated_at'  => $author->updatedAt()->format('Y-m-d H:i:s'),
        ]);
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
        foreach ($rows as $row) {
            $result[] = [
                'author' => $this->authorFromRow($row),
                'bookCount' => (int) $row['book_count'],
            ];
        }
        return $result;
    }

    public function search(array $filters, string $sort = 'id', string $dir = 'desc', int $limit = 100, int $offset = 0): array

    {
        [$whereSql, $params] = $this->buildWhere($filters);

        $sortColumn = self::ALLOWED_SORTS[$sort] ?? 'authors.id';
        $sortDir = strtolower($dir) === 'asc' ? 'ASC' : 'DESC';

        $joinCountry = '';
        if ($sortColumn === 'country_name') {
            $joinCountry = 'LEFT JOIN countries c ON c.id = authors.country_id';
            $sortColumn = 'c.name';
        }

        $sql = "SELECT authors.* FROM authors {$joinCountry} {$whereSql}
            ORDER BY {$sortColumn} IS NULL, {$sortColumn} {$sortDir}
            LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, \is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, \PDO::PARAM_INT);

        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $authors = [];
        foreach($rows as $row){
            $authors[] = $this->authorFromRow($row);
        }
        return $authors;

    }
    public function countWithFilters($filters): int{
        [$whereSql, $params] = $this->buildWhere($filters);
        $sql = "SELECT COUNT(*) FROM authors {$whereSql}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchColumn();
    }

    private function buildWhere(array $filters): array{
        $conditions = [];
        $params = [];

        $name = '';
        if (isset($filters['name'])) {
            $name = trim($filters['name']);
            $conditions[] = "authors.name LIKE :name";
            $params[':name'] = '%' . \addslashes(\trim($filters['name'])) . '%';
        }
        $countryId = isset($filters['country_id']) ? (int) $filters['country_id'] : 0;

        if($countryId > 0){
            $conditions[] = "country_id = :country_id";
            $params[':country_id'] = $countryId;
        }
        // Год жизни — жил в этот период (пересечение)
        $yearFrom = isset($filters['year_from']) ? (int) $filters['year_from'] : null;
        $yearTo = isset($filters['year_to']) ? (int) $filters['year_to'] : null;

        if ($yearFrom !== null || $yearTo !== null) {
            // Обе границы заданы
            if ($yearFrom !== null && $yearTo !== null) {
                $conditions[] = '(
            birth_year IS NOT NULL AND birth_year <= :year_to_1
            AND
            (death_year IS NULL OR death_year >= :year_from_1)
        )';
                $params[':year_from_1'] = $yearFrom;
                $params[':year_to_1'] = $yearTo;
            }
            // Только от
            elseif ($yearFrom !== null) {
                $conditions[] = 'birth_year IS NOT NULL AND (death_year IS NULL OR death_year >= :year_from_only)';
                $params[':year_from_only'] = $yearFrom;
            }
            // Только до
            elseif ($yearTo !== null) {
                $conditions[] = '(birth_year IS NOT NULL AND birth_year <= :year_to_only)';
                $params[':year_to_only'] = $yearTo;
            }
        }

        $whereSql = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        return [$whereSql, $params];
    }
    private function authorFromRow(array $row): Author{
        return Author::reconstitute(
            id: (int) $row['id'],
            name: $row['name'],
            description: $row['description'],
            birthYear: $row['birth_year'] !== null ? (int) $row['birth_year'] : null,
            deathYear: $row['death_year'] !== null ? (int) $row['death_year'] : null,
            countryId: $row['country_id'] !== null ? (int) $row['country_id'] : null,
            photoPath: $row['photo_path'],
            createdAt: new \DateTimeImmutable($row['created_at']),
            updatedAt: new \DateTimeImmutable($row['updated_at']),
        );
    }

}