<?php

namespace App\Migration;

use Contao\CoreBundle\Migration\AbstractMigration;
use Contao\CoreBundle\Migration\MigrationResult;
use Doctrine\DBAL\Connection;

/**
 * Legt tl_form.category an und uebernimmt die Kategorie aus bestehenden Titeln.
 *
 * Titel der Form "Kategorie - Formular - Variante" (Trenner " - " oder " – ", mindestens
 * zwei Trenner) werden aufgeteilt: Der erste Teil wandert in "category", der Titel behaelt
 * "Formular - Variante". Titel mit nur einem Trenner bleiben unveraendert, weil dort nicht
 * erkennbar ist, ob der erste Teil eine Kategorie ist. Der Alias wird nicht angefasst.
 * Die Migration laeuft nur einmal: danach ist die Spalte vorhanden.
 */
class FormCategoryMigration extends AbstractMigration
{
    private const SEPARATOR = '/\s+[-–]\s+/u';

    public function __construct(private readonly Connection $connection)
    {
    }

    public function shouldRun(): bool
    {
        $schema = $this->connection->createSchemaManager();

        return $schema->tablesExist(['tl_form']) && !isset($schema->listTableColumns('tl_form')['category']);
    }

    public function run(): MigrationResult
    {
        $this->connection->executeStatement("ALTER TABLE tl_form ADD category VARCHAR(128) DEFAULT '' NOT NULL");

        $moved = 0;

        foreach ($this->connection->fetchAllAssociative('SELECT id, title FROM tl_form') as $row) {
            $parts = preg_split(self::SEPARATOR, (string) $row['title'], 2) ?: [];

            if (2 !== \count($parts) || 1 > preg_match_all(self::SEPARATOR, $parts[1])) {
                continue;
            }

            $this->connection->update('tl_form', ['category' => trim($parts[0]), 'title' => trim($parts[1])], ['id' => $row['id']]);
            ++$moved;
        }

        return $this->createResult(true, sprintf('Added tl_form.category, %d titles split into category and title.', $moved));
    }
}
