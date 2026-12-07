<?php

declare(strict_types=1);

namespace App\Gameday\PageType;

use App\Gameday\Fields;
use App\Gameday\GamedayContext;
use App\Gameday\GamedayPageType;
use App\Gameday\LeagueData;

class StandingsPageType implements GamedayPageType
{
    public function __construct(private readonly LeagueData $league)
    {
    }

    public static function getType(): string
    {
        return 'standings';
    }

    public function resolve(array $page, GamedayContext $context): array
    {
        $rows = $context->round !== null ? $this->league->standings((int) $context->round['id']) : [];

        if ($rows === []) {
            $context->warn('Tabelle: keine Daten für die Runde des Spiels.');
        }

        return [
            'rows' => $rows,
            'highlight' => [$context->ownTeamId, $context->opponentTeamId],
            'paragraphs' => Fields::paragraphs($page),
        ];
    }
}
