<?php

declare(strict_types=1);

namespace App\Gameday;

/**
 * Was alle Seiten einer Ausgabe gemeinsam haben: Spiel, Runde und die beiden Teams.
 */
final class GamedayContext
{
    /** @var list<string> */
    private array $warnings = [];

    public function __construct(
        public readonly array $issue,
        public readonly ?array $game = null,
        public readonly ?array $round = null,
        public readonly int $ownTeamId = 0,
        public readonly int $opponentTeamId = 0,
        public readonly ?array $ownTeam = null,
        public readonly ?array $opponentTeam = null,
    ) {
    }

    public function warn(string $message): void
    {
        $this->warnings[] = $message;
    }

    /**
     * @return list<string>
     */
    public function warnings(): array
    {
        return $this->warnings;
    }
}
