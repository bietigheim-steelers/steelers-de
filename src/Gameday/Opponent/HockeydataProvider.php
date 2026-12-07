<?php

declare(strict_types=1);

namespace App\Gameday\Opponent;

use App\Utils\ApiHockeydata;

/** Oberliga */
class HockeydataProvider extends AbstractProvider
{
    public function api(): string
    {
        return 'deb';
    }

    public function fetch(array $round, int $teamId): array
    {
        $data = $this->get(ApiHockeydata::API_URL.'GetTeamDetails', ['query' => [
            'apiKey' => (string) $round['apikey'],
            'referer' => 'deb-online.live', // wie ApiHockeydata::call()
            'divisionId' => $round['standingsid'],
            'teamId' => $teamId,
        ]])['data'] ?? [];

        $roster = [];
        $byId = [];

        foreach (self::list($data['teamRoster'] ?? null) as $player) {
            if (empty($player['id'])) {
                continue;
            }

            // Nachnamen kommen in Großbuchstaben
            $row = $this->player(
                $player['playerJerseyNr'] ?? '',
                ($player['playerFirstname'] ?? '').' '.mb_convert_case((string) ($player['playerLastname'] ?? ''), \MB_CASE_TITLE, 'UTF-8'),
                $player['position'] ?? '',
                $player['nation'] ?? '',
            );
            $roster[] = $row;
            $byId[(string) $player['id']] = $row;
        }

        $scorers = [];

        foreach (self::list($data['playerStats'] ?? null) as $stat) {
            $player = $byId[(string) ($stat['id'] ?? '')] ?? null;

            if ($player !== null) {
                $scorers[] = $this->scorer($player, $stat['gamesPlayed'] ?? 0, $stat['goals'] ?? 0, $stat['assists'] ?? 0, $stat['points'] ?? 0);
            }
        }

        return $this->result($roster, $scorers);
    }
}
