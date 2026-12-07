<?php

declare(strict_types=1);

namespace App\Personal;

final class PersonalDateLabel
{
    private const MONTHS = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
    private const WEEKDAYS = [0 => 'Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];

    public static function scheduleGroup(string $date, string $today): string
    {
        if ($date < $today) { return 'Atrasados'; }
        if ($date === $today) { return 'Hoje'; }
        if ($date === (new \DateTimeImmutable($today))->modify('+1 day')->format('Y-m-d')) { return 'Amanhã'; }
        $value = new \DateTimeImmutable($date);
        return self::WEEKDAYS[(int) $value->format('w')] . ', ' . $value->format('j') . ' ' . mb_substr(self::MONTHS[(int) $value->format('n')], 0, 3);
    }

    public static function scheduleBadge(string $date, string $today): string
    {
        if ($date < $today) { return 'Atrasado'; }
        if ($date === $today) { return 'Hoje'; }
        if ($date === (new \DateTimeImmutable($today))->modify('+1 day')->format('Y-m-d')) { return 'Amanhã'; }
        $value = new \DateTimeImmutable($date);
        return $value->format('j') . ' ' . mb_strtoupper(mb_substr(self::MONTHS[(int) $value->format('n')], 0, 3));
    }

    public static function historyGroup(string $date, string $today): string
    {
        if ($date === $today) { return 'Hoje'; }
        if ($date === (new \DateTimeImmutable($today))->modify('-1 day')->format('Y-m-d')) { return 'Ontem'; }
        $value = new \DateTimeImmutable($date);
        $label = $value->format('j') . ' de ' . self::MONTHS[(int) $value->format('n')];
        return $value->format('Y') === (new \DateTimeImmutable($today))->format('Y') ? $label : $label . ' de ' . $value->format('Y');
    }
}
