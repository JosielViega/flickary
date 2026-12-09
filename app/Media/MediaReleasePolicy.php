<?php

declare(strict_types=1);

namespace App\Media;

use App\Integrations\Tmdb\TmdbEpisode;
use App\Integrations\Tmdb\TmdbMediaDetails;
use App\Integrations\Tmdb\TmdbMedia;
use Closure;
use DateTimeImmutable;

final class MediaReleasePolicy
{
    private readonly Closure $today;

    public function __construct(?Closure $today = null)
    {
        $this->today = $today ?? static fn (): DateTimeImmutable => new DateTimeImmutable('today');
    }

    public function details(TmdbMediaDetails $details): MediaReleaseState
    {
        $date = $this->date($details->releaseDate);
        if ($date !== null) {
            return $date > ($this->today)()
                ? MediaReleaseState::Upcoming
                : MediaReleaseState::Released;
        }

        if ($details->releaseDate !== null) {
            return MediaReleaseState::Unknown;
        }

        $status = mb_strtolower(trim((string) $details->status));
        return in_array($status, ['released', 'returning series', 'ended'], true)
            ? MediaReleaseState::Released
            : MediaReleaseState::Unknown;
    }

    public function episode(TmdbEpisode $episode): MediaReleaseState
    {
        $date = $this->date($episode->airDate);
        if ($date === null) {
            return MediaReleaseState::Unknown;
        }

        return $date > ($this->today)()
            ? MediaReleaseState::Upcoming
            : MediaReleaseState::Released;
    }

    public function media(TmdbMedia $media): MediaReleaseState
    {
        $date = $this->date($media->releaseDate);
        if ($date === null) {
            return MediaReleaseState::Unknown;
        }
        return $date > ($this->today)() ? MediaReleaseState::Upcoming : MediaReleaseState::Released;
    }

    public function isWatchDateAllowed(?string $releaseDate, string $watchedOn): bool
    {
        $release = $this->date($releaseDate);
        $watched = $this->date($watchedOn);
        return $watched !== null && ($release === null || $watched >= $release);
    }

    public function validDate(?string $value): ?string
    {
        return $this->date($value)?->format('Y-m-d');
    }

    private function date(?string $value): ?DateTimeImmutable
    {
        if ($value === null || preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) !== 1) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if (!$date instanceof DateTimeImmutable || (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return null;
        }
        return $date;
    }
}
