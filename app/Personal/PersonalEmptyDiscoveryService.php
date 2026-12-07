<?php

declare(strict_types=1);

namespace App\Personal;

use App\Integrations\Tmdb\TmdbDiscoveryCatalog;
use App\Integrations\Tmdb\TmdbException;
use App\Integrations\Tmdb\TmdbMedia;
use App\Media\TmdbSnapshotImageService;

final class PersonalEmptyDiscoveryService
{
    public function __construct(private readonly TmdbDiscoveryCatalog $discovery, private readonly TmdbSnapshotImageService $images)
    {
    }

    public function page(): PersonalEmptyDiscoveryPage
    {
        try { $results = $this->discovery->trendingAll()['results']; }
        catch (TmdbException) { return new PersonalEmptyDiscoveryPage([], []); }
        $items = [];
        $seen = [];
        foreach ($results as $media) {
            if (!$media instanceof TmdbMedia || $media->adult === true || !in_array($media->mediaType, ['movie', 'series'], true)) { continue; }
            $key = $media->mediaType . ':' . $media->sourceId;
            if (isset($seen[$key])) { continue; }
            $seen[$key] = true;
            $items[] = $media;
            if (count($items) === 10) { break; }
        }
        $urls = [];
        foreach ($items as $media) {
            $url = $this->images->poster($media->posterPath);
            if ($url !== null) { $urls[$media->mediaType . ':' . $media->sourceId] = $url; }
        }
        return new PersonalEmptyDiscoveryPage($items, $urls);
    }
}
