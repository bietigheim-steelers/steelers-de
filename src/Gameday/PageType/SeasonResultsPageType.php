<?php

declare(strict_types=1);

namespace App\Gameday\PageType;

use App\Gameday\Fields;
use App\Gameday\GamedayContext;
use App\Gameday\GamedayPageType;
use App\Gameday\LeagueData;

/**
 * Die Steelers-Ergebnisse der laufenden Runde; passen nicht alle auf die Seite, die neuesten.
 */
class SeasonResultsPageType implements GamedayPageType
{
    private const MAX_GAMES = 16;

    public function __construct(private readonly LeagueData $league)
    {
    }

    public static function getType(): string
    {
        return 'season_results';
    }

    public function resolve(array $page, GamedayContext $context): array
    {
        $games = [];

        if ($context->round !== null) {
            $own = $context->ownTeamId;
            $games = array_values(array_filter(
                $this->league->games((int) $context->round['id']),
                static fn (array $game): bool => $game['status'] === 'finished' && $game['homeScore'] !== null
                    && \in_array($own, [$game['home']['id'], $game['away']['id']], true),
            ));
        }

        if ($games === []) {
            $context->warn('Saison-Ergebnisse: noch keine beendeten Spiele in dieser Runde.');
        }

        return [
            'games' => \array_slice($games, -self::MAX_GAMES),
            'own' => $context->ownTeamId,
            'paragraphs' => Fields::paragraphs($page),
        ];
    }
}
