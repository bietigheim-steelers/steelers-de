<?php

declare(strict_types=1);

namespace App\Gameday\Opponent;

use App\Utils\ApiDEL;

/**
 * DEL: league-team-stats/{Jahr}/{Liga}/{Team-ID}.json – die ID ist die aus der Tabelle.
 */
class DelProvider extends AbstractProvider
{
    public function api(): string
    {
        return 'del';
    }

    public function fetch(array $round, int $teamId): array
    {
        $data = $this->get(ApiDEL::API_URL.'league-team-stats/'.$round['year'].'/'.$round['league'].'/'.$teamId.'.json');
        $roster = [];
        $scorers = [];
        $sum = static fn (mixed $v): int => \is_array($v) ? (int) ($v['home'] ?? 0) + (int) ($v['away'] ?? 0) : (int) $v;

        foreach (self::list($data) as $player) {
            $row = $this->player(
                $player['jersey'] ?? '',
                ($player['firstname'] ?? '').' '.($player['surname'] ?? ''),
                $player['position'] ?? '',
                $player['nationalityShort'] ?? '',
            );
            $roster[] = $row;

            if ($stats = $player['statistics'] ?? null) {
                $scorers[] = $this->scorer($row, $stats['games'] ?? 0, $sum($stats['goals'] ?? 0), $sum($stats['assists'] ?? 0), $sum($stats['points'] ?? 0));
            }
        }

        return $this->result($roster, $scorers);
    }
}
