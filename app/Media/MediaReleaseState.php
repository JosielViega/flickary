<?php

declare(strict_types=1);

namespace App\Media;

enum MediaReleaseState: string
{
    case Released = 'released';
    case Upcoming = 'upcoming';
    case Unknown = 'unknown';
}
