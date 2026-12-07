<?php

declare(strict_types=1);

namespace App\Profiles;

use App\Social\PublicProfileStatistics;

final readonly class ProfilePresentation
{
    /** @param list<\App\Social\PublicFavorite> $favorites @param array<string,string> $posterUrls */
    public function __construct(
        public PublicProfileStatistics $statistics,
        public array $favorites,
        public array $posterUrls,
    ) {
    }
}
