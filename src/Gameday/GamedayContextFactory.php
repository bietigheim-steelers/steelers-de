<?php

declare(strict_types=1);

namespace App\Gameday;

use Doctrine\DBAL\Connection;

class GamedayContextFactory
{
    public function __construct(
        private readonly Connection $connection,
        private readonly LeagueData $league,
    ) {
    }

    public function create(int $issueId): GamedayContext
    {
        $issue = $this->connection->fetchAssociative('SELECT * FROM tl_gameday_issue WHERE id = ?', [$issueId]);

        if (!$issue) {
            throw new \InvalidArgumentException('Ausgabe nicht gefunden.');
        }

        unset($issue['snapshot']);
        $game = $issue['gameId'] ? $this->league->game((int) $issue['gameId']) : null;
        $round = $game !== null ? $this->league->round((int) $game['round']) : null;

        if ($game === null || $round === null) {
            return new GamedayContext($issue);
        }

        $own = LeagueData::ownTeamId((string) $round['api']);
        $opponent = $game['home']['id'] === $own ? $game['away']['id'] : $game['home']['id'];

        return new GamedayContext(
            $issue,
            $game,
            $round,
            $own,
            $opponent,
            $this->league->team((int) $round['id'], $own),
            $this->league->team((int) $round['id'], $opponent),
        );
    }
}
