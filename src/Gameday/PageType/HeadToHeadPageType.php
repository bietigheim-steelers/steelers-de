<?php

declare(strict_types=1);

namespace App\Gameday\PageType;

use App\Gameday\Fields;
use App\Gameday\GamedayContext;
use App\Gameday\GamedayPageType;
use App\Gameday\LeagueData;

/**
 * Bilanz gegen den Gegner. Berechnet wird nur, was importiert ist; jede Zahl lässt sich überschreiben.
 */
class HeadToHeadPageType implements GamedayPageType
{
    private const MEETINGS_SHOWN = 5;

    public function __construct(private readonly LeagueData $league)
    {
    }

    public static function getType(): string
    {
        return 'head_to_head';
    }

    public function resolve(array $page, GamedayContext $context): array
    {
        $meetings = [];

        if ($context->round !== null) {
            $meetings = array_values(array_filter(
                $this->league->meetings((string) $context->round['api'], $context->ownTeamId, $context->opponentTeamId),
                static fn (array $game): bool => $game['status'] === 'finished' && $game['homeScore'] !== null,
            ));
        }

        $stats = self::summarize($meetings, $context->ownTeamId);

        foreach (['games' => 'gdH2hGames', 'wins' => 'gdH2hWins', 'losses' => 'gdH2hLosses', 'goals' => 'gdH2hGoals'] as $key => $field) {
            if (($manual = Fields::text($page, $field)) !== '') {
                $stats[$key] = $manual;
            }
        }

        return [
            'own' => $context->ownTeam,
            'opponent' => $context->opponentTeam,
            'stats' => $stats,
            'meetings' => \array_slice(array_reverse($meetings), 0, self::MEETINGS_SHOWN),
            'paragraphs' => Fields::paragraphs($page),
        ];
    }

    /**
     * @param list<array<string, mixed>> $games beendete Spiele beider Teams
     *
     * @return array{games: string, wins: string, losses: string, goals: string}
     */
    public static function summarize(array $games, int $ownTeamId): array
    {
        $wins = $losses = $for = $against = 0;

        foreach ($games as $game) {
            $isHome = (int) $game['home']['id'] === $ownTeamId;
            $own = (int) ($isHome ? $game['homeScore'] : $game['awayScore']);
            $other = (int) ($isHome ? $game['awayScore'] : $game['homeScore']);
            $for += $own;
            $against += $other;
            $wins += (int) ($own > $other);
            $losses += (int) ($own < $other);
        }

        return [
            'games' => (string) \count($games),
            'wins' => (string) $wins,
            'losses' => (string) $losses,
            'goals' => $for.':'.$against,
        ];
    }
}
