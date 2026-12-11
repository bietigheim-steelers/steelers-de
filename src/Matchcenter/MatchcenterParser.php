<?php

declare(strict_types=1);

namespace App\Matchcenter;

/**
 * Wandelt das flache Objekt der Live-Daten-API (rund 750 Schluessel, alles Strings) in die Struktur der
 * eigenen API um (docs/openapi.yaml: Matchcenter).
 *
 * Praefixe: HT/AT Heim/Gast, SS Starting Six, LU Aufstellung, TS Topscorer, GS Torhueter,
 * GA Spiel, GAFP/GASP/GATP Tore im 1./2./3. Drittel, TS...ref Schiedsrichter, LS andere Spiele,
 * ST Tabelle, NG naechste Spiele, TT Topscorer der Liga.
 */
class MatchcenterParser
{
    private const PERIOD_PREFIXES = [1 => 'GAFP', 2 => 'GASP', 3 => 'GATP'];

    /** @var array<string, int> "Trikotnummer|nachname" => Spieler-ID */
    private array $players = [];

    /** @var array<string, mixed> */
    private array $raw = [];

    /**
     * @param array<string, mixed> $raw
     * @param 'home'|'away'|null   $ownSide Seite der Steelers
     * @param list<array>          $players eigene Spieler (id, jersey, lastname)
     */
    public function parse(array $raw, ?string $ownSide = null, array $players = []): array
    {
        $this->raw = $raw;
        $this->players = [];
        foreach ($players as $player) {
            $this->players[$this->playerKey($player['jersey'], (string) $player['lastname'])] = (int) $player['id'];
        }

        $state = $this->state();
        $score = null;
        if ($state !== 'pre') {
            $score = ['home' => $this->int('HTscore'), 'away' => $this->int('ATscore')];
        }

        return [
            'state' => $state,
            'periodLabel' => $state === 'pre' ? null : $this->str('GApername'),
            'score' => $score,
            'venue' => $this->str('GAvenue'),
            'attendance' => $this->int('GAvt') ?: null,
            'home' => $this->team('HT', $ownSide === 'home'),
            'away' => $this->team('AT', $ownSide === 'away'),
            'goals' => $this->goals($ownSide),
            'gameStats' => $state === 'pre' ? null : ['home' => $this->gameStats('HT'), 'away' => $this->gameStats('AT')],
            'referees' => $this->rows(['TSrefname'], fn (int $i) => [
                'name' => $this->str("TSrefname$i"),
                'number' => $this->int("TSrefnr$i"),
                'image' => $this->str("TSrefimg$i"),
            ]),
            'otherGames' => $this->rows(['LShtname', 'LSatname'], fn (int $i) => [
                'home' => $this->str("LShtname$i"),
                'away' => $this->str("LSatname$i"),
                'score' => $this->str("LSscore$i"),
                'status' => $this->str("LSstatus$i"),
            ]),
            'standings' => $this->rows(['STname'], fn (int $i) => [
                'rank' => $i,
                'name' => $this->str("STname$i"),
                'logo' => $this->str("STlogo$i"),
                'games' => $this->int("STgp$i"),
                'goalsFor' => $this->int("STgf$i"),
                'goalsAgainst' => $this->int("STga$i"),
                'goalDifference' => $this->int("STdif$i"),
                'points' => $this->int("STp$i"),
                'pointsPerGame' => $this->float("STppg$i"),
            ]),
            'nextGames' => $this->rows(['NGhtname', 'NGatname'], fn (int $i) => [
                'home' => $this->str("NGhtname$i"),
                'away' => $this->str("NGatname$i"),
                'time' => $this->str("NGtime$i"),
            ]),
            'leagueTopScorers' => $this->rows(['TTpname'], fn (int $i) => [
                'name' => $this->str("TTpname$i"),
                'image' => $this->str("TTpimg$i"),
                'teamLogo' => $this->str("TTlogo$i"),
                'games' => $this->int("TTpgp$i"),
                'goals' => $this->int("TTpg$i"),
                'assists' => $this->int("TTpa$i"),
                'points' => $this->int("TTpp$i"),
            ]),
        ];
    }

    /**
     * Bekannt sind "-" (vor dem Spiel) und "Beendet"; alles andere gilt als laufendes Spiel.
     */
    private function state(): string
    {
        $label = $this->str('GApername');

        return match (true) {
            $label === null, $label === '-' => 'pre',
            strcasecmp($label, 'Beendet') === 0 => 'finished',
            default => 'live',
        };
    }

