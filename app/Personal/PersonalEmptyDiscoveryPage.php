<?php

declare(strict_types=1);

namespace App\Personal;

use App\Integrations\Tmdb\TmdbMedia;

final readonly class PersonalEmptyDiscoveryPage
{
    /** @param list<TmdbMedia> $items @param array<string,string> $posterUrls */
    public function __construct(public array $items, public array $posterUrls)
    {
    }

    public function posterUrl(TmdbMedia $media): ?string
    {
        return $this->posterUrls[$media->mediaType . ':' . $media->sourceId] ?? null;
    }
}
