<?php

declare(strict_types=1);

namespace App\Gameday\Opponent;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Kader und Scorer eines beliebigen Teams direkt von der Liga-API. In die Spielertabellen wird
 * nichts geschrieben; die Zeilen landen in der Magazinseite.
 */
#[AutoconfigureTag('app.gameday_opponent_provider')]
interface OpponentRosterProvider
{
    /** Wert von tl_tilastot_client_rounds.api */
    public function api(): string;

    /**
     * @param array<string, mixed> $round Datensatz aus tl_tilastot_client_rounds
     *
     * @return array{roster: list<array<string, string>>, scorers: list<array<string, string>>}
     */
    public function fetch(array $round, int $teamId): array;
}
