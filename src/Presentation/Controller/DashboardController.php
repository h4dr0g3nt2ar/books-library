<?php

declare(strict_types=1);

namespace App\Presentation\Controller;

use App\Infrastructure\Database\PdoBookRepository;
use App\Infrastructure\Database\PdoAuthorRepository;
use App\Infrastructure\Database\PdoCountryRepository;
use App\Infrastructure\Database\PdoLocationRepository;
use App\Infrastructure\Database\PdoPublisherRepository;
use App\Infrastructure\Database\PdoSeriesRepository;
use App\Infrastructure\Database\PdoTranslatorRepository;
use App\Infrastructure\Database\PdoTagRepository;

class DashboardController
{
    public function __construct(
        private readonly PdoBookRepository $bookRepo,
        private readonly PdoAuthorRepository $authorRepo,
        private readonly PdoPublisherRepository $publisherRepo,
        private readonly PdoSeriesRepository $seriesRepo,
        private readonly PdoCountryRepository $countryRepo,
        private readonly PdoTagRepository $tagRepo,
        private readonly PdoTranslatorRepository $translatorRepo,
        private readonly PdoLocationRepository $locationRepo,
    ) {}

    public function index(): void{
        $counts = [
            'books' => $this->bookRepo->count(),
            'authors' => $this->authorRepo->count(),
            'publishers' => $this->publisherRepo->count(),
            'series' => $this->seriesRepo->count(),
            'countries' => $this->countryRepo->count(),
            'tags' => $this->tagRepo->count(),
            'translators' => $this->translatorRepo->count(),
        ];

        $recentBooks = $this->bookRepo->findRecent(5);

        $authorIds = [];
        foreach($recentBooks as $book) {
            $authorIds = array_merge($authorIds, $book->authorIds());
        }
        $authorIds = array_unique($authorIds);

        $authors = $authorIds === [] ? [] : $this->authorRepo->findByIds($authorIds);
        $authorsById = [];
        foreach($authors as $author){
            $authorsById[$author->id()] = $author;
        }

        $content = render('dashboard', [
            'counts' => $counts,
            'recentBooks' => $recentBooks,
            'authorsById' => $authorsById,
            'title' => 'Главная',
        ]);
        require BASE_PATH . '/src/Presentation/View/layout.php';

    }
}