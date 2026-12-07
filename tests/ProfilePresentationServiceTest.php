<?php

declare(strict_types=1);

namespace Tests;

use App\Integrations\Tmdb\TmdbCatalog;
use App\Integrations\Tmdb\TmdbException;
use App\Integrations\Tmdb\TmdbImageConfiguration;
use App\Integrations\Tmdb\TmdbMediaDetails;
use App\Integrations\Tmdb\TmdbSeasonDetails;
use App\Media\TmdbSnapshotImageService;
use App\Profiles\ProfilePresentationService;
use App\Social\PublicFavorite;
use App\Social\PublicProfile;
use App\Social\PublicProfilePage;
use App\Social\PublicProfileReader;
use App\Social\PublicProfileStatistics;
use PHPUnit\Framework\TestCase;

final class ProfilePresentationServiceTest extends TestCase
{
    public function testComposesOnlyRequestedUsersContentWithOneImageConfiguration(): void
    {
        $reader = new ProfilePresentationReaderFake();
        $catalog = new ProfilePresentationCatalogFake();
        $presentation = (new ProfilePresentationService($reader, new TmdbSnapshotImageService($catalog)))->forUser(41);

        self::assertSame([41], $reader->favoriteUserIds);
        self::assertSame([41], $reader->statisticsUserIds);
        self::assertCount(6, $presentation->favorites);
        self::assertSame(1, $catalog->configurationCalls);
        self::assertSame('https://image.example/w342/poster-1.jpg', $presentation->posterUrls['movie:1']);
    }

    public function testImageFailureKeepsStatisticsAndFavoritesAvailable(): void
    {
        $reader = new ProfilePresentationReaderFake();
        $catalog = new ProfilePresentationCatalogFake(true);
        $presentation = (new ProfilePresentationService($reader, new TmdbSnapshotImageService($catalog)))->forUser(7);

        self::assertCount(6, $presentation->favorites);
        self::assertSame(12, $presentation->statistics->libraryItems);
        self::assertSame([], $presentation->posterUrls);
        self::assertSame(1, $catalog->configurationCalls);
    }
}

final class ProfilePresentationReaderFake implements PublicProfileReader
{
    public array $favoriteUserIds = [];
    public array $statisticsUserIds = [];

    public function findByUsername(string $username): ?PublicProfile { return null; }
    public function search(string $query, int $page, int $perPage): PublicProfilePage { return new PublicProfilePage([], 0, $page, $perPage); }
    public function statisticsForUser(int $userId): PublicProfileStatistics
    {
        $this->statisticsUserIds[] = $userId;
        return new PublicProfileStatistics(12, 6, 4, 8.5, 20, 615, 2);
    }
    public function recentFavorites(int $userId, int $limit = 6): array
    {
        $this->favoriteUserIds[] = $userId;
        $favorites = [];
        for ($id = 1; $id <= 8; $id++) {
            $favorites[] = new PublicFavorite('movie', $id, 'Title ' . $id, null, '2026-01-01', '/poster-' . $id . '.jpg', false, 8);
        }
        return array_slice($favorites, 0, $limit);
    }
}

final class ProfilePresentationCatalogFake implements TmdbCatalog
{
    public int $configurationCalls = 0;
    public function __construct(private readonly bool $offline = false) {}
    public function configured(): bool { return true; }
    public function configuration(): TmdbImageConfiguration
    {
        $this->configurationCalls++;
        if ($this->offline) { throw new TmdbException('transport'); }
        return new TmdbImageConfiguration('https://image.example/', ['w185', 'w342'], ['w780']);
    }
    public function movieDetails(int $id): TmdbMediaDetails { throw new TmdbException('unused'); }
    public function seriesDetails(int $id): TmdbMediaDetails { throw new TmdbException('unused'); }
    public function seasonDetails(int $seriesId, int $seasonNumber): TmdbSeasonDetails { throw new TmdbException('unused'); }
    public function searchMovies(string $query, int $page = 1): array { return ['page'=>1,'total_pages'=>1,'total_results'=>0,'results'=>[]]; }
    public function searchSeries(string $query, int $page = 1): array { return ['page'=>1,'total_pages'=>1,'total_results'=>0,'results'=>[]]; }
    public function discoverAnimeMovies(int $page = 1): array { return ['page'=>1,'total_pages'=>1,'total_results'=>0,'results'=>[]]; }
    public function discoverAnimeSeries(int $page = 1): array { return ['page'=>1,'total_pages'=>1,'total_results'=>0,'results'=>[]]; }
}
