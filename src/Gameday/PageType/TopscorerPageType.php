<?php

declare(strict_types=1);

namespace App\Gameday\PageType;

use App\Gameday\Fields;
use App\Gameday\GamedayContext;
use App\Gameday\GamedayPageType;
use App\Gameday\LeagueData;
use App\Gameday\MediaSlots;

class TopscorerPageType implements GamedayPageType
{
    private const EMPTY_ROW = ['number' => '', 'name' => '', 'position' => '', 'games' => '', 'goals' => '', 'assists' => '', 'points' => '', 'photo' => null];

    public function __construct(private readonly LeagueData $league)
    {
    }

    public static function getType(): string
    {
        return 'topscorer';
    }

    public function resolve(array $page, GamedayContext $context): array
    {
        $opponent = ($page['gdTeam'] ?? 'own') === 'opponent';
        $players = Fields::rows($page, 'gdScorers');

        if (!$opponent && $context->round !== null) {
            if ($players === []) {
                $players = $this->league->scorers((int) $context->round['id']);
            } else {
                $photos = array_column($this->league->roster(), 'photo', 'name');
                $players = array_map(
                    static fn (array $row): array => $row + ['photo' => $photos[$row['name'] ?? ''] ?? null],
                    $players,
                );
            }
        }

        if ($players === []) {
            $context->warn(\sprintf('Topscorer %s sind leer.', $opponent ? 'Gegner' : 'Steelers'));
        }

        return [
            'team' => $opponent ? $context->opponentTeam : $context->ownTeam,
            'opponent' => $opponent,
            'players' => array_map(
                static fn (array $row): array => $row + self::EMPTY_ROW + ['slot' => MediaSlots::playerSlot((string) ($row['name'] ?? ''))],
                \array_slice($players, 0, MediaSlots::TOPSCORERS),
            ),
        ];
    }
}
