<?php

declare(strict_types=1);

namespace App\Gameday;

use Contao\StringUtil;

/**
 * Liest die Eingabefelder eines Datensatzes. Contao speichert Sonderzeichen teils als Entities;
 * der Snapshot enthält Klartext, maskiert wird erst im Template.
 */
final class Fields
{
    public static function text(array $record, string $field): string
    {
        return self::decode($record[$field] ?? '');
    }

    /**
     * @return list<string> Absätze (durch Leerzeilen getrennt)
     */
    public static function paragraphs(array $record, string $field = 'gdText'): array
    {
        $parts = preg_split('/\R\s*\R/u', self::text($record, $field)) ?: [];

        return array_values(array_filter(array_map('trim', $parts), static fn (string $p): bool => $p !== ''));
    }

    /**
     * Zeilen eines multiColumnWizard-Felds ohne leere Zeilen.
     *
     * @param list<string> $ignore Auswahlfelder: sie haben immer einen Wert und zählen nicht als Inhalt
     *
     * @return list<array<string, string>>
     */
    public static function rows(array $record, string $field, array $ignore = []): array
    {
        $rows = [];

        foreach (StringUtil::deserialize($record[$field] ?? null, true) as $row) {
            if (!\is_array($row)) {
                continue;
            }

            $row = array_map(self::decode(...), $row);

            if (implode('', array_diff_key($row, array_flip($ignore))) !== '') {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    private static function decode(mixed $value): string
    {
        return trim(html_entity_decode((string) $value, \ENT_QUOTES | \ENT_HTML5, 'UTF-8'));
    }
}
