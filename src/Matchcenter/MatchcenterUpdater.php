<?php

declare(strict_types=1);

namespace App\Matchcenter;

use App\Api\GameSerializer;
use App\Gameday\LeagueData;
use Psr\Log\LoggerInterface;

/**
 * Holt die faelligen Spiele bei der Live-Daten-API ab und legt sie in tl_matchcenter ab. Der einzige
 * Weg, auf dem die fremde API angefragt wird; Zugriffe der App lesen nur aus der Tabelle.
 */
class MatchcenterUpdater
{
    public function __construct(
        private readonly MatchcenterStore $store,
        private readonly MatchcenterClient $client,
        private readonly MatchcenterParser $parser,
        private readonly PollSchedule $schedule,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function run(?int $now = null): void
    {
        if (!$this->client->isConfigured()) {
            return;
        }

        $now ??= time();
        $teamId = LeagueData::ownTeamId('holema');
        // grosszuegig: gamedate liegt je nach Import bis zu zwei Stunden zu spaet
        $games = $this->store->games(
            $now - PollSchedule::GIVE_UP_AFTER - 3 * 3600,
            $now + PollSchedule::PREVIEW_FROM + 3 * 3600,
            $teamId,
        );
        $rows = $this->store->findMany(array_map(static fn (array $g) => (int) $g['id'], $games));

        foreach ($games as $game) {
            $row = $rows[(int) $game['id']] ?? null;
            if ($this->schedule->isDue($now, $this->start($game), $row)) {
                $this->update($game, $row, $now);
            }
        }
    }

    /**
     * Fragt ein Spiel ohne Ruecksicht auf den Zeitplan ab.
     *
     * @return bool false, wenn der Abruf fehlschlug (der letzte Stand bleibt dann erhalten)
     */
    public function update(array $game, ?array $row, ?int $now = null): bool
    {
        $now ??= time();
        $gameId = (int) $game['id'];
        $start = $this->start($game);

        // Erst vermerken, dann anfragen: kann nicht gespeichert werden (Tabelle fehlt noch), wird
        // auch nicht angefragt, sonst liefe der Abruf jede Minute.
        $this->store->save($gameId, ['fetchedAt' => $now]);

        try {
            $raw = $this->client->fetch($gameId);
            $this->assertMatches($raw, $start);

            $teamId = LeagueData::ownTeamId('holema');
            $ownSide = match ($teamId) {
                (int) $game['hometeam'] => 'home',
                (int) $game['awayteam'] => 'away',
                default => null,
            };
            $data = $this->parser->parse($raw, $ownSide, $this->store->players());
            $payload = json_encode($data, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR);

            $values = [
                'fetchedAt' => $now,
                'failures' => 0,
                'state' => $data['state'],
                'lineupComplete' => $this->lineupComplete($data) ? 1 : 0,
                'raw' => json_encode($raw, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR),
            ];
            // changedAt (und damit der ETag der eigenen API) bewegt sich nur bei neuem Inhalt
            if ($payload !== ($row['payload'] ?? null)) {
                $values['payload'] = $payload;
                $values['changedAt'] = $now;
            }

            $finishedAt = $data['state'] === 'finished' ? ((int) ($row['finishedAt'] ?? 0) ?: $now) : 0;
            $values['finishedAt'] = $finishedAt;
            $values['finalAt'] = $finishedAt > 0 && $now >= $finishedAt + max(PollSchedule::FOLLOW_UPS) - 10 ? $now : 0;

            $this->store->save($gameId, $values);

            return true;
        } catch (\Throwable $e) {
            $this->logger->warning(sprintf('Matchcenter: Spiel %d nicht abgerufen: %s', $gameId, $e->getMessage()));
            $this->store->save($gameId, ['fetchedAt' => $now, 'failures' => (int) ($row['failures'] ?? 0) + 1]);

            return false;
        }
    }

    private function start(array $game): int
    {
        return GameSerializer::startFrom((int) $game['gamedate'], (string) $game['gametime']);
    }

    private function assertMatches(array $raw, int $start): void
    {
        $date = (new \DateTimeImmutable('@'.$start))->setTimezone(new \DateTimeZone('Europe/Berlin'))->format('d.m.Y');

        if (trim((string) ($raw['HTname'] ?? '')) === '' || trim((string) ($raw['ATname'] ?? '')) === '') {
            throw new \UnexpectedValueException('Antwort ohne Teamnamen.');
        }
        if (($raw['GAdate'] ?? '') !== $date) {
            throw new \UnexpectedValueException(sprintf('Antwort ist vom %s statt vom %s.', $raw['GAdate'] ?? '?', $date));
        }
    }

    private function lineupComplete(array $data): bool
    {
        foreach (['home', 'away'] as $side) {
            if (\count($data[$side]['startingSix']) < 6 || $data[$side]['lineup']['lines'] === []) {
                return false;
            }
        }

        return true;
    }
}
