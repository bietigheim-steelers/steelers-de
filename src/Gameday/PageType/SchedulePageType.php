<?php

declare(strict_types=1);

namespace App\Gameday\PageType;

use App\Gameday\Fields;
use App\Gameday\GamedayContext;
use App\Gameday\GamedayPageType;
use App\Gameday\LeagueData;

/**
 * Steelers-Spiele in einem Zeitraum plus freie Zeilen. Den Spielplan der ganzen Liga gibt es lokal
 * nicht (die Importe holen nur Steelers-Spiele).
 */
class SchedulePageType implements GamedayPageType
{
    private const MAX_ROWS = 12;

    public function __construct(private readonly LeagueData $league)
    {
    }

    public static function getType(): string
    {
        return 'schedule';
    }

    public function resolve(array $page, GamedayContext $context): array
    {
        $berlin = new \DateTimeZone('Europe/Berlin');
        $day = static fn (int $timestamp): \DateTimeImmutable => (new \DateTimeImmutable('@'.$timestamp))->setTimezone($berlin)->setTime(0, 0);

        $from = $day((int) ($page['gdDateFrom'] ?? 0) ?: (int) ($context->game['date']['timestamp'] ?? time()));
        $to = (int) ($page['gdDateTo'] ?? 0) ? $day((int) $page['gdDateTo']) : $from->modify('+28 days');

        $rows = [];
        $own = $context->ownTeamId;

        // Ohne Spielzuordnung ist nicht bekannt, welche Team-ID die Steelers haben
        $games = $own ? $this->league->games(null, $from->getTimestamp(), $to->setTime(23, 59, 59)->getTimestamp()) : [];

        foreach ($games as $game) {
            if (!\in_array($own, [$game['home']['id'], $game['away']['id']], true)) {
                continue;
            }

            $rows[] = [
                'date' => $game['date']['short'].' '.$game['date']['dayMonth'],
                'time' => $game['date']['time'],
                'home' => $game['home']['name'],
                'away' => $game['away']['name'],
                'isHome' => $game['home']['id'] === $own,
            ];
        }

        foreach (Fields::rows($page, 'gdScheduleRows') as $row) {
            $rows[] = $row + ['date' => '', 'time' => '', 'home' => '', 'away' => '', 'isHome' => false];
        }

        if (\count($rows) > self::MAX_ROWS) {
            $context->warn(\sprintf('Spielplan: %d Termine, auf die Seite passen %d.', \count($rows), self::MAX_ROWS));
        }

        return ['rows' => \array_slice($rows, 0, self::MAX_ROWS)];
    }
}
