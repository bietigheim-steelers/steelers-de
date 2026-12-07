<?php

declare(strict_types=1);

namespace App\Dca;

use App\Gameday\CoverHeadline;
use App\Gameday\LeagueData;
use App\Gameday\LeagueImport;
use Contao\DataContainer;
use Contao\Message;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;

/**
 * Backend-Callbacks des Spieltagsmagazins (tl_gameday_issue, tl_gameday_page).
 */
class GamedayDca
{
    public function __construct(
        private readonly Connection $connection,
        private readonly LeagueData $league,
        private readonly LeagueImport $import,
    ) {
    }

    public function issueLabel(array $row): string
    {
        $state = (int) $row['generatedAt'] === 0
            ? 'noch nicht generiert'
            : 'generiert '.date('d.m.Y H:i', (int) $row['generatedAt']).($row['published'] ? '' : ', offline');

        return \sprintf(
            '%s%s <span class="label-info">[%s]</span>',
            $row['issueNumber'] !== '' ? 'N° '.StringUtil::specialchars($row['issueNumber']).' · ' : '',
            StringUtil::specialchars($row['title']),
            $state,
        );
    }

    /**
     * Die Titelseite setzt ihre Überschrift in eine Zeile, deshalb ist sie dort begrenzt.
     */
    public function checkHeadline(mixed $value, DataContainer $dc): string
    {
        $value = (string) $value;
        $type = $this->connection->fetchOne('SELECT pageType FROM tl_gameday_page WHERE id = ?', [(int) $dc->id]);

        if ($type === 'cover' && mb_strlen(html_entity_decode($value, \ENT_QUOTES | \ENT_HTML5)) > CoverHeadline::MAX_LENGTH) {
            throw new \RuntimeException(\sprintf('Auf der Titelseite höchstens %d Zeichen.', CoverHeadline::MAX_LENGTH));
        }

        return $value;
    }

    public function pageRecord(array $row): string
    {
        $type = $GLOBALS['TL_LANG']['tl_gameday_page']['types'][$row['pageType']] ?? $row['pageType'];
        $summary = (string) $row['pageHeadline'];

        if (\in_array($row['pageType'], ['roster', 'topscorer'], true)) {
            $summary = trim($summary.' ('.($GLOBALS['TL_LANG']['tl_gameday_page']['teams'][$row['gdTeam']] ?? '').')');
        }

        return \sprintf(
            '<div class="tl_content_left"><strong>%s</strong>%s</div>',
            StringUtil::specialchars((string) $type),
            $summary !== '' ? ' &ndash; '.StringUtil::specialchars($summary) : '',
        );
    }

    /**
     * @return array<int, string> Spiel-ID => "29.11.2026 · Heim – Gast (Runde)"
     */
    public function gameOptions(): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT g.id, g.gamedate, r.name AS roundName, r.season, h.name AS home, a.name AS away
             FROM tl_tilastot_client_games g
             LEFT JOIN tl_tilastot_client_rounds r ON r.id = g.round
             LEFT JOIN tl_tilastot_client_standings h ON h.round = g.round AND h.tilastotid = g.hometeam
             LEFT JOIN tl_tilastot_client_standings a ON a.round = g.round AND a.tilastotid = g.awayteam
             ORDER BY g.gamedate DESC
             LIMIT 300'
        );
        $options = [];

        foreach ($rows as $row) {
            $options[(int) $row['id']] = StringUtil::specialchars(\sprintf(
                '%s · %s – %s (%s %s)',
                date('d.m.Y', (int) $row['gamedate']),
                $row['home'] ?? '?',
                $row['away'] ?? '?',
                $row['roundName'],
                $row['season'],
            ));
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    public function playerOptions(): array
    {
        $options = [];

        foreach ($this->league->roster() as $player) {
            $options[$player['id']] = StringUtil::specialchars($player['name']);
        }

        asort($options);

        return $options;
    }

    public function saveAlias(mixed $value, DataContainer $dc): string
    {
        $id = (int) $dc->id;
        $alias = trim((string) $value);

        if ($alias === '') {
            $title = (string) $this->connection->fetchOne('SELECT title FROM tl_gameday_issue WHERE id = ?', [$id]);
            $alias = StringUtil::generateAlias($title) ?: 'ausgabe-'.$id;

            return $this->aliasExists($alias, $id) ? $alias.'-'.$id : $alias;
        }

        if ($this->aliasExists($alias, $id)) {
            throw new \RuntimeException(\sprintf($GLOBALS['TL_LANG']['ERR']['aliasExists'], $alias));
        }

        return $alias;
    }

    /**
     * "Daten vom Liga-Import holen": schreibt Kader bzw. Topscorer in die Zeilen der Seite und setzt
     * die Checkbox zurück. Die Zeilen bleiben danach von Hand änderbar.
     */
    public function fetchLeagueData(DataContainer $dc): void
    {
        $page = $this->connection->fetchAssociative('SELECT id, gdFetch FROM tl_gameday_page WHERE id = ?', [(int) $dc->id]);

        if (!$page || !$page['gdFetch']) {
            return;
        }

        $this->connection->update('tl_gameday_page', ['gdFetch' => 0], ['id' => $page['id']]);

        try {
            Message::addConfirmation(\sprintf('%d Zeilen vom Liga-Import übernommen.', $this->import->import((int) $page['id'])));
        } catch (\Throwable $exception) {
            Message::addError('Liga-Import fehlgeschlagen: '.StringUtil::specialchars($exception->getMessage()));
        }
    }

    private function aliasExists(string $alias, int $id): bool
    {
        return (bool) $this->connection->fetchOne('SELECT id FROM tl_gameday_issue WHERE alias = ? AND id != ?', [$alias, $id]);
    }
}
