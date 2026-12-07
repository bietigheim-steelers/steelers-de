<?php

declare(strict_types=1);

namespace App\Gameday\PageType;

use App\Gameday\Fields;
use App\Gameday\GamedayContext;
use App\Gameday\GamedayPageType;
use App\Gameday\LeagueData;

/**
 * Von Hand gepflegte (oder importierte) Zeilen gehen vor. Ohne Zeilen zeigt die Steelers-Seite den
 * aktuellen Kader; für den Gegner müssen die Zeilen gefüllt sein.
 */
class RosterPageType implements GamedayPageType
{
    public function __construct(private readonly LeagueData $league)
    {
    }

    public static function getType(): string
    {
        return 'roster';
    }

    public function resolve(array $page, GamedayContext $context): array
    {
        $opponent = ($page['gdTeam'] ?? 'own') === 'opponent';
        $players = Fields::rows($page, 'gdRoster', ['position']);

        if (!$opponent) {
            $own = $this->league->roster();

            if ($players === []) {
                $players = $own;
            } else {
                // Fotos kommen auch bei von Hand gepflegten Zeilen aus der Spielerverwaltung
                $photos = array_column($own, 'photo', 'name');
                $players = array_map(
                    static fn (array $row): array => $row + ['photo' => $photos[$row['name'] ?? ''] ?? null],
                    $players,
                );
            }
        }

        $groups = ['G' => [], 'D' => [], 'F' => []];

        foreach ($players as $player) {
            $groups[LeagueData::position((string) ($player['position'] ?? 'F'))][] = $player + ['photo' => null, 'number' => '', 'name' => ''];
        }

        if ($players === []) {
            $context->warn(\sprintf('Kader %s ist leer – auf der Seite "Daten vom Liga-Import holen" setzen.', $opponent ? 'Gegner' : 'Steelers'));
        }

        return [
            'team' => $opponent ? $context->opponentTeam : $context->ownTeam,
            'opponent' => $opponent,
            'groups' => array_filter($groups),
            'count' => \count($players),
        ];
    }
}
