<?php

declare(strict_types=1);

namespace Tests;

use App\Integrations\Tmdb\TmdbEpisode;
use App\Integrations\Tmdb\TmdbMedia;
use App\Integrations\Tmdb\TmdbMediaDetails;
use App\Media\MediaReleasePolicy;
use App\Media\MediaReleaseState;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MediaReleasePolicyTest extends TestCase
{
    private MediaReleasePolicy $policy;

    protected function setUp(): void
    {
        $this->policy = new MediaReleasePolicy(static fn (): \DateTimeImmutable => new \DateTimeImmutable('2028-03-01 18:00:00', new \DateTimeZone('America/Sao_Paulo')));
    }

    #[DataProvider('datedStates')]
    public function testDatesHaveStableReleaseBoundaries(?string $date, MediaReleaseState $expected): void
    {
        self::assertSame($expected, $this->policy->details($this->details($date)));
        self::assertSame($expected, $this->policy->episode(new TmdbEpisode(1, 1, 1, 'Pilot', null, $date, 45, null)));
        self::assertSame($expected, $this->policy->media(new TmdbMedia('tmdb', 'movie', 1, 'Movie', null, null, $date, null, null, null, null, null, null, [], 'en', false)));
    }

    public static function datedStates(): array
    {
        return [
            'yesterday' => ['2028-02-29', MediaReleaseState::Released],
            'today' => ['2028-03-01', MediaReleaseState::Released],
            'tomorrow' => ['2028-03-02', MediaReleaseState::Upcoming],
            'missing' => [null, MediaReleaseState::Unknown],
            'invalid' => ['2028-02-31', MediaReleaseState::Unknown],
        ];
    }

    public function testReliableSeriesStatusCanReleaseUnknownPremiereDate(): void
    {
        self::assertSame(MediaReleaseState::Released, $this->policy->details($this->details(null, 'Returning Series')));
        self::assertSame(MediaReleaseState::Unknown, $this->policy->details($this->details(null, 'Planned')));
    }

    public function testSeriesAlreadyPremieredRemainsReleasedWhileInProduction(): void
    {
        $series = new TmdbMediaDetails('tmdb', 'series', 2, 'Series', null, null, null, '2027-10-01', 2027, null, null, [], null, null, null, 'en', false, 'Returning Series', null, 3, 20, null, true);
        self::assertSame(MediaReleaseState::Released, $this->policy->details($series));
    }

    public function testWatchDateCannotPrecedeKnownRelease(): void
    {
        self::assertFalse($this->policy->isWatchDateAllowed('2028-03-01', '2028-02-29'));
        self::assertTrue($this->policy->isWatchDateAllowed('2028-03-01', '2028-03-01'));
        self::assertTrue($this->policy->isWatchDateAllowed(null, '2028-03-01'));
    }

    private function details(?string $date, ?string $status = null): TmdbMediaDetails
    {
        return new TmdbMediaDetails('tmdb', 'movie', 1, 'Movie', null, null, null, $date, null, null, null, [], null, null, null, 'en', false, $status, null, null, null, null, null);
    }
}
