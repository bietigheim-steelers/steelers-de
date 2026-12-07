<?php

declare(strict_types=1);

namespace App\Gameday\Opponent;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Wählt wie TilastotApi::refreshAll() nach tl_tilastot_client_rounds.api.
 */
class LeagueTeamFetcher
{
    /**
     * @param iterable<OpponentRosterProvider> $providers
     */
    public function __construct(
        #[AutowireIterator('app.gameday_opponent_provider')]
        private readonly iterable $providers,
    ) {
    }

    /**
     * @return array{roster: list<array<string, string>>, scorers: list<array<string, string>>}
     */
    public function fetch(array $round, int $teamId): array
    {
        foreach ($this->providers as $provider) {
            if ($provider->api() === $round['api']) {
                return $provider->fetch($round, $teamId);
            }
        }

        throw new \RuntimeException(\sprintf('Für die Liga-API "%s" gibt es keinen Import.', $round['api']));
    }
}
