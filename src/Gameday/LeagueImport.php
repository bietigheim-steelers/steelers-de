<?php

declare(strict_types=1);

namespace App\Gameday;

use App\Gameday\Opponent\LeagueTeamFetcher;
use Doctrine\DBAL\Connection;

/**
 * "Daten vom Liga-Import holen": schreibt Kader bzw. Topscorer in die Zeilen einer Seite. Genutzt
 * von der Contao-Eingabemaske und vom Magazin-Editor.
 */
class LeagueImport
{
    private const COLUMNS = ['roster' => 'gdRoster', 'topscorer' => 'gdScorers'];

    public function __construct(
        private readonly Connection $connection,
        private readonly GamedayContextFactory $contexts,
        private readonly LeagueData $league,
        private readonly LeagueTeamFetcher $fetcher,
    ) {
    }

    /**
     * @return int Anzahl der übernommenen Zeilen
     *
     * @throws \RuntimeException wenn nichts übernommen werden kann; die Zeilen bleiben dann stehen
     */
    public function import(int $pageId): int
    {
        $page = $this->connection->fetchAssociative('SELECT id, pid, pageType, gdTeam FROM tl_gameday_page WHERE id = ?', [$pageId]);
        $column = $page ? (self::COLUMNS[$page['pageType']] ?? null) : null;

        if ($column === null) {
            throw new \RuntimeException('Für diese Seite gibt es keinen Liga-Import.');
        }

        $context = $this->contexts->create((int) $page['pid']);

        if ($context->round === null) {
            throw new \RuntimeException('Der Ausgabe ist kein Spiel zugeordnet.');
        }

        $kind = $column === 'gdRoster' ? 'roster' : 'scorers';

        if ($page['gdTeam'] === 'opponent') {
            $rows = $this->fetcher->fetch($context->round, $context->opponentTeamId)[$kind];
        } else {
            $rows = $kind === 'roster' ? $this->league->roster() : $this->league->scorers((int) $context->round['id']);
            $rows = array_map(static fn (array $row): array => array_diff_key($row, ['id' => 0, 'photo' => 0]), $rows);
        }

        if ($rows === []) {
            throw new \RuntimeException('Der Liga-Import hat keine Daten geliefert. Die Zeilen wurden nicht verändert.');
        }

        $this->connection->update('tl_gameday_page', [$column => serialize(array_values($rows))], ['id' => $pageId]);

        return \count($rows);
    }
}
