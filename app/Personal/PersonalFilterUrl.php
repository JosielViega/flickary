<?php

declare(strict_types=1);

namespace App\Personal;

final class PersonalFilterUrl
{
    /** @param array<string,null|int|string> $filters */
    public static function build(string $path, array $filters): string
    {
        $query = array_filter(
            $filters,
            static fn (mixed $value, string $key): bool => $value !== null
                && $value !== ''
                && $value !== 'todos'
                && !($key === 'page' && (string) $value === '1'),
            ARRAY_FILTER_USE_BOTH,
        );
        return $path . ($query === [] ? '' : '?' . http_build_query($query));
    }
}
