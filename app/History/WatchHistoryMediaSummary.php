<?php

declare(strict_types=1);

namespace App\History;

final readonly class WatchHistoryMediaSummary
{
    public function __construct(public int $count, public ?string $lastWatchedOn)
    {
    }
}
