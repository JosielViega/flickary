<?php

declare(strict_types=1);

namespace App\Profiles;

use App\Media\TmdbSnapshotImageService;
use App\Social\PublicProfileReader;

final class ProfilePresentationService
{
    public function __construct(
        private readonly PublicProfileReader $profiles,
        private readonly TmdbSnapshotImageService $images,
    ) {
    }

    public function forUser(int $userId): ProfilePresentation
    {
        $favorites = $this->profiles->recentFavorites($userId, 6);
        $posterUrls = [];
        foreach ($favorites as $favorite) {
            $url = $this->images->poster($favorite->posterPath);
            if ($url !== null) {
                $posterUrls[$favorite->mediaType . ':' . $favorite->sourceId] = $url;
            }
        }

        return new ProfilePresentation(
            $this->profiles->statisticsForUser($userId),
            $favorites,
            $posterUrls,
        );
    }
}
