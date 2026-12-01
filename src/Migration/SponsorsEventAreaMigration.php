<?php

namespace App\Migration;

use Contao\CoreBundle\Migration\AbstractMigration;
use Contao\CoreBundle\Migration\MigrationResult;
use Doctrine\DBAL\Connection;

/**
 * Legt die Spalte für den Bereich eines Events (Sponsoren oder Kids-Club) an;
 * bestehende Events bleiben Sponsor-Events. Als Migration statt Schema-Abgleich,
 * siehe SponsorsEventTextsMigration.
 */
class SponsorsEventAreaMigration extends AbstractMigration
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function shouldRun(): bool
    {
        $schemaManager = $this->connection->createSchemaManager();

        return $schemaManager->tablesExist(['tl_sponsors_event'])
            && !isset($schemaManager->listTableColumns('tl_sponsors_event')['area']);
    }

    public function run(): MigrationResult
    {
        $this->connection->executeStatement(
            "ALTER TABLE tl_sponsors_event ADD area VARCHAR(16) DEFAULT 'sponsors' NOT NULL"
        );

        return $this->createResult(true, 'Added area to tl_sponsors_event.');
    }
}
