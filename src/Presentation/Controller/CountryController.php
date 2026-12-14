<?php

declare(strict_types=1);

namespace App\Presentation\Controller;
use App\Domain\Country\Country;
use App\Infrastructure\Database\PdoCountryRepository;
final class CountryController
{
    public function __construct(
        private readonly PdoCountryRepository $countryRepo
    ){ }
    public function index(): void{

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        $countries = $this->countryRepo->all($perPage, $offset);
        $total = $this->countryRepo->count();

        $totalPages = (int) ceil($total / $perPage);

        $title = 'Список стран';

        $breadcrumbs = [['label' => 'Страны', 'url' => null]];

        $data = [
            'countries' => $countries,
            'title' => $title,
            'total' => $total,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'breadcrumbs' => $breadcrumbs,
        ];

        $content = render('country/index', $data);

        require BASE_PATH . '/src/Presentation/View/layout.php';
    }
    public function create(): void{
        $title = 'Добавить страну';

        $breadcrumbs = [
            ['label' => 'Страны', 'url' => '/countries'],
            ['label' => 'Добавить страну', 'url' => null],
        ];

        $data = [
            'country' => null,
            'title' => $title,
            'breadcrumbs' => $breadcrumbs,
            'errors' => []
        ];

        $content = render('country/form', $data);

        require BASE_PATH . '/src/Presentation/View/layout.php';
    }
    public function store(): void{

        $title = $_POST['name'] ?? '';

        $errors = [];

        try {
            $country = Country::create(
                name: $title,
            );
        }catch (\InvalidArgumentException $e){
            $errors[] = $e->getMessage();
        }
        if ($errors !== []) {
            $title = 'Добавить страну';

            $data = [
                'country' => null,
                'title' => $title,
                'errors' => $errors,
                'old' => $_POST,
            ];
            $content = render('country/form', $data);

            require BASE_PATH . '/src/Presentation/View/layout.php';

            return;
        }
        $this->countryRepo->save($country);
        header('Location: /countries');

        exit;
    }
    public function edit(int $id): void{
        $country = $this->countryRepo->findById($id);
        if ($country === null) {
            http_response_code(404);
            echo '<h1>Страна не найдена</h1>';
            echo '<a href="/countries">К списку стран</a>';
            return;
        }
        $title = 'Редактировать страну';

        $breadcrumbs = [
            ['label' => 'Страны', 'url' => '/countries'],
            ['label' => $country->name(), 'url' => '/countries/' . $country->id()],
            ['label' => 'Редактировать', 'url' => null],
        ];

        $data = [
            'country' => $country,
            'title' => $title,
            'breadcrumbs' => $breadcrumbs,
            'errors' => []
        ];

        $content = render('country/form', $data);

        require BASE_PATH . '/src/Presentation/View/layout.php';
    }
    public function update(int $id): void{
        $country = $this->countryRepo->findById($id);
        if ($country === null) {
            http_response_code(404);
            echo '<h1>Страна не найдена</h1>';
            echo '<a href="/countries">К списку стран</a>';
            return;
        }
        $name = trim($_POST['name'] ?? '');
        $errors = [];

        try{
            $country->rename($name);
        }catch(\InvalidArgumentException $e){
            $errors[] = $e->getMessage();
        }
        if ($errors !== []) {
            $title = 'Редактировать страну';

            $data = [
                'country' => $country,
                'title' => $title,
                'errors' => $errors
            ];

            $content = render('country/form', $data);

            require BASE_PATH . '/src/Presentation/View/layout.php';

            return;
        }else{
            $this->countryRepo->save($country);
            header('Location: /countries'); exit;
        }
    }
    public function delete(int $id): void{
        $country = $this->countryRepo->findById($id);
        if ($country === null) {
            http_response_code(404);
            echo '<h1>Страна не найдена</h1>';
            echo '<a href="/countries">К списку стран</a>';
            return;
        }
        $this->countryRepo->delete($country);
        header('Location: /countries');
        exit;
    }
}