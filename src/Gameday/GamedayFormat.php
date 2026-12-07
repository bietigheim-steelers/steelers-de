<?php

declare(strict_types=1);

namespace App\Gameday;

/**
 * Deutsche Datumsangaben in der Zeitzone der Halle.
 */
final class GamedayFormat
{
    private const WEEKDAYS = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];
    private const MONTHS = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];

    /**
     * @return array{timestamp: int, weekday: string, short: string, dayMonth: string, long: string, time: string}
     */
    public static function date(int $timestamp): array
    {
        $date = (new \DateTimeImmutable('@'.$timestamp))->setTimezone(new \DateTimeZone('Europe/Berlin'));
        $weekday = self::WEEKDAYS[(int) $date->format('w')];

        return [
            'timestamp' => $timestamp,
            'weekday' => $weekday,
            'short' => substr($weekday, 0, 2).'.',
            'dayMonth' => $date->format('d.m.'),
            'long' => $weekday.', '.$date->format('j').'. '.self::MONTHS[(int) $date->format('n')].' '.$date->format('Y'),
            'time' => $date->format('H:i'),
        ];
    }

    /**
     * "Saison 2026/2027" -> "2026/27"
     */
    public static function season(string $season): string
    {
        if (preg_match('#(\d{4})\s*/\s*(?:\d{2})?(\d{2})\b#', $season, $m)) {
            return $m[1].'/'.$m[2];
        }

        return preg_match('#\b(\d{2})\s*/\s*(\d{2})\b#', $season, $m) ? '20'.$m[1].'/'.$m[2] : trim($season);
    }
}
