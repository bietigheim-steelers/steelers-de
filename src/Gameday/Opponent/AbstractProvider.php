<?php

declare(strict_types=1);

namespace App\Gameday\Opponent;

use App\Gameday\LeagueData;
use App\Gameday\MediaSlots;
use Symfony\Contracts\HttpClient\HttpClientInterface;

abstract class AbstractProvider implements OpponentRosterProvider
{
    public function __construct(private readonly HttpClientInterface $httpClient)
    {
    }

    protected function get(string $url, array $options = []): array
    {
        return $this->httpClient->request('GET', $url, $options + ['timeout' => 15])->toArray();
    }

    /**
     * @return array<string, string>
     */
    protected function player(mixed $number, string $name, mixed $position, mixed $info = ''): array
    {
        return [
            'number' => (string) $number,
            'name' => trim($name),
            'position' => LeagueData::position((string) $position),
            'info' => \is_string($info) ? $info : '',
        ];
    }

    /**
     * @param array<string, string> $player
     *
     * @return array<string, string>
     */
    protected function scorer(array $player, mixed $games, mixed $goals, mixed $assists, mixed $points): array
    {
        unset($player['info']);

        return $player + [
            'games' => (string) (int) $games,
            'goals' => (string) (int) $goals,
            'assists' => (string) (int) $assists,
            'points' => (string) (int) $points,
        ];
    }

    /**
     * Sortiert den Kader nach Rückennummer und kürzt die Scorer auf die angezeigten Plätze.
     */
    protected function result(array $roster, array $scorers): array
    {
        $roster = array_values(array_filter($roster, static fn (array $p): bool => $p['name'] !== ''));
        usort($roster, static fn (array $a, array $b): int => (int) $a['number'] <=> (int) $b['number']);

        $scorers = array_values(array_filter($scorers, static fn (array $p): bool => (int) $p['games'] > 0 && $p['name'] !== ''));
        usort($scorers, static fn (array $a, array $b): int => [(int) $b['points'], (int) $b['goals'], (int) $a['games']]
            <=> [(int) $a['points'], (int) $a['goals'], (int) $b['games']]);

        return ['roster' => $roster, 'scorers' => \array_slice($scorers, 0, MediaSlots::TOPSCORERS)];
    }

    /**
     * Die XML-basierte Holema-API liefert bei genau einem Eintrag ein Objekt statt einer Liste.
     *
     * @return list<array>
     */
    protected static function list(mixed $value): array
    {
        if (!\is_array($value) || $value === []) {
            return [];
        }

        return array_is_list($value) ? $value : [$value];
    }
}
