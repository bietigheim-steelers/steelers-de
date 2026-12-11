<?php

declare(strict_types=1);

namespace App\Matchcenter;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\TableNotFoundException;

class MatchcenterStore
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function find(int $gameId): ?array
    {
        return $this->findMany([$gameId])[$gameId] ?? null;
    }

    /**
     * @param list<int> $gameIds
     *
     * @return array<int, array<string, mixed>> gameId => Zeile (ohne die Rohantwort)
     */
    public function findMany(array $gameIds): array
    {
        if ($gameIds === []) {
            return [];
        }

        try {
            $rows = $this->connection->fetchAllAssociative(
                'SELECT gameId, fetchedAt, changedAt, finishedAt, finalAt, failures, state, lineupComplete, payload
                    FROM tl_matchcenter WHERE gameId IN (?)',
                [$gameIds],
                [ArrayParameterType::INTEGER],
            );
        } catch (TableNotFoundException) {
            // Vor "contao:migrate" darf die Spiele-API nicht ausfallen
            return [];
        }

        return array_column($rows, null, 'gameId');
    }

    /**
     * Legt die Zeile zum Spiel an oder aktualisiert die angegebenen Spalten.
     */
    public function save(int $gameId, array $values): void
    {
        $values['tstamp'] = time();

        if ($this->connection->fetchOne('SELECT id FROM tl_matchcenter WHERE gameId = ?', [$gameId]) === false) {
            $this->connection->insert('tl_matchcenter', ['gameId' => $gameId] + $values);
        } else {
            $this->connection->update('tl_matchcenter', $values, ['gameId' => $gameId]);
        }
    }

    /**
     * Steelers-Spiele aus Holema-Runden im angegebenen Zeitraum. Nur dort entspricht die Spiel-ID
     * der der Live-Daten-API.
     */
    public function games(int $from, int $to, int $teamId): array
    {
        return $this->connection->fetchAllAssociative(
            "SELECT g.id, g.gamedate, g.gametime, g.hometeam, g.awayteam
                FROM tl_tilastot_client_games g
                JOIN tl_tilastot_client_rounds r ON r.id = g.round
                WHERE r.api = 'holema' AND g.gamedate BETWEEN ? AND ? AND (g.hometeam = ? OR g.awayteam = ?)",
            [$from, $to, $teamId, $teamId],
        );
    }

    public function game(int $gameId): ?array
    {
        return $this->connection->fetchAssociative(
            'SELECT id, gamedate, gametime, hometeam, awayteam FROM tl_tilastot_client_games WHERE id = ?',
            [$gameId],
        ) ?: null;
    }

    /**
     * Veroeffentlichte eigene Spieler, um sie in den Aufstellungen wiederzufinden.
     *
     * @return list<array{id: int|string, jersey: int|string, lastname: string}>
     */
    public function players(): array
    {
        return $this->connection->fetchAllAssociative(
            "SELECT id, jersey, lastname FROM tl_tilastot_client_players WHERE published = '1'",
        );
    }
}
