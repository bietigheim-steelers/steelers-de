<?php

declare(strict_types=1);

namespace App\Tests\Gameday;

use App\Gameday\Opponent\DelProvider;
use App\Gameday\Opponent\HockeydataProvider;
use App\Gameday\Opponent\HolemaProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Normalisierung der drei Liga-APIs, ohne Netzzugriff.
 */
class OpponentProviderTest extends TestCase
{
    private const ROUND = ['standingsid' => 150, 'apikey' => 'test', 'year' => 2022, 'league' => 1];

    public function testHolemaFiltersTheLeagueWideListByTeam(): void
    {
        $player = static fn (string $team, string $jersey, string $last, string $position, string $points, string $active = 'True'): array => [
            'firstname' => 'A', 'lastname' => $last, 'jersey' => $jersey, 'position' => $position, 'active' => $active,
            'team' => ['@id' => $team], 'rosterinfo' => ['nationality' => 'GER'],
            'games' => '10', 'goals' => '1', 'assists' => '1', 'points' => $points,
        ];
        $client = new MockHttpClient(new MockResponse((string) json_encode(['playerstats' => ['players' => ['player' => [
            $player('27', '30', 'Torwart', 'GK', '0'),
            $player('27', '9', 'Sturm', 'FO', '12'),
            $player('27', '4', 'Weg', 'DE', '20', 'False'),
            $player('36', '1', 'Steeler', 'FO', '99'),
        ]]]])));

        $result = (new HolemaProvider($client))->fetch(self::ROUND, 27);

        self::assertSame(['A Sturm', 'A Torwart'], array_column($result['roster'], 'name'));
        self::assertSame(['F', 'G'], array_column($result['roster'], 'position'));
        self::assertSame(['A Weg', 'A Sturm', 'A Torwart'], array_column($result['scorers'], 'name'));
    }

    public function testHockeydata(): void
    {
        $client = new MockHttpClient(new MockResponse((string) json_encode(['data' => [
            'teamRoster' => [['id' => 5, 'playerFirstname' => 'Jan', 'playerLastname' => 'MÜLLER-LÜDENSCHEID', 'playerJerseyNr' => 12, 'position' => 'D', 'nation' => 'GER']],
            'playerStats' => [['id' => 5, 'gamesPlayed' => 3, 'goals' => 1, 'assists' => 2, 'points' => 3]],
        ]])));

        $result = (new HockeydataProvider($client))->fetch(self::ROUND, 99);

        self::assertSame('Jan Müller-Lüdenscheid', $result['roster'][0]['name']);
        self::assertSame('3', $result['scorers'][0]['points']);
    }

    public function testDelSumsHomeAndAwayAndUsesTheTeamId(): void
    {
        $url = '';
        $client = new MockHttpClient(function (string $method, string $requested) use (&$url): MockResponse {
            $url = $requested;

            return new MockResponse((string) json_encode([[
                'firstname' => 'Max', 'surname' => 'Muster', 'jersey' => 7, 'position' => 'DE', 'nationalityShort' => 'GER',
                'statistics' => ['games' => 4, 'goals' => ['home' => 1, 'away' => 2], 'assists' => ['home' => 0, 'away' => 1], 'points' => ['home' => 1, 'away' => 3]],
            ]]));
        });

        $result = (new DelProvider($client))->fetch(self::ROUND, 2);

        self::assertStringEndsWith('league-team-stats/2022/1/2.json', $url);
        self::assertSame(['3', '4'], [$result['scorers'][0]['goals'], $result['scorers'][0]['points']]);
    }
}
