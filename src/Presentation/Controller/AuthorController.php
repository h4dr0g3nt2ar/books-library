<?php
declare(strict_types = 1);

namespace App\Presentation\Controller;
use App\Domain\Author\Author;
use App\Infrastructure\Database\PdoBookRepository;
use App\Infrastructure\Database\PdoAuthorRepository;
use App\Infrastructure\Database\PdoCountryRepository;
use App\Infrastructure\Image\ImageService;

class AuthorController
{
    public function __construct(
        public readonly PdoBookRepository $bookRepo,
        public readonly PdoAuthorRepository $authorRepo,
        public readonly PdoCountryRepository $countryRepo,
        public readonly ImageService $imageService
    ){
    }
    public function index(): void {

        $sort = isset($_GET['sort']) ?  $_GET['sort'] : 'id';
        $dir = isset($_GET['dir']) && strtolower($_GET['dir']) === 'asc' ? 'asc' : 'desc';

        $filters = [
            'name' => isset($_GET['name']) ? trim($_GET['name']) : '',
            'country_id' => isset($_GET['country_id']) ? intval($_GET['country_id']) : 0,
            'year_from' => (isset($_GET['year_from']) && $_GET['year_from'] !== '') ? (int) $_GET['year_from'] : null,
            'year_to' => (isset($_GET['year_to']) && $_GET['year_to'] !== '') ? (int) $_GET['year_to'] : null,
        ];

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        $authors = $this->authorRepo->search($filters, $sort, $dir, $perPage, $offset);
        $total = $this->authorRepo->countWithFilters($filters);
        $totalPages = (int) ceil($total / $perPage);
        $title = 'Список авторов';

        $allCountryIds = [];
        foreach ($authors as $author) {
            if ($author->countryId() !== null) {
                $allCountryIds[] = $author->countryId();
            }
        }
        $allCountryIds = array_unique($allCountryIds);

        $countries = $allCountryIds === []
            ? []
            : $this->countryRepo->findByIds($allCountryIds);
        $countriesById = [];
        foreach ($countries as $country) {
            $countriesById[$country->id()] = $country;
        }

        $allCountries = $this->countryRepo->all();
        $activeFilters = [];

        if($filters['name'] !== ''){
            $activeFilters[] = ['key' => 'name', 'label' => 'Имя: «' . $filters['name'] . '»'];
        }

        if ($filters['country_id'] > 0) {
            $countryName = '?';
            foreach ($allCountries as $c) {
                if ($c->id() === $filters['country_id']) {
                    $countryName = $c->name();

                    break;
                }
            }
            $activeFilters[] = ['key' => 'country_id', 'label' => 'Страна: ' . $countryName];
        }
        if ($filters['year_from'] !== null || $filters['year_to'] !== null) {
            $label = 'Годы: ' . ($filters['year_from'] !== null ? $filters['year_from'] : '…')
                . '–' . ($filters['year_to'] !== null ? $filters['year_to'] : '…');
            $activeFilters[] = ['key' => 'year', 'label' => $label];
        }
        $breadcrumbs = [['label' => 'Авторы', 'url' => null]];

        $data = [
            'authors' => $authors,
            'title' => $title,
            'total' => $total,
            'filters' => $filters,
            'activeFilters' => $activeFilters,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'countriesById' => $countriesById,
            'allCountries' => $allCountries,
            'sort' => $sort,
            'dir' => $dir,
            'breadcrumbs' => $breadcrumbs,
        ];

        $content = render('author/index', $data);

        require BASE_PATH . '/src/Presentation/View/layout.php';
    }
    public function show(int $id): void {
        $author = $this->authorRepo->findById($id);
        if($author === null){
            http_response_code(404);
            echo '<h1>Автор не найден</h1>';
            echo '<a href="/books">К списку авторов</a>';
            return;
        }
        $books = $this->bookRepo->findByAuthorId($id);

        $title = $author->name();

        $country = $author->countryId() !== null
            ? $this->countryRepo->findById($author->countryId())
            : null;
        $breadcrumbs = [
            ['label' => 'Авторы', 'url' => '/authors'],
            ['label' => $author->name(), 'url' => null],
        ];
        $data = [
            'author' => $author,
            'title' => $title,
            'country' => $country,
            'booksByAuthor' => $books,
            'breadcrumbs' => $breadcrumbs,
        ];
        $content = render('author/show', $data);

        require BASE_PATH . '/src/Presentation/View/layout.php';
    }
    public function create(): void{

        $title = 'Добавить автора';
        $breadcrumbs = [
            ['label' => 'Авторы', 'url' => '/authors'],
            ['label' => 'Добавить автора', 'url' => null],
        ];
        $data = [
            'author' => null,
            'title' => $title,
            'countries' => $this->countryRepo->all(),
            'breadcrumbs' => $breadcrumbs,
            'errors' => []
        ];

        $content = render('author/form', $data);

        require BASE_PATH . '/src/Presentation/View/layout.php';
    }
    public function store(): void{

        $name = $_POST['name'] ?? '';


        $description = $_POST['description'] ?? null;
        $birthYear = ($_POST['birth_year'] ?? '') !== '' ? (int) $_POST['birth_year'] : null;
        $deathYear = ($_POST['death_year'] ?? '') !== '' ? (int) $_POST['death_year'] : null;
        $countryId = ($_POST['country_id'] ?? '') !== '' ? (int) $_POST['country_id'] : null;
        $errors = [];

        $photoPath = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $photoPath = $this->imageService->saveAuthorPhoto($_FILES['photo']);
        }

