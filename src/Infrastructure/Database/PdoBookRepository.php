<?php

declare(strict_types=1);

namespace App\Infrastructure\Database;

use App\Domain\Book\Book;
use App\Domain\Book\BookRepositoryInterface;
use App\Domain\Book\Enum\BindingType;
use PDO;

final class PdoBookRepository implements BookRepositoryInterface
{
    private const ALLOWED_SORTS = [
        'id' => 'books.id',
        'title' => 'books.title',
        'year' => 'books.year',
        'created_at' => 'books.created_at',
        'publisher' => 'publisher_name',
    ];
    public function __construct(private readonly \PDO $pdo,){ }
    public function save(Book $book): void
    {
        $this->pdo->beginTransaction();

        try{
            if($book->isNew()){
                $this->insertBook($book);
            }else{
                $this->updateBook($book);
            }
            $this->syncAuthors($book);
            $this->syncTranslators($book);
            $this->syncTags($book);

            $this->pdo->commit();
        }catch(\Throwable $e){
            $this->pdo->rollBack();
            throw $e;
        }
    }
    private function loadRelatedIds(string $table, string $idColumn, array $bookIds): array{

        if($bookIds === []){
            return [];
        }

        if (!in_array($table, ['book_author', 'book_translator', 'book_tag'], true)) {
            throw new \InvalidArgumentException("Unknown table: $table");
        }

        $placeholders = \implode(',', \array_fill(0, \count($bookIds), '?'));

        $stmt = $this->pdo->prepare(
            "SELECT book_id, {$idColumn} FROM {$table} WHERE book_id IN ($placeholders)"
        );
        $stmt->execute($bookIds);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row['book_id']][] = (int) $row[$idColumn];
        }
        return $result;
    }
    private function bookFromRow(
        array $row,
        array $authorIds = [],
        array $translatorIds = [],
        array $tagIds = [],
    ): Book {
        return Book::reconstitute(
            id: (int) $row['id'],
            title: $row['title'],
            year: (int) $row['year'],
            description: $row['description'],
            authorIds: \array_map('intval', $authorIds),
            binding: $row['binding'] !== null ? BindingType::from($row['binding']) : null,
            pages: $row['pages'] !== null ? (int) $row['pages'] : null,
            printRun: $row['print_run'] !== null ? (int) $row['print_run'] : null,
            isbn: $row['isbn'],
            countryId: $row['country_id'] !== null ? (int) $row['country_id'] : null,
            publisherId: $row['publisher_id'] !== null ? (int) $row['publisher_id'] : null,
            seriesId: $row['series_id'] !== null ? (int) $row['series_id'] : null,
            translatorIds: \array_map('intval', $translatorIds),
            tagIds: \array_map('intval', $tagIds),
            locationId: $row['location_id'] !== null ? (int) $row['location_id'] : null,
            createdAt: new \DateTimeImmutable($row['created_at']),
            updatedAt: new \DateTimeImmutable($row['updated_at']),
        );
    }
    private function findByJoin(string $sql, array $params): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return $this->loadBooksFromRows($rows);
    }
    public function findById(int $id): ?Book
    {
        $stmt = $this->pdo->prepare('SELECT * FROM books WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        $bookIds = [$id];

        $authorsByBook     = $this->loadRelatedIds('book_author', 'author_id', $bookIds);
        $translatorsByBook = $this->loadRelatedIds('book_translator', 'translator_id', $bookIds);
        $tagsByBook        = $this->loadRelatedIds('book_tag', 'tag_id', $bookIds);

        return $this->bookFromRow(
            $row,
            $authorsByBook[$id] ?? [],
            $translatorsByBook[$id] ?? [],
            $tagsByBook[$id] ?? [],
        );
    }
    public function findByAuthorId(int $authorId): array
    {
        return $this->findByJoin(
            'SELECT b.* FROM books b
         JOIN book_author ba ON ba.book_id = b.id
         WHERE ba.author_id = :id
         ORDER BY b.year ASC',
            ['id' => $authorId]
        );
    }

    public function findByPublisherId(int $publisherId): array
    {
        return $this->findByJoin(
            'SELECT * FROM books WHERE publisher_id = :id ORDER BY year ASC',
            ['id' => $publisherId]
        );
    }

    public function findBySeriesId(int $seriesId): array
    {
        return $this->findByJoin(
            'SELECT * FROM books WHERE series_id = :id ORDER BY year ASC',
            ['id' => $seriesId]
        );
    }

    public function findByTranslatorId(int $translatorId): array
    {
        return $this->findByJoin(
            'SELECT b.* FROM books b
         JOIN book_translator bt ON bt.book_id = b.id
         WHERE bt.translator_id = :id
         ORDER BY b.year ASC',
            ['id' => $translatorId]
        );
    }
    public function findByTagId(int $tagId): array
    {
        return $this->findByJoin(
            'SELECT b.* FROM books b
         JOIN book_tag bt ON bt.book_id = b.id
         WHERE bt.tag_id = :id
         ORDER BY b.year ASC',
            ['id' => $tagId]
        );
    }

//    public function all(int $limit = 100, int $offset = 0): array
//    {
//        $stmt = $this->pdo->prepare("SELECT * FROM books ORDER BY id DESC LIMIT :limit OFFSET :offset");
//        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
//        $stmt->bindValue('offset', $offset, \PDO::PARAM_INT);
//        $stmt->execute();
//        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
//
//        if($rows === []){
//            return [];
//        }
//
//        $bookIds = [];
//        foreach ($rows as $row) {
//            $bookIds[] = (int) $row['id'];
//        }
//        $authorsByBook     = $this->loadRelatedIds('book_author', 'author_id', $bookIds);
//        $translatorsByBook = $this->loadRelatedIds('book_translator', 'translator_id', $bookIds);
//        $tagsByBook        = $this->loadRelatedIds('book_tag', 'tag_id', $bookIds);
//
//        $books = [];
//        foreach ($rows as $row) {
//            $id = (int) $row['id'];
//            $books[] = $this->bookFromRow(
//                $row,
//                $authorsByBook[$id] ?? [],
//                $translatorsByBook[$id] ?? [],
//                $tagsByBook[$id] ?? [],
//            );
//        }
//        return $books;
//    }
    public function delete(Book $book): void
    {
        if($book->isNew()){
            throw new \InvalidArgumentException('Cannot delete unsaved book');
        }
        $stmt = $this->pdo->prepare("DELETE FROM books WHERE id = :id");
        $stmt->execute(['id' => $book->id()]);

    }
    public function count(): int
    {
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM books");
        return (int)$stmt->fetchColumn();
    }
    private function insertBook(Book $book): void {
        $stmt = $this->pdo->prepare(
            "INSERT INTO books (title, year, description, binding, pages, print_run, isbn, country_id, publisher_id, series_id, location_id, created_at, updated_at) 
            VALUES (:title, :year, :description, :binding, :pages, :print_run, :isbn, :country_id, :publisher_id, :series_id, :location_id, :created_at, :updated_at)");
        $stmt->execute(
            [
                'title' => $book->title(),
                'year' => $book->year(),
                'description' => $book->description(),
                'binding' => $book->binding()?->value,
                'pages' => $book->pages(),
                'print_run' => $book->printRun(),
                'isbn' => $book->isbn(),
                'country_id' => $book->countryId(),
                'publisher_id' => $book->publisherId(),
                'series_id' => $book->seriesId(),
                'location_id' => $book->locationId(),
                'created_at' => $book->createdAt()->format('Y-m-d H:i:s'),
                'updated_at' => $book->updatedAt()->format('Y-m-d H:i:s')
            ]
        );
        $book->assignId((int) $this->pdo->lastInsertId());

    }
    private function updateBook(Book $book): void {
        $stmt = $this->pdo->prepare(
            "UPDATE books SET title = :title, year = :year, description = :description, binding = :binding, pages = :pages, print_run = :print_run, isbn = :isbn,
                 country_id = :country_id, publisher_id = :publisher_id, series_id = :series_id, location_id = :location_id, updated_at = :updated_at
            WHERE id = :id
        ");
        $stmt->execute(
            [
                'id' => $book->id(),
                'title' => $book->title(),
                'year' => $book->year(),
                'description' => $book->description(),
                'binding' => $book->binding()?->value,
                'pages' => $book->pages(),
                'print_run' => $book->printRun(),
                'isbn' => $book->isbn(),
                'country_id' => $book->countryId(),
                'publisher_id' => $book->publisherId(),
                'series_id' => $book->seriesId(),
                'location_id' => $book->locationId(),
                'updated_at' => $book->updatedAt()->format('Y-m-d H:i:s')
            ]
        );
    }
    private function syncAuthors(Book $book): void {

        $stmt = $this->pdo->prepare("DELETE FROM book_author WHERE book_id = :book_id");
        $stmt->execute(['book_id' => $book->id()]);

        if ($book->authorIds() === []) {
            return;
        }

        $stmt= $this->pdo->prepare('INSERT INTO book_author (book_id, author_id) VALUES (:book_id, :author_id)');
        foreach($book->authorIds() as $authorId){
            $stmt->execute(['book_id' => $book->id(), 'author_id' => $authorId]);
        }
    }
    private function syncTranslators(Book $book): void {

        $stmt = $this->pdo->prepare("DELETE FROM book_translator WHERE book_id = :book_id");
        $stmt->execute(['book_id' => $book->id()]);

        if ($book->translatorIds() === []) {
            return;
        }

        $stmt= $this->pdo->prepare('INSERT INTO book_translator (book_id, translator_id) VALUES (:book_id, :translator_id)');
        foreach($book->translatorIds() as $translatorId){
            $stmt->execute(['book_id' => $book->id(), 'translator_id' => $translatorId]);
        }
    }
    private function syncTags(Book $book): void {

        $stmt = $this->pdo->prepare("DELETE FROM book_tag WHERE book_id = :book_id");
        $stmt->execute(['book_id' => $book->id()]);

        if ($book->tagIds() === []) {
            return;
        }

        $stmt= $this->pdo->prepare('INSERT INTO book_tag (book_id, tag_id) VALUES (:book_id, :tag_id)');
        foreach($book->tagIds() as $tagId){
            $stmt->execute(['book_id' => $book->id(), 'tag_id' => $tagId]);
        }
    }
    public function search(array $filters, string $sort = 'id', string $dir = 'desc', int $limit = 100, int $offset = 0): array{
        [$whereSql, $params] = $this->buildWhere($filters);

        $sortColumn = self::ALLOWED_SORTS[$sort] ?? 'books.id';
        $sortDir = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';

        $joinPublishers = '';
        if($sortColumn === 'publisher_name'){
            $joinPublishers = 'LEFT JOIN publishers ON books.publisher_id = publishers.id';
            $sortColumn = 'publishers.name';
        }

        $sql = "SELECT books . * FROM books {$joinPublishers} {$whereSql} 
                 ORDER BY {$sortColumn} {$sortDir} LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $key => $value){
            $stmt->bindValue($key, $value, \is_int($value) ? PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return $this->loadBooksFromRows($rows);
    }
    private function buildWhere(array $filters): array{
        $conditions = [];
        $params = [];
        if(isset($filters['title']) && \trim($filters['title']) !== ''){
            $conditions[] = 'books.title LIKE :title';
            $params[':title'] = '%'.\addslashes(\trim($filters['title'])).'%';
        }
        foreach (['country_id', 'publisher_id', 'series_id'] as $field){
            $value = (int)($filters[$field] ?? 0);
            if($value > 0){
                $conditions[] = "books.{$field} = :{$field}";
                $params[':'.$field] = $value;
            }
        }
        if(isset($filters['year_from']) && (int)$filters['year_from'] > 0){
            $conditions[] = "books.year >= :year_from";
            $params[':year_from'] = (int)$filters['year_from'];
        }
        if (isset($filters['year_to']) && (int) $filters['year_to'] > 0) {
            $conditions[] = 'books.year <= :year_to';
            $params[':year_to'] = (int) $filters['year_to'];
        }
        if(isset($filters['binding']) && $filters['binding'] !== ''){
            $conditions[] = "books.binding LIKE :binding";
            $params[':binding'] = $filters['binding'];
        }
        $authorId = (int)($filters['author_id'] ?? 0);
        if($authorId > 0){
            $conditions[] = 'EXISTS (SELECT 1 FROM book_author WHERE book_author.book_id = books.id AND book_author.author_id = :author_id)';
            $params[':author_id'] = $authorId;
        }
        $tagId = (int)($filters['tag_id'] ?? 0);
        if($tagId > 0){
            $conditions[] = 'EXISTS (SELECT 1 FROM book_tag WHERE book_tag.book_id = books.id AND book_tag.tag_id = :tag_id)';
            $params[':tag_id'] = $tagId;
        }
        $authorCountryId = (int)($filters['author_country_id']  ?? 0);
        if ($authorCountryId > 0) {
            $conditions[] = 'EXISTS (
                SELECT 1 FROM book_author ba
                JOIN authors a ON a.id = ba.author_id
                WHERE ba.book_id = books.id
                  AND a.country_id = :author_country_id
            )';
            $params[':author_country_id'] = $authorCountryId;
        }

        $whereSql = $conditions === [] ? '' : 'WHERE ' . \implode(' AND ', $conditions);
        return [$whereSql, $params];
    }
    public function countWithFilters(array $filters): int{
        [$whereSql, $params] = $this->buildWhere($filters);

        $sql = "SELECT COUNT(*) FROM books {$whereSql}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }
    private function loadBooksFromRows(array $rows): array{

        if($rows === []){
            return [];
        }
        $rows = \array_map(static function ($r) {
            return (array) $r;
        }, $rows);

        $bookIds = \array_map(static fn($r) => (int) ($r['id'] ?? 0), $rows);

        $authorsByBook = $this->loadRelatedIds('book_author', 'author_id', $bookIds);
        $translatorsByBook = $this->loadRelatedIds('book_translator', 'translator_id', $bookIds);
        $tagsByBook = $this->loadRelatedIds('book_tag', 'tag_id', $bookIds);

        $books = [];
        foreach($rows as $row){
            $id = (int) $row['id'];
            $books[] = $this->bookFromRow($row, $authorsByBook[$id] ?? [], $translatorsByBook[$id] ?? [], $tagsByBook[$id] ?? []);
        }
        return $books;
    }

    public function countByDecade(): array
    {
        $stmt = $this->pdo->query(
            'SELECT (year DIV 10) * 10 AS decade, COUNT(*) AS cnt
         FROM books
         GROUP BY decade
         ORDER BY decade'
        );
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
    public function findRecent(int $limit = 5): array{
        $stmt = $this->pdo->prepare(
            'SELECT * FROM books ORDER BY id DESC LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return $this->loadBooksFromRows($rows);

    }
    public function countByDayForLastDays(int $days = 30): array{
        $stmt = $this->pdo->prepare(
    'SELECT DATE(created_at), COUNT(*) 
            FROM books 
            WHERE created_at >= CURDATE() - INTERVAL :days DAY
            GROUP BY DATE(created_at)
            ORDER BY DATE(created_at) ASC'
        );
        $stmt->bindValue(':days', $days, \PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_NUM);
        \App\Infrastructure\Debug\Debug::dtc($rows, 'rows from SQL');
        $byDay = [];
        foreach($rows as $row){
            $byDay[$row[0]] = (int) $row[1];
        }

        $result = [];

        $today = new \DateTimeImmutable('today');

        for($i = $days - 1; $i >= 0 ; $i--){
            $date = $today->modify("-{$i} days")->format('Y-m-d');
            if(!isset($byDay[$date])){
                $result[$date] = 0;
            }else{
                $result[$date] = $byDay[$date];
            }
        }
        return $result;
    }

}