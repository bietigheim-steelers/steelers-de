<?php

declare(strict_types=1);

namespace App\Matchcenter;

/**
 * Der Holema-Import laeuft nur stuendlich. Solange er ein Spiel noch nicht als beendet fuehrt,
 * liefern /games und /games/{id} Spielstand und Status aus dem Matchcenter. Die Spieltabelle wird
 * dabei nicht veraendert.
 */
class MatchcenterOverlay
{
    /** wie GameSerializer: danach gilt ein Spiel ohne "Beendet" nicht mehr als live */
    private const LIVE_WINDOW = 4 * 3600;

    /**
     * @param array<string, mixed>      $item  Ergebnis von GameSerializer::serialize()
     * @param array<string, mixed>|null $row   Zeile aus tl_matchcenter
     * @param bool                      $ended "ended"-Flag des Imports
     */
    public function apply(array $item, ?array $row, bool $ended, ?int $now = null): array
    {
        if ($ended || $row === null || !\in_array($row['state'], ['live', 'finished'], true)) {
            return $item;
        }

        $score = json_decode((string) $row['payload'], true)['score'] ?? null;
        if (!isset($score['home'], $score['away'])) {
            return $item;
        }

        $started = (new \DateTimeImmutable((string) $item['startsAt']))->getTimestamp();
        $live = $row['state'] === 'live' && ($now ?? time()) - $started <= self::LIVE_WINDOW;

        $item['homeScore'] = $score['home'];
        $item['awayScore'] = $score['away'];
        $item['status'] = $live ? 'live' : 'finished';
        if ($live) {
            $item['resultType'] = null;
        }

        return $item;
    }
}
