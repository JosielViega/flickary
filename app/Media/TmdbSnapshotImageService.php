<?php

declare(strict_types=1);

namespace App\Media;

use App\Integrations\Tmdb\TmdbCatalog;
use App\Integrations\Tmdb\TmdbException;
use App\Integrations\Tmdb\TmdbImageConfiguration;
use App\Integrations\Tmdb\TmdbImageSizeSelector;
use App\Integrations\Tmdb\TmdbImageUrlBuilder;

final class TmdbSnapshotImageService
{
    private bool $loaded = false;
    private ?TmdbImageConfiguration $configuration = null;

    public function __construct(private readonly TmdbCatalog $catalog)
    {
    }

    public function poster(?string $path): ?string
    {
        if ($path === null) { return null; }
        $configuration = $this->configuration();
        if ($configuration === null) { return null; }
        $size = (new TmdbImageSizeSelector())->compactPoster($configuration->posterSizes);
        return $size === null ? null : (new TmdbImageUrlBuilder($configuration))->posterUrl($path, $size);
    }

    public function backdrop(?string $path): ?string
    {
        if ($path === null) { return null; }
        $configuration = $this->configuration();
        if ($configuration === null) { return null; }
        $size = (new TmdbImageSizeSelector())->backdrop($configuration->backdropSizes);
        return $size === null ? null : (new TmdbImageUrlBuilder($configuration))->backdropUrl($path, $size);
    }

    /** @param iterable<object> $items @return array<int,string> */
    public function posters(iterable $items): array
    {
        $urls = [];
        foreach ($items as $item) {
            if (!isset($item->id) || !property_exists($item, 'posterPath')) { continue; }
            $url = $this->poster($item->posterPath);
            if ($url !== null) { $urls[(int) $item->id] = $url; }
        }
        return $urls;
    }

    private function configuration(): ?TmdbImageConfiguration
    {
        if ($this->loaded) { return $this->configuration; }
        $this->loaded = true;
        try { $this->configuration = $this->catalog->configuration(); }
        catch (TmdbException) { $this->configuration = null; }
        return $this->configuration;
    }
}
