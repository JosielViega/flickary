<?php

declare(strict_types=1);

namespace Tests;

use App\Integrations\Tmdb\TmdbCatalog;
use App\Integrations\Tmdb\TmdbDiscoveryCatalog;
use App\Integrations\Tmdb\TmdbException;
use App\Integrations\Tmdb\TmdbImageConfiguration;
use App\Integrations\Tmdb\TmdbMedia;
use App\Media\TmdbSnapshotImageService;
use App\Personal\PersonalDateLabel;
use App\Personal\PersonalEmptyDiscoveryService;
use App\Personal\PersonalFilterUrl;
use PHPUnit\Framework\TestCase;

final class PersonalJourneyPresentationTest extends TestCase
{
    public function testFilterUrlsCombineValuesAndResetPagination(): void
    {
        self::assertSame('/minha-lista?status=watching&tipo=series', PersonalFilterUrl::build('/minha-lista', [
            'status' => 'watching', 'tipo' => 'series', 'page' => 1,
        ]));
        self::assertSame('/agenda', PersonalFilterUrl::build('/agenda', ['tipo' => 'todos', 'page' => '1']));
        self::assertSame('/historico?tipo=anime&page=2', PersonalFilterUrl::build('/historico', [
            'tipo' => 'anime', 'page' => 2,
        ]));
        self::assertSame('/rota?rating=1', PersonalFilterUrl::build('/rota', ['rating' => 1]));
    }

    public function testPersonalDateLabelsCoverPresentFutureAndPast(): void
    {
        $today = '2026-12-07';
        self::assertSame('Atrasados', PersonalDateLabel::scheduleGroup('2026-12-06', $today));
        self::assertSame('Hoje', PersonalDateLabel::scheduleGroup($today, $today));
        self::assertSame('Amanhã', PersonalDateLabel::scheduleGroup('2026-12-08', $today));
        self::assertSame('Atrasado', PersonalDateLabel::scheduleBadge('2026-12-06', $today));
        self::assertSame('Ontem', PersonalDateLabel::historyGroup('2026-12-06', $today));
        self::assertSame('1 de dezembro', PersonalDateLabel::historyGroup('2026-12-01', $today));
        self::assertSame('1 de dezembro de 2025', PersonalDateLabel::historyGroup('2025-12-01', $today));
    }

    public function testAgendaAndHistoryKeepMutableActionsInsideDisclosure(): void
    {
        foreach (['schedule.php', 'history.php'] as $view) {
            $markup = file_get_contents(dirname(__DIR__) . '/resources/views/pages/' . $view);
            self::assertIsString($markup);
            self::assertStringContainsString('<details class="context-actions">', $markup);
            self::assertStringContainsString('context-actions__panel', $markup);
            self::assertStringContainsString('method="post"', $markup);
            self::assertStringContainsString('$csrf->field()', $markup);
        }
    }

    public function testEmptyDiscoveryFiltersAndLimitsTrendingWithOneImageConfiguration(): void
    {
        $results = [
            $this->media(1, 'movie'),
            $this->media(2, 'series'),
            $this->media(2, 'series'),
            $this->media(3, 'person'),
            $this->media(4, 'movie', true),
        ];
        for ($id = 5; $id <= 14; $id++) { $results[] = $this->media($id, $id % 2 === 0 ? 'series' : 'movie'); }

        $discovery = $this->createMock(TmdbDiscoveryCatalog::class);
        $discovery->expects(self::once())->method('trendingAll')->willReturn([
            'page' => 1, 'total_pages' => 1, 'total_results' => count($results), 'results' => $results,
        ]);
        $catalog = $this->createMock(TmdbCatalog::class);
        $catalog->expects(self::once())->method('configuration')->willReturn(new TmdbImageConfiguration(
            'https://image.tmdb.test/t/p/', ['w342'], ['w780'],
        ));

        $page = (new PersonalEmptyDiscoveryService($discovery, new TmdbSnapshotImageService($catalog)))->page();

        self::assertCount(10, $page->items);
        self::assertSame([1, 2, 5, 6, 7, 8, 9, 10, 11, 12], array_map(static fn (TmdbMedia $media): int => $media->sourceId, $page->items));
        self::assertSame('https://image.tmdb.test/t/p/w342/1.jpg', $page->posterUrl($page->items[0]));
    }

    public function testEmptyDiscoveryFailsClosedWithoutLoadingImageConfiguration(): void
    {
        $discovery = $this->createMock(TmdbDiscoveryCatalog::class);
        $discovery->method('trendingAll')->willThrowException(new TmdbException('transport'));
        $catalog = $this->createMock(TmdbCatalog::class);
        $catalog->expects(self::never())->method('configuration');

        $page = (new PersonalEmptyDiscoveryService($discovery, new TmdbSnapshotImageService($catalog)))->page();

        self::assertSame([], $page->items);
        self::assertSame([], $page->posterUrls);
    }

    private function media(int $id, string $type, bool $adult = false): TmdbMedia
    {
        return new TmdbMedia('tmdb', $type, $id, 'Título ' . $id, null, null, '2026-01-01', 2026, '/' . $id . '.jpg', null, 8.0, 100, 20.0, [], 'pt', $adult);
    }
}
