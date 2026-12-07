<?php

declare(strict_types=1);

namespace App\Gameday;

/**
 * Überschrift der Titelseite: immer eine Zeile über die volle Breite. Die Schriftgröße wird hier
 * aus den Zeichenbreiten berechnet statt im Browser gemessen, damit sie in Vorschau, Blätteransicht
 * und Übersicht ohne JavaScript gleich ist.
 */
final class CoverHeadline
{
    public const DEFAULT = 'Game Day';

    public const MAX_LENGTH = 20;

    /** Breite des Satzspiegels auf dem 720er Canvas (720 minus 44 px je Seite). */
    private const WIDTH = 632;

    /** Sehr kurze Wörter würden sonst höher als die halbe Seite. */
    private const MAX_SIZE = 390;

    /**
     * Vorschubbreiten von PP Right Grotesk Tall Regular in Tausendstel Geviert
     * (files/gameday/fonts). Bei einem Schriftwechsel neu auslesen.
     */
    private const WIDTHS = [
        'A' => 210, 'B' => 213, 'C' => 218, 'D' => 220, 'E' => 164, 'F' => 151, 'G' => 221, 'H' => 220,
        'I' => 102, 'J' => 205, 'K' => 217, 'L' => 150, 'M' => 352, 'N' => 256, 'O' => 220, 'P' => 210,
        'Q' => 220, 'R' => 219, 'S' => 201, 'T' => 191, 'U' => 218, 'V' => 206, 'W' => 360, 'X' => 202,
        'Y' => 208, 'Z' => 171, 'Ä' => 210, 'Ö' => 220, 'Ü' => 218,
        '0' => 214, '1' => 134, '2' => 206, '3' => 211, '4' => 212, '5' => 205, '6' => 214, '7' => 182,
        '8' => 214, '9' => 214,
        ' ' => 65, '.' => 102, ',' => 102, ':' => 102, ';' => 102, '!' => 109, '?' => 181, '&' => 262,
        "'" => 82, '-' => 148, '–' => 236, '+' => 220, '/' => 130, '#' => 260, '…' => 271,
    ];

    private const UNKNOWN_WIDTH = 260;

    public static function limit(string $text): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return trim(mb_substr($text, 0, self::MAX_LENGTH));
    }

    /**
     * Schriftgröße in Canvas-Pixeln, mit der der Text die Breite füllt.
     */
    public static function fontSize(string $text): int
    {
        $width = 0;

        // wie text-transform: uppercase (ß wird zu SS)
        foreach (mb_str_split(mb_strtoupper($text !== '' ? $text : self::DEFAULT)) as $char) {
            $width += self::WIDTHS[$char] ?? self::UNKNOWN_WIDTH;
        }

        // 1,5 % Reserve gegen Rundung und Rendering-Unterschiede
        return (int) min(self::MAX_SIZE, floor(self::WIDTH * 985 / max(1, $width)));
    }
}
