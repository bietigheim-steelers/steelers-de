<?php

namespace App\Dca;

use Contao\DataContainer;
use Doctrine\DBAL\Connection;

/**
 * DCA-Callbacks fuer die Formular-Kategorie (tl_form.category).
 *
 * Die Kategorien sind keine feste Liste: Wer im Formular eine neue Kategorie tippt,
 * legt sie damit an. Vorschlaege und Gruppenueberschriften kommen aus den vorhandenen Werten.
 */
class FormCategoryDca
{
    public const FALLBACK_GROUP = 'Ohne Kategorie';

    public function __construct(private readonly Connection $connection)
    {
    }

    /**
     * options_callback (Datalist): alle bisher vergebenen Kategorien.
     *
     * @return list<string>
     */
    public function getCategories(?DataContainer $dc = null): array
    {
        return array_values(array_map('strval', $this->connection->fetchFirstColumn(
            "SELECT DISTINCT category FROM tl_form WHERE category != '' ORDER BY category"
        )));
    }

    /**
     * group_callback der Listenansicht: Kategorie als Ueberschrift.
     */
    public function formatGroup(string $group, ?string $mode, string $field, array $row, DataContainer $dc): string
    {
        $category = trim((string) ($row['category'] ?? ''));

        return '' === $category ? self::FALLBACK_GROUP : $category;
    }
}
