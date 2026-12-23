<?php

declare(strict_types=1);

namespace App\Presentation\Controller;
use App\Domain\Publisher\Publisher;
use App\Infrastructure\Database\PdoBookRepository;
use App\Infrastructure\Database\PdoAuthorRepository;
use App\Infrastructure\Database\PdoPublisherRepository;
final class PublisherController
{
    public function __construct(
        private readonly PdoPublisherRepository $publisherRepo,
        private readonly PdoBookRepository $bookRepo,
        private readonly PdoAuthorRepository $authorRepo
    ){ }
    public function index(): void{

        $sort = $_GET['sort'] ?? 'id';
        $dir = isset($_GET['dir']) && strtolower($_GET['dir']) === 'asc' ? 'asc' : 'desc';

        $filters = [
            'name' => isset($_GET['name']) ? trim($_GET['name']) : '',
        ];

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        $publishers = $this->publisherRepo->search($filters, $sort, $dir, $perPage, $offset);
        $total = $this->publisherRepo->countWithFilters($filters);

        $totalPages = (int) ceil($total / $perPage);

        $title = 'Список издательств';

        $activeFilters = [];
        if ($filters['name'] !== '') {
            $activeFilters[] = ['key' => 'name', 'label' => 'Название: «' . $filters['name'] . '»'];
        }
        $breadcrumbs = [['label' => 'Издательства', 'url' => null]];

        $data = [
            'publishers' => $publishers,
            'title' => $title,
            'total' => $total,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'activeFilters' => $activeFilters,
            'filters' => $filters,
            'sort' => $sort,
            'dir' => $dir,
            'breadcrumbs' => $breadcrumbs,
        ];

        $content = render('publisher/index', $data);

        require BASE_PATH . '/src/Presentation/View/layout.php';
    }
    public function show(int $id): void{
        $publisher = $this->publisherRepo->findById($id);
        if ($publisher === null) {
            http_response_code(404);
            echo '<h1>Издательство не найдено</h1>';
            echo '<a href="/publishers">К списку издательств</a>';
            return;
        }
        $books = $this->bookRepo->findByPublisherId($id);

        $allAuthorIds = [];
        foreach ($books as $book) {
            $allAuthorIds = array_merge($allAuthorIds, $book->authorIds());   // ← merge
        }
        $allAuthorIds = array_unique($allAuthorIds);

        $authors = $allAuthorIds === [] ? [] : $this->authorRepo->findByIds($allAuthorIds);
        $authorsById = [];
        foreach ($authors as $author) {
            $authorsById[$author->id()] = $author;
        }
        $breadcrumbs = [
            ['label' => 'Издательства', 'url' => '/publishers'],
            ['label' => $publisher->name(), 'url' => null],
        ];
        $content = render('publisher/show', [
            'publisher' => $publisher,
            'books' => $books,
            'authorsById' => $authorsById,
            'title' => $publisher->name(),
            'breadcrumbs' => $breadcrumbs,
            ]
        );
        require BASE_PATH . '/src/Presentation/View/layout.php';

    }
    public function create(): void{
        $title = 'Добавить издательство';
        $breadcrumbs = [
            ['label' => 'Издательства', 'url' => '/authors'],
            ['label' => 'Добавить издательство', 'url' => null],
        ];
        $data = [
            'publisher' => null,
            'title' => $title,
            'breadcrumbs' => $breadcrumbs,
            'errors' => []
        ];

        $content = render('publisher/form', $data);

        require BASE_PATH . '/src/Presentation/View/layout.php';
    }
    public function store(): void{

        $title = $_POST['name'] ?? '';

        $errors = [];

        try {
            $publisher = Publisher::create(
                name: $title,
                description: $_POST['description'] ?? ''
            );
        }catch (\InvalidArgumentException $e){
            $errors[] = $e->getMessage();
        }
        if ($errors !== []) {
            $title = 'Добавить издательство';

            $data = [
                'publisher' => null,
                'title' => $title,
                'errors' => $errors,
                'old' => $_POST,
            ];
            $content = render('publisher/form', $data);

            require BASE_PATH . '/src/Presentation/View/layout.php';

            return;
        }
        $this->publisherRepo->save($publisher);
        header('Location: /publishers');

        exit;
    }
    public function edit(int $id): void{
        $publisher = $this->publisherRepo->findById($id);
        if ($publisher === null) {
            http_response_code(404);
            echo '<h1>Издательство не найдено</h1>';
            echo '<a href="/publishers">К списку издательств</a>';
            return;
        }
        $title = 'Редактировать издательство';
        $breadcrumbs = [
            ['label' => 'Книги', 'url' => '/publishers'],
            ['label' => $publisher->name(), 'url' => '/publishers/' . $publisher->id()],
            ['label' => 'Редактировать', 'url' => null],
        ];
        $data = [
            'publisher' => $publisher,
            'title' => $title,
            'breadcrumbs' => $breadcrumbs,
            'errors' => []
        ];

        $content = render('publisher/form', $data);

        require BASE_PATH . '/src/Presentation/View/layout.php';
    }
    public function update(int $id): void{
        $publisher = $this->publisherRepo->findById($id);
        if ($publisher === null) {
            http_response_code(404);
            echo '<h1>Издательство не найдено</h1>';
            echo '<a href="/publishers">К списку издательств</a>';
            return;
        }
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $errors = [];

        try{
            $publisher->rename($name);
            $publisher->changeDescription($description);
        }catch(\InvalidArgumentException $e){
            $errors[] = $e->getMessage();
        }
        if ($errors !== []) {
            $title = 'Редактировать издательство';

            $data = [
                'publisher' => $publisher,
                'title' => $title,
                'errors' => $errors
            ];

            $content = render('publisher/form', $data);

            require BASE_PATH . '/src/Presentation/View/layout.php';

            return;
        }else{
            $this->publisherRepo->save($publisher);
            header('Location: /publishers'); exit;
        }
    }
    public function delete(int $id): void{
        $publisher = $this->publisherRepo->findById($id);
        if ($publisher === null) {
            http_response_code(404);
            echo '<h1>Издательство не найдено</h1>';
            echo '<a href="/publishers">К списку издательств</a>';
            return;
        }
        $this->publisherRepo->delete($publisher);
        header('Location: /publishers');
        exit;
    }
}