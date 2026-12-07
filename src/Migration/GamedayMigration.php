<?php

namespace App\Migration;

use Contao\CoreBundle\Migration\AbstractMigration;
use Contao\CoreBundle\Migration\MigrationResult;
use Doctrine\DBAL\Connection;

/**
 * Legt die Tabellen des Spieltagsmagazins an (tl_gameday_issue, tl_gameday_page).
 *
 * Die Spalten entsprechen contao/dca/tl_gameday_*.php. Der Schema-Abgleich ist auf diesem
 * Datenbestand nicht benutzbar (siehe AGENTS.md): "contao:migrate --migrations-only".
 */
class GamedayMigration extends AbstractMigration
{
    private const OPTIONS = 'ENGINE = InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci';

    public function __construct(private readonly Connection $connection)
    {
    }

    public function shouldRun(): bool
    {
        return [] !== $this->missingTables();
    }

    public function run(): MigrationResult
    {
        $missing = $this->missingTables();

        foreach ($missing as $sql) {
            $this->connection->executeStatement($sql);
        }

        return $this->createResult(true, 'Created '.implode(', ', array_keys($missing)).'.');
    }

    /**
     * @return array<string, string> Tabelle => CREATE TABLE
     */
    private function missingTables(): array
    {
        $schemaManager = $this->connection->createSchemaManager();
        $options = self::OPTIONS;
        $definitions = [
            'tl_gameday_issue' => "CREATE TABLE tl_gameday_issue (
                id INT UNSIGNED AUTO_INCREMENT NOT NULL,
                tstamp INT UNSIGNED DEFAULT 0 NOT NULL,
                title VARCHAR(255) DEFAULT '' NOT NULL,
                alias VARCHAR(128) DEFAULT '' NOT NULL,
                issueNumber VARCHAR(16) DEFAULT '' NOT NULL,
                gameId INT UNSIGNED DEFAULT 0 NOT NULL,
                published TINYINT(1) DEFAULT 0 NOT NULL,
                generatedAt INT UNSIGNED DEFAULT 0 NOT NULL,
                generatedBy VARCHAR(255) DEFAULT '' NOT NULL,
                snapshot MEDIUMTEXT DEFAULT NULL,
                INDEX alias (alias),
                PRIMARY KEY (id)
            ) $options",

            'tl_gameday_page' => "CREATE TABLE tl_gameday_page (
                id INT UNSIGNED AUTO_INCREMENT NOT NULL,
                pid INT UNSIGNED DEFAULT 0 NOT NULL,
                sorting INT UNSIGNED DEFAULT 0 NOT NULL,
                tstamp INT UNSIGNED DEFAULT 0 NOT NULL,
                pageType VARCHAR(32) DEFAULT '' NOT NULL,
                published TINYINT(1) DEFAULT 0 NOT NULL,
                pageHeadline VARCHAR(255) DEFAULT '' NOT NULL,
                pageKicker VARCHAR(255) DEFAULT '' NOT NULL,
                gdBackgroundFile BINARY(16) DEFAULT NULL,
                gdImageFile BINARY(16) DEFAULT NULL,
                media TEXT DEFAULT NULL,
                gdText TEXT DEFAULT NULL,
                gdAuthor VARCHAR(255) DEFAULT '' NOT NULL,
                gdAuthorRole VARCHAR(255) DEFAULT '' NOT NULL,
                gdLink VARCHAR(2048) DEFAULT '' NOT NULL,
                gdPlaylist MEDIUMBLOB DEFAULT NULL,
                gdTeam VARCHAR(16) DEFAULT 'own' NOT NULL,
                gdFetch TINYINT(1) DEFAULT 0 NOT NULL,
                gdRoster MEDIUMBLOB DEFAULT NULL,
                gdScorers MEDIUMBLOB DEFAULT NULL,
                gdH2hGames VARCHAR(16) DEFAULT '' NOT NULL,
                gdH2hWins VARCHAR(16) DEFAULT '' NOT NULL,
                gdH2hLosses VARCHAR(16) DEFAULT '' NOT NULL,
                gdH2hGoals VARCHAR(16) DEFAULT '' NOT NULL,
                gdFacts MEDIUMBLOB DEFAULT NULL,
                gdDateFrom VARCHAR(11) DEFAULT '' NOT NULL,
                gdDateTo VARCHAR(11) DEFAULT '' NOT NULL,
                gdScheduleRows MEDIUMBLOB DEFAULT NULL,
                gdQuiz MEDIUMBLOB DEFAULT NULL,
                gdImprint MEDIUMBLOB DEFAULT NULL,
                INDEX pid (pid),
                PRIMARY KEY (id)
            ) $options",
        ];

        return array_filter(
            $definitions,
            static fn (string $table): bool => !$schemaManager->tablesExist([$table]),
            \ARRAY_FILTER_USE_KEY,
        );
    }
}