    private function team(string $p, bool $own): array
    {
        return [
            'name' => $this->str("{$p}name"),
            'shortName' => $this->str("{$p}namesh"),
            'logo' => $this->str("{$p}logo"),
            'color' => $this->str("{$p}color"),
            'coach' => $this->str("{$p}LUcflname") === null ? null : [
                'name' => $this->str("{$p}LUcflname"),
                'image' => $this->str("{$p}LUcimg"),
            ],
            'startingSix' => $this->startingSix($p, $own),
            'lineup' => $this->lineup($p, $own),
            'topScorer' => $this->str("{$p}TSplname") === null ? null : [
                'number' => $this->int("{$p}TSpnr"),
                'firstname' => $this->str("{$p}TSpfname"),
                'lastname' => $this->str("{$p}TSplname"),
                'position' => $this->str("{$p}TSppos"),
                'image' => $this->str("{$p}TSpimg"),
                'games' => $this->int("{$p}TSpgp"),
                'goals' => $this->int("{$p}TSpg"),
                'assists' => $this->int("{$p}TSpa"),
                'points' => $this->int("{$p}TSpp"),
                'penaltyMinutes' => $this->int("{$p}TSppm"),
                'playerId' => $this->playerId($own, $this->str("{$p}TSpnr"), $this->str("{$p}TSplname")),
            ],
            'goalie' => $this->str("{$p}GSplname") === null ? null : [
                'number' => $this->int("{$p}GSpnr"),
                'firstname' => $this->str("{$p}GSpfname"),
                'lastname' => $this->str("{$p}GSplname"),
                'image' => $this->str("{$p}GSpimg"),
                'games' => $this->int("{$p}GSpgp"),
                'timePlayed' => $this->str("{$p}GSpmp"),
                'shotsAgainst' => $this->int("{$p}GSpsog"),
                'savePercentage' => $this->float("{$p}GSpsp"),
                'goalsAgainstAverage' => $this->float("{$p}GSpgaa"),
                'shutouts' => $this->int("{$p}GSpso"),
                'playerId' => $this->playerId($own, $this->str("{$p}GSpnr"), $this->str("{$p}GSplname")),
            ],
            'season' => [
                'rank' => $this->int("{$p}place"),
                'games' => $this->int("{$p}gp"),
                'points' => $this->int("{$p}p"),
                'wins' => $this->int("{$p}s3"),
                'overtimeWins' => $this->int("{$p}s2"),
                'overtimeLosses' => $this->int("{$p}n1"),
                'losses' => $this->int("{$p}n0"),
                'goalsFor' => $this->int("{$p}gf"),
                'goalsForPerGame' => $this->float("{$p}gfpg"),
                'goalsAgainst' => $this->int("{$p}ga"),
                'goalsAgainstPerGame' => $this->float("{$p}gapg"),
                'penaltyMinutes' => $this->int("{$p}pen"),
                'penaltyMinutesPerGame' => $this->float("{$p}penpg"),
                'shotsOnGoal' => $this->int("{$p}sogall"),
                'powerplayGoals' => $this->int("{$p}ppg"),
                'powerplays' => $this->int("{$p}pps"),
                'powerplayPercentage' => $this->float("{$p}ppq"),
                'penaltyKills' => $this->int("{$p}pks"),
                'penaltyKillPercentage' => $this->float("{$p}pkq"),
                'averageAttendance' => $this->int("{$p}vtq"),
            ],
        ];
    }

    private function startingSix(string $p, bool $own): array
    {
        return $this->rows(["{$p}SSpname"], function (int $i) use ($p, $own) {
            $name = $this->str("{$p}SSpname$i");
            // "B. Eckl" -> "Eckl"
            $lastname = preg_replace('/^\S+\.\s*/u', '', (string) $name);

            return [
                'number' => $this->int("{$p}SSpnr$i"),
                'numberLabel' => $this->str("{$p}SSpnrcp$i"),
                'name' => $name,
                'image' => $this->str("{$p}SSpimg$i"),
                'playerId' => $this->playerId($own, $this->str("{$p}SSpnr$i"), $lastname),
            ];
        });
    }

    /**
     * Die 22 Plaetze sind nach Positionen in Viererbloecken geordnet: 1-12 Stuermer, 13-20
     * Verteidiger, 21-22 Torhueter. Reihe n belegt also die Plaetze n, n+4, n+8, n+12, n+16.
     */
    private function lineup(string $p, bool $own): array
    {
        $lines = [];
        for ($line = 1; $line <= 4; ++$line) {
            $forwards = array_values(array_filter(array_map(
                fn (int $slot) => $this->lineupPlayer($p, $slot, $own),
                [$line, $line + 4, $line + 8],
            )));
            $defense = array_values(array_filter(array_map(
                fn (int $slot) => $this->lineupPlayer($p, $slot, $own),
                [$line + 12, $line + 16],
            )));
            if ($forwards !== [] || $defense !== []) {
                $lines[] = ['line' => $line, 'forwards' => $forwards, 'defense' => $defense];
            }
        }

        return [
            'lines' => $lines,
            'goalies' => array_values(array_filter([
                $this->lineupPlayer($p, 21, $own),
                $this->lineupPlayer($p, 22, $own),
            ])),
        ];
    }

