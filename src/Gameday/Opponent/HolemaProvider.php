<?php

declare(strict_types=1);

namespace App\Gameday\Opponent;

use App\Utils\ApiHolema;

/**
 * DEL2. Die Aufrufe mit Team-ID (roster.json/{Runde}/{Team}) beantwortet die API mit unserem Schlüssel
 * nur für die Steelers (403 für andere Teams). playerstats.json/{Runde} liefert dagegen alle Spieler
 * der Liga samt Team; daraus entstehen Kader und Topscorer in einem Aufruf.
 */
class HolemaProvider extends AbstractProvider
{
    public function api(): string
    {
        return 'holema';
    }

    public function fetch(array $round, int $teamId): array
    {
        $data = $this->get(ApiHolema::API_URL.'playerstats.json/'.$round['standingsid'], [
            'headers' => ['apikey' => (string) $round['apikey']],
        ]);

        $roster = [];
        $scorers = [];

        foreach (self::list($data['playerstats']['players']['player'] ?? null) as $player) {
            if ((int) ($player['team']['@id'] ?? 0) !== $teamId) {
                continue;
            }

            $row = $this->player(
                $player['jersey'] ?? '',
                ($player['firstname'] ?? '').' '.($player['lastname'] ?? ''),
                $player['position'] ?? '',
                $player['rosterinfo']['nationality'] ?? '',
            );
            $scorers[] = $this->scorer($row, $player['games'] ?? 0, $player['goals'] ?? 0, $player['assists'] ?? 0, $player['points'] ?? 0);

            // Abgegangene Spieler behalten ihre Punkte, gehören aber nicht mehr in den Kader
            if (($player['active'] ?? 'True') !== 'False') {
                $roster[] = $row;
            }
        }

        return $this->result($roster, $scorers);
    }
}
