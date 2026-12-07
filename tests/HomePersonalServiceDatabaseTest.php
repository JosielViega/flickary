<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Database;
use App\History\WatchHistoryEvent;
use App\Home\HomePersonalService;
use App\Integrations\Tmdb\TmdbCatalog;
use App\Integrations\Tmdb\TmdbImageConfiguration;
use App\Integrations\Tmdb\TmdbMediaDetails;
use App\Integrations\Tmdb\TmdbSeasonDetails;
use App\Media\TmdbSnapshotImageService;
use App\Repositories\UserMediaRepository;
use App\Repositories\UserRepository;
use App\Repositories\UserScheduleRepository;
use App\Repositories\WatchHistoryRepository;
use App\Schedule\ScheduleItem;
use PHPUnit\Framework\TestCase;

final class HomePersonalServiceDatabaseTest extends TestCase
{
    private Database $database;

    protected function setUp(): void
    {
        $databaseName = getenv('FLICKARY_TEST_DB_DATABASE');
        if (!is_string($databaseName) || !str_ends_with($databaseName, '_test')) {
            self::markTestSkipped('Disposable Flickary database was not configured.');
        }

        $this->database = new Database([
            'host' => getenv('FLICKARY_TEST_DB_HOST') ?: '127.0.0.1',
            'port' => (int) (getenv('FLICKARY_TEST_DB_PORT') ?: 3306),
            'database' => $databaseName,
            'username' => getenv('FLICKARY_TEST_DB_USERNAME') ?: '',
            'password' => getenv('FLICKARY_TEST_DB_PASSWORD') ?: '',
            'charset' => 'utf8mb4',
        ]);
        $this->clear();
    }

    protected function tearDown(): void
    {
        if (isset($this->database)) {
            $this->clear();
        }
    }

    public function testAuthenticatedHomeReadsPersistedPersonalJourneyWithoutCrossingUsers(): void
    {
        $users = new UserRepository($this->database);
        $media = new UserMediaRepository($this->database);
        $schedule = new UserScheduleRepository($this->database);
        $history = new WatchHistoryRepository($this->database);
        $service = new HomePersonalService(
            $media,
            $schedule,
            $history,
            new TmdbSnapshotImageService(new HomePersonalDatabaseCatalogFake()),
        );
        $owner = $users->create('home.persisted', null);
        $other = $users->create('home.isolated', null);

        $empty = $service->page($owner);
        self::assertSame([], $empty->watching);
        self::assertSame([], $empty->agenda);
        self::assertSame([], $empty->history);

        self::assertTrue($media->create($owner, $this->details(603, 'movie', 'Matrix'), 'watching', false));
        self::assertTrue($media->create($owner, $this->details(1396, 'series', 'Breaking Bad'), 'watching', true));
        self::assertTrue($media->create($other, $this->details(550, 'movie', 'Fight Club'), 'watching', false));
        self::assertTrue($schedule->create($owner, new ScheduleItem(
            'tmdb', 'series', 1396, 0, 0, 'Breaking Bad', 'Breaking Bad', null,
            '2008-01-20', '/breaking-bad.jpg', date('Y-m-d', strtotime('+1 day')), true,
        )));
        self::assertTrue($schedule->create($other, new ScheduleItem(
            'tmdb', 'movie', 550, 0, 0, 'Fight Club', 'Fight Club', null,
            '1999-10-15', '/fight-club.jpg', date('Y-m-d', strtotime('+1 day')), false,
        )));
        self::assertTrue($history->createMovie($owner, WatchHistoryEvent::movie(
            603, 'Matrix', 'The Matrix', '1999-03-31', '/matrix.jpg', 136,
            date('Y-m-d'), '00000000000000000000000000000001', false,
        )));
        self::assertTrue($history->createMovie($other, WatchHistoryEvent::movie(
            550, 'Fight Club', 'Fight Club', '1999-10-15', '/fight-club.jpg', 139,
            date('Y-m-d'), '00000000000000000000000000000002', false,
        )));

        $page = $service->page($owner);

        self::assertSame(['Breaking Bad', 'Matrix'], array_map(
            static fn ($item): string => $item->title,
            $page->watching,
        ));
        self::assertSame(['Breaking Bad'], array_map(static fn ($item): string => $item->title, $page->agenda));
        self::assertSame(['Matrix'], array_map(static fn ($item): string => $item->title, $page->history));
        self::assertCount(2, $page->watchingPosterUrls);
        self::assertCount(2, $page->watchingBackdropUrls);
        self::assertCount(1, $page->agendaPosterUrls);
        self::assertCount(1, $page->historyPosterUrls);
        self::assertStringStartsWith(
            'https://image.tmdb.test/t/p/',
            array_values($page->watchingPosterUrls)[0],
        );
    }

    private function details(int $id, string $type, string $title): TmdbMediaDetails
    {
        return new TmdbMediaDetails(
            'tmdb', $type, $id, $title, $title, null, null, '1999-03-31', 1999,
            '/' . $id . '-poster.jpg', '/' . $id . '-backdrop.jpg', [], null, null,
            null, 'en', false, null, null, null, null, null, null,
        );
    }

    private function clear(): void
    {
        $pdo = $this->database->connection();
        $pdo->exec('DELETE FROM user_schedule');
        $pdo->exec('DELETE FROM watch_history');
        $pdo->exec('DELETE FROM user_series_episode_progress');
        $pdo->exec('DELETE FROM user_media');
        $pdo->exec('DELETE FROM user_external_identities');
        $pdo->exec('DELETE FROM user_profiles');
        $pdo->exec('DELETE FROM users');
    }
}

final class HomePersonalDatabaseCatalogFake implements TmdbCatalog
{
    public function configured(): bool { return true; }
    public function configuration(): TmdbImageConfiguration
    {
        return new TmdbImageConfiguration('https://image.tmdb.test/t/p/', ['w342'], ['w780']);
    }
    public function movieDetails(int $id): TmdbMediaDetails { throw new \LogicException(); }
    public function seriesDetails(int $id): TmdbMediaDetails { throw new \LogicException(); }
    public function seasonDetails(int $seriesId, int $seasonNumber): TmdbSeasonDetails { throw new \LogicException(); }
    public function searchMovies(string $query, int $page = 1): array { return $this->emptyPage(); }
    public function searchSeries(string $query, int $page = 1): array { return $this->emptyPage(); }
    public function discoverAnimeMovies(int $page = 1): array { return $this->emptyPage(); }
    public function discoverAnimeSeries(int $page = 1): array { return $this->emptyPage(); }
    private function emptyPage(): array
    {
        return ['page' => 1, 'total_pages' => 1, 'total_results' => 0, 'results' => []];
    }
}
