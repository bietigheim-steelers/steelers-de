<?php

declare(strict_types=1);

namespace App\Matchcenter;

/**
 * Entscheidet, ob ein Spiel jetzt bei der Live-Daten-API abgefragt wird. Die API soll so selten wie
 * moeglich angefragt werden: ausserhalb der Spielfenster gar nicht.
 */
class PollSchedule
{
    public const PREVIEW_FROM = 26 * 3600;
    public const PREGAME_FROM = 2 * 3600;
    /** Notbremse: danach wird auch ohne "Beendet" nicht mehr abgefragt. */
    public const GIVE_UP_AFTER = 4 * 3600;
    /** Nachfragen nach Spielende fuer Korrekturen, die letzte schliesst das Spiel ab. */
    public const FOLLOW_UPS = [300, 1800];

    /** Der Cron laeuft nicht auf die Sekunde genau. */
    private const TOLERANCE = 10;

    /**
     * @param array<string, mixed>|null $row Zeile aus tl_matchcenter
     */
    public function isDue(int $now, int $start, ?array $row): bool
    {
        $fetchedAt = (int) ($row['fetchedAt'] ?? 0);
        $failures = (int) ($row['failures'] ?? 0);

        if ((int) ($row['finalAt'] ?? 0) > 0 || $now < $start - self::PREVIEW_FROM || $now > $start + self::GIVE_UP_AFTER) {
            return false;
        }

        $backoff = $failures < 3 ? 0 : min(600, 60 * $failures);
        if ($fetchedAt > 0 && $now - $fetchedAt < $backoff - self::TOLERANCE) {
            return false;
        }

        $finishedAt = (int) ($row['finishedAt'] ?? 0);
        if ($finishedAt > 0) {
            foreach (self::FOLLOW_UPS as $delay) {
                if ($fetchedAt < $finishedAt + $delay && $now >= $finishedAt + $delay - self::TOLERANCE) {
                    return true;
                }
            }

            return false;
        }

        $state = (string) ($row['state'] ?? '');
        if ($state !== 'live' && $now < $start - self::PREGAME_FROM) {
            // einmalige Vorschau; nach Fehlschlaegen stuendlich erneut, bis Daten da sind
            return $state === '' && $now - $fetchedAt >= 3600 - self::TOLERANCE;
        }

        if ($state === 'live' || $now >= $start) {
            $interval = 60;
        } elseif ($now >= $start - 3600) {
            $interval = !empty($row['lineupComplete']) ? 300 : 120;
        } else {
            $interval = 300;
        }

        return $now - $fetchedAt >= $interval - self::TOLERANCE;
    }
}