    private function lineupPlayer(string $p, int $slot, bool $own): ?array
    {
        $lastname = $this->str("{$p}LUplname$slot");
        if ($lastname === null) {
            return null;
        }

        return [
            'number' => $this->int("{$p}LUpnr$slot"),
            'firstname' => $this->str("{$p}LUpffname$slot"),
            'lastname' => $lastname,
            'playerId' => $this->playerId($own, $this->str("{$p}LUpnr$slot"), $lastname),
        ];
    }

    private function goals(?string $ownSide): array
    {
        $goals = [];
        foreach (self::PERIOD_PREFIXES as $period => $prefix) {
            $rows = $this->rows(["{$prefix}goal"], function (int $i) use ($period, $prefix, $ownSide) {
                $logo = $this->str("{$prefix}logo$i");
                $side = $this->sideOfLogo($logo);
                $number = $this->str("{$prefix}pnr$i");
                $lastname = $this->str("{$prefix}plname$i");

                return [
                    'period' => $period,
                    'time' => $this->str("{$prefix}goaltime$i"),
                    'score' => $this->str("{$prefix}goal$i"),
                    'team' => $side,
                    'scorer' => [
                        'number' => $this->int("{$prefix}pnr$i"),
                        'firstname' => $this->str("{$prefix}pfname$i"),
                        'lastname' => $lastname,
                        'playerId' => $this->playerId($side !== null && $side === $ownSide, $number, $lastname),
                    ],
                ];
            });
            array_push($goals, ...$rows);
        }

        return $goals;
    }

    /**
     * Die Logo-Adressen von Tor und Team unterscheiden sich, der erste Block bis zur "7" ist je
     * Team gleich (".../logo/G4ZTAOK7...").
     */
    private function sideOfLogo(?string $logo): ?string
    {
        $key = static fn (?string $url) => $url === null ? null : substr(basename($url), 0, 8);

        return match (true) {
            $logo === null => null,
            $key($logo) === $key($this->str('HTlogo')) => 'home',
            $key($logo) === $key($this->str('ATlogo')) => 'away',
            default => null,
        };
    }

    private function gameStats(string $p): array
    {
        $byPeriod = $this->str("GA{$p}sogd");

        return [
            'shotsOnGoal' => $this->int("GA{$p}sog"),
            'shotsOnGoalByPeriod' => $byPeriod === null ? [] : array_map('intval', explode('/', $byPeriod)),
            'faceoffsWon' => $this->int("GA{$p}fow"),
            'faceoffPercentage' => $this->float("GA{$p}foq"),
            'powerplayGoals' => $this->int("GA{$p}ppg"),
            'powerplayPercentage' => $this->float("GA{$p}ppq"),
            'penaltyMinutes' => $this->int("GA{$p}penmin"),
        ];
    }

    /**
     * Nummerierte Schluessel (name1, name2, …) als Liste; Eintraege ohne die Pflichtfelder entfallen.
     *
     * @param list<string> $required Schluessel ohne Nummer
     */
    private function rows(array $required, \Closure $row): array
    {
        $rows = [];
        for ($i = 1; \array_key_exists($required[0].$i, $this->raw); ++$i) {
            foreach ($required as $key) {
                if ($this->str($key.$i) === null) {
                    continue 2;
                }
            }
            $rows[] = $row($i);
        }

        return $rows;
    }

    private function playerId(bool $own, ?string $number, ?string $lastname): ?int
    {
        if (!$own || $number === null || $lastname === null) {
            return null;
        }

        return $this->players[$this->playerKey($number, $lastname)] ?? null;
    }

    private function playerKey(mixed $number, string $lastname): string
    {
        return (int) $number.'|'.mb_strtolower(trim($lastname));
    }

    private function str(string $key): ?string
    {
        $value = trim((string) ($this->raw[$key] ?? ''));

        return $value === '' ? null : $value;
    }

    private function int(string $key): ?int
    {
        $value = $this->str($key);

        return $value !== null && preg_match('/^-?\d+/', $value) ? (int) $value : null;
    }

    private function float(string $key): ?float
    {
        $value = $this->str($key);

        return $value !== null && preg_match('/^-?\d+(\.\d+)?/', $value) ? (float) $value : null;
    }
}
