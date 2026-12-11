<?php

declare(strict_types=1);

namespace App\Tests\Matchcenter;

use App\Matchcenter\MatchcenterClient;
use App\Matchcenter\MatchcenterOverlay;
use App\Matchcenter\MatchcenterParser;
use App\Matchcenter\MatchcenterStore;
use App\Matchcenter\MatchcenterUpdater;
use App\Matchcenter\PollSchedule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class MatchcenterTest extends TestCase
{
    private const START = 1_000_000;

    private static function raw(string $name): array
    {
        return json_decode((string) file_get_contents(__DIR__."/Fixtures/$name.json"), true)[0];
    }

    public function testParsesAFinishedGame(): void
    {
        $data = (new MatchcenterParser())->parse(self::raw('finished-8619'), 'home', [
            ['id' => 7, 'jersey' => 24, 'lastname' => 'Fonstad'],
        ]);

        self::assertSame('finished', $data['state']);
        self::assertSame(['home' => 5, 'away' => 2], $data['score']);
        self::assertSame(4169, $data['attendance']);
        self::assertCount(6, $data['home']['startingSix']);
        self::assertSame(7, $data['home']['startingSix'][1]['playerId']);
        self::assertNull($data['away']['startingSix'][1]['playerId']);
        self::assertCount(4, $data['home']['lineup']['lines']);
        self::assertSame(['Eckl', 'Fonstad', 'Dugan'], array_column($data['home']['lineup']['lines'][0]['forwards'], 'lastname'));
        self::assertSame(['Salmik', 'Noack'], array_column($data['home']['lineup']['goalies'], 'lastname'));
        self::assertSame([12, 19, 14], $data['gameStats']['home']['shotsOnGoalByPeriod']);
        self::assertSame(['1:0', '1:1', '1:2', '2:2', '3:2', '4:2', '5:2'], array_column($data['goals'], 'score'));
        self::assertSame(['home', 'away', 'away', 'home', 'home', 'home', 'home'], array_column($data['goals'], 'team'));
        self::assertCount(6, $data['otherGames']);
        self::assertCount(14, $data['standings']);
        self::assertCount(1, $data['nextGames']);
    }

    public function testParsesAnUpcomingGame(): void
    {
        $data = (new MatchcenterParser())->parse(self::raw('pre-8630'), 'home');

        self::assertSame('pre', $data['state']);
        self::assertNull($data['score']);
        self::assertNull($data['gameStats']);
        self::assertSame([], $data['home']['startingSix']);
        self::assertSame([], $data['home']['lineup']['lines']);
        self::assertSame([], $data['goals']);
        self::assertSame('Fonstad', $data['home']['topScorer']['lastname']);
        self::assertSame(22.9, $data['home']['season']['powerplayPercentage']);
    }

    public static function schedule(): iterable
    {
        $s = self::START;
        yield 'weit vor dem Spiel' => [false, $s - 30 * 3600, null];
        yield 'Vorschau' => [true, $s - 24 * 3600, null];
        yield 'Vorschau nur einmal' => [false, $s - 20 * 3600, ['state' => 'pre', 'fetchedAt' => $s - 24 * 3600]];
        yield 'Vorschau nach Fehler nicht sofort erneut' => [false, $s - 20 * 3600, ['failures' => 1, 'fetchedAt' => $s - 20 * 3600 - 600]];
        yield '90 min vorher, gerade abgefragt' => [false, $s - 5400, ['state' => 'pre', 'fetchedAt' => $s - 5460]];
        yield '90 min vorher, 5 min her' => [true, $s - 5400, ['state' => 'pre', 'fetchedAt' => $s - 5700]];
        yield '30 min vorher ohne Aufstellung' => [true, $s - 1800, ['state' => 'pre', 'fetchedAt' => $s - 1920]];
        yield '30 min vorher mit Aufstellung' => [false, $s - 1800, ['state' => 'pre', 'fetchedAt' => $s - 1920, 'lineupComplete' => 1]];
        yield 'live jede Minute' => [true, $s + 600, ['state' => 'live', 'fetchedAt' => $s + 540]];
        yield 'Notbremse' => [false, $s + 5 * 3600, ['state' => 'live', 'fetchedAt' => $s + 600]];
        yield 'direkt nach Ende' => [false, $s + 9060, ['state' => 'finished', 'finishedAt' => $s + 9000, 'fetchedAt' => $s + 9000]];
        yield 'Nachfrage nach 5 min' => [true, $s + 9300, ['state' => 'finished', 'finishedAt' => $s + 9000, 'fetchedAt' => $s + 9000]];
        yield 'zwischen den Nachfragen' => [false, $s + 9600, ['state' => 'finished', 'finishedAt' => $s + 9000, 'fetchedAt' => $s + 9300]];
        yield 'letzte Nachfrage' => [true, $s + 10800, ['state' => 'finished', 'finishedAt' => $s + 9000, 'fetchedAt' => $s + 9300]];
        yield 'abgeschlossen' => [false, $s + 10900, ['state' => 'finished', 'finalAt' => $s + 10800]];
        yield 'nach Fehlern Abstand' => [false, $s + 600, ['state' => 'live', 'failures' => 5, 'fetchedAt' => $s + 540]];
    }

    #[DataProvider('schedule')]
    public function testSchedule(bool $due, int $now, ?array $row): void
    {
        self::assertSame($due, (new PollSchedule())->isDue($now, self::START, $row));
    }

    private function updater(MockResponse $response, array &$saved): MatchcenterUpdater
    {
        $store = $this->createStub(MatchcenterStore::class);
        $store->method('players')->willReturn([]);
        $store->method('save')->willReturnCallback(function (int $id, array $values) use (&$saved): void {
            $saved = $values;
        });

        return new MatchcenterUpdater(
            $store,
            new MatchcenterClient(new MockHttpClient($response), 'https://example.test/gameday'),
            new MatchcenterParser(),
            new PollSchedule(),
            new NullLogger(),
        );
    }

    private function game(string $date): array
    {
        return [
            'id' => 8619,
            'gamedate' => (new \DateTimeImmutable("$date 15:00", new \DateTimeZone('Europe/Berlin')))->getTimestamp(),
            'gametime' => '15:00',
            'hometeam' => 36,
            'awayteam' => 27,
        ];
    }

    public function testStoresAndClosesAFinishedGame(): void
    {
        $saved = [];
        $body = (string) file_get_contents(__DIR__.'/Fixtures/finished-8619.json');
        self::assertTrue($this->updater(new MockResponse($body), $saved)->update($this->game('2026-12-06'), null, 5000));
        self::assertSame([5000, 5000, 0], [$saved['changedAt'], $saved['finishedAt'], $saved['finalAt']]);

        $row = ['payload' => $saved['payload'], 'finishedAt' => 5000];
        $this->updater(new MockResponse($body), $saved)->update($this->game('2026-12-06'), $row, 6800);
        self::assertSame(6800, $saved['finalAt']);
        self::assertArrayNotHasKey('changedAt', $saved);
    }

    public static function brokenResponses(): iterable
    {
        yield 'Serverfehler' => [new MockResponse('', ['http_code' => 500]), '2026-12-06'];
        yield 'leere Liste' => [new MockResponse('[]'), '2026-12-06'];
        yield 'falsches Datum' => [new MockResponse((string) file_get_contents(__DIR__.'/Fixtures/finished-8619.json')), '2026-12-07'];
    }

    #[DataProvider('brokenResponses')]
    public function testKeepsTheLastStateOnFailure(MockResponse $response, string $date): void
    {
        $saved = [];

        self::assertFalse($this->updater($response, $saved)->update($this->game($date), ['failures' => 1], 5000));
        self::assertSame(['fetchedAt' => 5000, 'failures' => 2], $saved);
    }

    public function testOverlaysScoreUntilTheImportCatchesUp(): void
    {
        $item = ['startsAt' => '2026-12-06T15:00:00+01:00', 'homeScore' => null, 'awayScore' => null, 'status' => 'live', 'resultType' => null];
        $row = ['state' => 'live', 'payload' => '{"score":{"home":2,"away":1}}'];
        $now = (new \DateTimeImmutable($item['startsAt']))->getTimestamp() + 3600;
        $overlay = new MatchcenterOverlay();

        self::assertSame(2, $overlay->apply($item, $row, false, $now)['homeScore']);
        self::assertSame($item, $overlay->apply($item, $row, true, $now));
        self::assertSame('finished', $overlay->apply($item, ['state' => 'finished'] + $row, false, $now)['status']);
        self::assertSame('finished', $overlay->apply($item, $row, false, $now + 5 * 3600)['status']);
    }
}
