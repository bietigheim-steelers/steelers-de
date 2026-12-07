<?php

declare(strict_types=1);

namespace App\Gameday;

use App\Api\GameSerializer;
use App\Model\Games;
use App\Utils\ApiHockeydata;
use App\Utils\ApiHolema;
use Contao\ArrayUtil;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;

/**
 * Die lokal importierten Liga-Daten in der Form, die die Magazinseiten brauchen. Die Abfragen
 * entsprechen RosterModule, ScorerModule und StandingsModule.
 */
class LeagueData
{
    /** Die DEL-Team-ID ist in ApiDEL fest in die Adressen eingebaut. */
    private const DEL_TEAM_ID = 22;

    public function __construct(
        private readonly Connection $connection,
        private readonly ContaoFramework $framework,
        private readonly GameSerializer $serializer,
        private readonly GamedayImages $images,
    ) {
    }

    public static function ownTeamId(string $api): int
    {
        return match ($api) {
            'del' => self::DEL_TEAM_ID,
            'deb' => ApiHockeydata::TEAM_ID,
            default => ApiHolema::TEAM_ID,
        };
    }

    /**
     * @return array<string, mixed>|null
     */
    public function round(int $id): ?array
    {
        return $this->connection->fetchAssociative('SELECT * FROM tl_tilastot_client_rounds WHERE id = ?', [$id]) ?: null;
    }

    /**
     * @return array{id: int, name: string, shortName: string, logo: string|null}
     */
    public function team(int $round, int $tilastotId): array
    {
        $this->framework->initialize();

        return $this->plainTeam($this->serializer->team($round, $tilastotId));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function standings(int $round): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM tl_tilastot_client_standings WHERE round = ?
             ORDER BY points DESC, goalsfor - goalsagainst DESC, goalsfor DESC, goalsagainst ASC',
            [$round]
        );
        $table = [];

        foreach ($rows as $index => $row) {
            $table[] = [
                'rank' => $index + 1,
                'team' => $this->team($round, (int) $row['tilastotid']),
                'games' => (int) $row['games'],
                'goals' => (int) $row['goalsfor'].':'.(int) $row['goalsagainst'],
                'diff' => (int) $row['goalsfor'] - (int) $row['goalsagainst'],
                'points' => (int) $row['points'],
            ];
        }

        return $table;
    }

    /**
     * Aktueller Steelers-Kader.
     *
     * @return list<array{id: int, number: string, name: string, position: string, info: string, photo: string|null}>
     */
    public function roster(): array
    {
        $this->framework->initialize();
        $players = $this->connection->fetchAllAssociative('SELECT * FROM tl_tilastot_client_players WHERE published = 1 ORDER BY jersey');

        return array_map(fn (array $player): array => [
            'id' => (int) $player['id'],
            'number' => (string) $player['jersey'],
            'name' => trim($player['firstname'].' '.$player['lastname']),
            'position' => self::position((string) $player['position']),
            'info' => (string) $player['nationality'],
            'photo' => $this->portrait($player),
        ], $players);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function scorers(int $round): array
    {
        $this->framework->initialize();
        $rows = $this->connection->fetchAllAssociative(
            'SELECT p.*, s.games, s.goals, s.assists, s.points
             FROM tl_tilastot_client_players p
             JOIN tl_tilastot_client_stats s ON p.id = s.pid
             WHERE p.published = 1 AND s.games > 0 AND s.round = ?
             ORDER BY s.points DESC, s.goals DESC, s.games ASC
             LIMIT '.MediaSlots::TOPSCORERS,
            [$round]
        );

        return array_map(fn (array $row): array => [
            'number' => (string) $row['jersey'],
            'name' => trim($row['firstname'].' '.$row['lastname']),
            'position' => self::position((string) $row['position']),
            'games' => (string) $row['games'],
            'goals' => (string) $row['goals'],
            'assists' => (string) $row['assists'],
            'points' => (string) $row['points'],
            'photo' => $this->portrait($row),
        ], $rows);
    }

    /**
     * Spiele einer Runde bzw. eines Zeitraums, aufsteigend nach Beginn.
     *
     * @return list<array<string, mixed>>
     */
    public function games(?int $round = null, ?int $from = null, ?int $to = null): array
    {
        $columns = [];
        $values = [];

        if ($round !== null) {
            $columns[] = 'round=?';
            $values[] = $round;
        }
        if ($from !== null) {
            $columns[] = 'gamedate>=?';
            $values[] = $from;
        }
        if ($to !== null) {
            $columns[] = 'gamedate<=?';
            $values[] = $to;
        }

        return $this->serialize($columns, $values);
    }

    /**
     * Alle importierten Spiele zweier Teams derselben Liga-API (Team-IDs gelten nur je API).
     *
     * @return list<array<string, mixed>>
     */
    public function meetings(string $api, int $teamA, int $teamB): array
    {
        $rounds = array_map('intval', $this->connection->fetchFirstColumn('SELECT id FROM tl_tilastot_client_rounds WHERE api = ?', [$api]));

        if ($rounds === []) {
            return [];
        }

        return $this->serialize(
            ['round IN ('.implode(',', $rounds).')', '((hometeam=? AND awayteam=?) OR (hometeam=? AND awayteam=?))'],
            [$teamA, $teamB, $teamB, $teamA],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function game(int $id): ?array
    {
        return $this->serialize(['id=?'], [$id])[0] ?? null;
    }

    public static function position(string $position): string
    {
        $position = strtoupper(trim($position));

        return match (true) {
            \in_array($position, ['G', 'GK', 'TW', 'T'], true) => 'G',
            \in_array($position, ['D', 'LD', 'RD', 'DE', 'V', 'VT'], true) => 'D',
            default => 'F',
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function serialize(array $columns, array $values): array
    {
        $this->framework->initialize();
        $options = ['order' => 'gamedate ASC'];
        $models = $columns === [] ? Games::findAll($options) : Games::findBy($columns, $values, $options);
        $games = [];

        foreach ($models ?? [] as $model) {
            $game = $this->serializer->serialize($model);
            $start = $game['startsAt'] !== null ? (new \DateTimeImmutable($game['startsAt']))->getTimestamp() : 0;
            $game['home'] = $this->plainTeam($game['home']);
            $game['away'] = $this->plainTeam($game['away']);
            unset($game['tickets']);
            $games[] = $game + ['date' => GamedayFormat::date($start)];
        }

        return $games;
    }

    /**
     * @return array{id: int, name: string, shortName: string, logo: string|null}
     */
    private function plainTeam(array $team): array
    {
        return [
            'id' => (int) $team['id'],
            'name' => (string) $team['name'],
            'shortName' => (string) ($team['shortName'] ?? ''),
            'logo' => GamedayImages::relative($team['logo']['url'] ?? null),
        ];
    }

    /**
     * @param array<string, mixed> $player
     */
    private function portrait(array $player): ?string
    {
        $pictures = StringUtil::deserialize($player['pictures'], true);

        if ($pictures === []) {
            return null;
        }

        $pictures = ArrayUtil::sortByOrderField($pictures, StringUtil::deserialize($player['orderPictures'], true));
        $first = reset($pictures);

        return $first ? $this->images->fromUuid(StringUtil::binToUuid($first), 300, 300) : null;
    }
}