        try {
            $author = Author::create(
                name: $name,
                birthYear: $birthYear,
                deathYear: $deathYear,
                countryId: $countryId,
                photoPath: $photoPath,
                description: $description,
            );
        }catch (\InvalidArgumentException $e){
            $errors[] = $e->getMessage();
        }
        if ($errors !== []) {

            $title = 'Добавить автора';

            $data = [
                'author' => null,
                'title' => $title,
                'errors' => $errors,
                'old' => $_POST,
            ];
            $content = render('author/form', $data);

            require BASE_PATH . '/src/Presentation/View/layout.php';

            return;
        }
        $this->authorRepo->save($author);
        header('Location: /authors');

        exit;
    }
    public function edit(int $id): void{
        $author = $this->authorRepo->findById($id);

        if ($author === null) {
            http_response_code(404);
            echo '<h1>Автор не найден</h1>';
            echo '<a href="/authors">К списку авторов</a>';
            return;
        }
        $title = 'Редактировать автора';
        $breadcrumbs = [
            ['label' => 'Книги', 'url' => '/authors'],
            ['label' => $author->name(), 'url' => '/authors/' . $author->id()],
            ['label' => 'Редактировать', 'url' => null],
        ];
        $data = [
            'author' => $author,
            'title' => $title,
            'countries' => $this->countryRepo->all(),
            'breadcrumbs' => $breadcrumbs,
            'errors' => []
        ];

        $content = render('author/form', $data);

        require BASE_PATH . '/src/Presentation/View/layout.php';

    }
    public function update(int $id): void{
        $author = $this->authorRepo->findById($id);

        if ($author === null) {
            http_response_code(404);
            echo '<h1>Автор не найден</h1>';
            echo '<a href="/authors">К списку автор</a>';
            return;
        }

        $name = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        $birthYear = ($_POST['birth_year'] ?? '') !== '' ? (int) $_POST['birth_year'] : null;
        $deathYear = ($_POST['death_year'] ?? '') !== '' ? (int) $_POST['death_year'] : null;
        $countryId = ($_POST['country_id'] ?? '') !== '' ? (int) $_POST['country_id'] : null;

        $photoPath = $author->photoPath();

        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $oldPhotoPath = $author->photoPath();
            $photoPath = $this->imageService->saveAuthorPhoto($_FILES['photo']);

            if ($oldPhotoPath !== null) {
                $oldFile = BASE_PATH . '/public/' . $oldPhotoPath;
                if (is_file($oldFile)) {
                    unlink($oldFile);
                }
            }
        }

        $errors = [];

        try {
            $author->rename($name);
            $author->changeDescription($description);
            $author->changeLifeYears($birthYear, $deathYear);
            $author->changeCountry($countryId);
            $author->changePhotoPath($photoPath);

        }catch (\InvalidArgumentException $e){
            $errors[] = $e->getMessage();
        }
        if ($errors !== []) {

            $title = 'Редактировать автора';

            $data = [
                'author' => $author,
                'title' => $title,
                'errors' => $errors,
                'old' => $_POST,
            ];
            $content = render('author/form', $data);

            require BASE_PATH . '/src/Presentation/View/layout.php';

            return;
        }
        $this->authorRepo->save($author);
        header('Location: /authors/' . $author->id());

        exit;
    }
    public function delete(int $id): void{
        $author = $this->authorRepo->findById($id);

        if ($author === null) {
            http_response_code(404);
            echo '<h1>Автор не найден</h1>';
            echo '<a href="/authors">К списку авторов</a>';
            return;
        }
        $this->authorRepo->delete($author);

        header('Location: /authors');

        exit;
    }
}