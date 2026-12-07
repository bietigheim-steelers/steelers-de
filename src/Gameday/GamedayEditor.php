<?php

declare(strict_types=1);

namespace App\Gameday;

use App\Dca\GamedayDca;
use Contao\Controller;
use Contao\System;
use Doctrine\DBAL\Connection;

/**
 * Bearbeiten im Magazin-Bildschirm. Welche Felder ein Seitentyp hat, steht nur in
 * contao/dca/tl_gameday_page.php (Subpaletten) – der Editor baut sein Formular daraus, ein neuer
 * Seitentyp braucht hier also nichts. Geschrieben werden nur die Felder des Typs; beim Typwechsel
 * bleiben die übrigen Spalten stehen.
 *
 * Die Aufrufer müssen das Contao-Framework initialisiert und die Berechtigung geprüft haben.
 */
class GamedayEditor
{
    private const TABLE = 'tl_gameday_page';
    private const SORT_STEP = 128;
    private const MAX_ROWS = 60;

    /** @var array<string, array<string, mixed>|null> Feldbeschreibungen (die Spielerauswahl ist teuer) */
    private array $described = [];

    public function __construct(
        private readonly Connection $connection,
        private readonly GamedaySnapshotBuilder $builder,
        private readonly GamedayDca $dca,
    ) {
    }

    /**
     * Beschreibung der Formulare je Seitentyp.
     *
     * @return array<string, array{label: string, import: bool, fields: list<array<string, mixed>>}>
     */
    public function schema(): array
    {
        Controller::loadDataContainer(self::TABLE);
        System::loadLanguageFile(self::TABLE);
        $schema = [];

        foreach (MediaSlots::PAGE_TYPES as $type) {
            $names = $this->fieldNames($type);
            $schema[$type] = [
                'label' => (string) ($GLOBALS['TL_LANG'][self::TABLE]['types'][$type] ?? $type),
                'import' => \in_array('gdFetch', $names, true),
                'fields' => [],
            ];

            foreach ($names as $name) {
                if ($field = $this->describe($name)) {
                    // Die Titelseite setzt ihre Überschrift in eine Zeile
                    if ($type === 'cover' && $name === 'pageHeadline') {
                        $field['maxlength'] = CoverHeadline::MAX_LENGTH;
                        $field['help'] = \sprintf('Eine Zeile, höchstens %d Zeichen. Leer: "%s".', CoverHeadline::MAX_LENGTH, CoverHeadline::DEFAULT);
                    }

                    $schema[$type]['fields'][] = $field;
                }
            }
        }

        return $schema;
    }

    /**
     * Alle Seiten (auch ausgeblendete) mit Werten und Bildplätzen, dazu die Warnungen und der
     * Snapshot der sichtbaren Seiten für die Vorschau.
     *
     * @return array{pages: list<array<string, mixed>>, warnings: list<string>, snapshot: array<string, mixed>}
     */
    public function state(int $issueId): array
    {
        $this->schema();
        $result = $this->builder->build($issueId, true);
        $slots = array_column($result['slots'], null, 'page');
        $pages = [];

        foreach ($this->records($issueId) as $record) {
            $type = (string) $record['pageType'];
            $values = [];

            foreach (\in_array($type, MediaSlots::PAGE_TYPES, true) ? MediaSlots::PAGE_TYPES : [] as $anyType) {
                // Werte aller Typen, damit ein Typwechsel im Formular nichts verliert
                foreach ($this->fieldNames($anyType) as $name) {
                    $values[$name] ??= $this->value($record, $name);
                }
            }

            $pages[] = [
                'id' => (int) $record['id'],
                'type' => $type,
                'published' => (bool) $record['published'],
                'number' => $slots[(int) $record['id']]['number'] ?? 0,
                'slots' => $slots[(int) $record['id']]['slots'] ?? [],
                'values' => array_filter($values, static fn (mixed $v): bool => $v !== null),
            ];
        }

        return ['pages' => $pages, 'warnings' => $result['warnings'], 'snapshot' => $result['snapshot']];
    }

    /**
     * @param array<string, mixed> $input type, published, values
     */
    public function save(int $issueId, int $pageId, array $input): void
    {
        $this->page($issueId, $pageId);
        $this->schema();
        $type = (string) ($input['type'] ?? '');

        if (!\in_array($type, MediaSlots::PAGE_TYPES, true)) {
            throw new \InvalidArgumentException('Unbekannter Seitentyp.');
        }

        $update = ['pageType' => $type, 'published' => !empty($input['published']) ? 1 : 0, 'tstamp' => time()];
        $values = (array) ($input['values'] ?? []);

        foreach ($this->fieldNames($type) as $name) {
            if (\array_key_exists($name, $values) && $this->describe($name) !== null) {
                $update[$name] = $this->normalize($name, $values[$name]);
            }
        }

        if ($type === 'cover' && isset($update['pageHeadline'])) {
            $update['pageHeadline'] = CoverHeadline::limit($update['pageHeadline']);
        }

        $this->connection->update(self::TABLE, $update, ['id' => $pageId]);
    }

    /**
     * @return int ID der neuen Seite, eingefügt hinter $afterId (0: ans Ende)
     */
    public function add(int $issueId, string $type, int $afterId = 0): int
    {
        if (!\in_array($type, MediaSlots::PAGE_TYPES, true)) {
            throw new \InvalidArgumentException('Unbekannter Seitentyp.');
        }

        $ids = array_map('intval', array_column($this->records($issueId), 'id'));
        $this->connection->insert(self::TABLE, ['pid' => $issueId, 'pageType' => $type, 'published' => 1, 'tstamp' => time()]);
        $id = (int) $this->connection->lastInsertId();
        $position = array_search($afterId, $ids, true);
        array_splice($ids, $position === false ? \count($ids) : $position + 1, 0, [$id]);
        $this->resort($ids);

        return $id;
    }

    /**
     * @param int $direction -1 nach vorn, 1 nach hinten
     */
    public function move(int $issueId, int $pageId, int $direction): void
    {
        $ids = array_map('intval', array_column($this->records($issueId), 'id'));
        $from = array_search($pageId, $ids, true);

        if ($from === false) {
            throw new \InvalidArgumentException('Seite nicht gefunden.');
        }

        $to = max(0, min(\count($ids) - 1, $from + ($direction < 0 ? -1 : 1)));
        array_splice($ids, $from, 1);
        array_splice($ids, $to, 0, [$pageId]);
        $this->resort($ids);
    }

    /**
     * Löscht wie Contao selbst: der Datensatz steht danach unter System > Wiederherstellen.
     */
    public function delete(int $issueId, int $pageId, int $userId): void
    {
        $record = $this->page($issueId, $pageId);

        $this->connection->transactional(function () use ($record, $pageId, $userId): void {
            $this->connection->insert('tl_undo', [
                'pid' => $userId,
                'tstamp' => time(),
                'fromTable' => self::TABLE,
                'query' => 'DELETE FROM '.self::TABLE.' WHERE id='.$pageId,
                'affectedRows' => 1,
                'data' => serialize([self::TABLE => [$record]]),
            ]);
            $this->connection->delete(self::TABLE, ['id' => $pageId]);
        });
    }

    /**
     * Bezeichnung, Nummer und Spiel der Ausgabe. Die Adresse bleibt der Einstellungsmaske
     * vorbehalten, weil sie die öffentliche URL ändert.
     *
     * @param array<string, mixed> $input
     */
    public function saveIssue(int $issueId, array $input): void
    {
        $title = mb_substr(trim((string) ($input['title'] ?? '')), 0, 255);

        if ($title === '') {
            throw new \InvalidArgumentException('Die Bezeichnung darf nicht leer sein.');
        }

        $this->connection->update('tl_gameday_issue', [
            'title' => $title,
            'issueNumber' => mb_substr(trim((string) ($input['issueNumber'] ?? '')), 0, 16),
            'gameId' => max(0, (int) ($input['gameId'] ?? 0)),
            'tstamp' => time(),
        ], ['id' => $issueId]);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function games(): array
    {
        return self::options($this->dca->gameOptions());
    }

    /**
     * Feldnamen der Subpalette eines Typs.
     *
     * @return list<string>
     */
    private function fieldNames(string $type): array
    {
        $palette = (string) ($GLOBALS['TL_DCA'][self::TABLE]['subpalettes']['pageType_'.$type] ?? '');

        return $palette === '' ? [] : explode(',', $palette);
    }

    /**
     * @return array<string, mixed>|null null für Felder, die der Editor anders abbildet
     *                                   (Dateiverwaltung → Bildplätze, gdFetch → Knopf)
     */
    private function describe(string $name): ?array
    {
        if (!\array_key_exists($name, $this->described)) {
            $this->described[$name] = $this->buildDescription($name);
        }

        return $this->described[$name];
    }

    private function buildDescription(string $name): ?array
    {
        $dca = $GLOBALS['TL_DCA'][self::TABLE]['fields'][$name] ?? null;

        if ($dca === null || $dca['inputType'] === 'fileTree' || $name === 'gdFetch') {
            return null;
        }

        $label = $GLOBALS['TL_LANG'][self::TABLE][$name] ?? [$name, ''];
        $field = [
            'name' => $name,
            'label' => (string) ($label[0] ?? $name),
            'help' => (string) ($label[1] ?? ''),
            'type' => match (true) {
                $dca['inputType'] === 'multiColumnWizard' => 'rows',
                ($dca['eval']['rgxp'] ?? '') === 'date' => 'date',
                default => $dca['inputType'],
            },
        ];

        if ($field['type'] === 'select') {
            $field['options'] = $this->fieldOptions($dca);
        }

        if ($field['type'] === 'rows') {
            $field['columns'] = [];

            foreach ($dca['eval']['columnFields'] as $key => $column) {
                preg_match('/width:\s*(\d+)/', (string) ($column['eval']['style'] ?? ''), $width);
                $field['columns'][] = [
                    'name' => $key,
                    'label' => (string) ($column['label'] ?? $key),
                    'type' => $column['inputType'],
                    'width' => (int) ($width[1] ?? 150),
                    'options' => $column['inputType'] === 'select' ? $this->fieldOptions($column) : null,
                ];
            }
        }

        return $field;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function fieldOptions(array $dca): array
    {
        if (isset($dca['options_callback'])) {
            $options = self::options($this->dca->{$dca['options_callback'][1]}());
        } else {
            $options = array_map(static fn (string $value): array => [
                'value' => $value,
                'label' => (string) ($dca['reference'][$value] ?? $value),
            ], $dca['options'] ?? []);
        }

        return !empty($dca['eval']['includeBlankOption']) ? [['value' => '', 'label' => '–'], ...$options] : $options;
    }

    /**
     * Die Callbacks der Eingabemaske liefern maskierte Texte; der Editor setzt sie als reinen Text ein.
     *
     * @param array<int|string, string> $options
     *
     * @return list<array{value: string, label: string}>
     */
    private static function options(array $options): array
    {
        $list = [];

        foreach ($options as $value => $label) {
            $list[] = ['value' => (string) $value, 'label' => html_entity_decode($label, \ENT_QUOTES | \ENT_HTML5, 'UTF-8')];
        }

        return $list;
    }

    private function value(array $record, string $name): mixed
    {
        $field = $this->describe($name);

        return match ($field['type'] ?? null) {
            null => null,
            'rows' => Fields::rows($record, $name),
            'date' => (int) $record[$name]
                ? (new \DateTimeImmutable('@'.(int) $record[$name]))->setTimezone(new \DateTimeZone('Europe/Berlin'))->format('Y-m-d')
                : '',
            default => Fields::text($record, $name),
        };
    }

    private function normalize(string $name, mixed $value): mixed
    {
        $field = $this->describe($name);
        $dca = $GLOBALS['TL_DCA'][self::TABLE]['fields'][$name];

        if ($field['type'] === 'rows') {
            return serialize($this->normalizeRows($field['columns'], \is_array($value) ? $value : []));
        }

        $value = \is_scalar($value) ? trim((string) $value) : '';

        if ($field['type'] === 'date') {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone('Europe/Berlin'));

            return $date ? (string) $date->getTimestamp() : '';
        }

        if ($field['type'] === 'select') {
            $allowed = array_column($field['options'], 'value');

            return \in_array($value, $allowed, true) ? $value : (string) ($allowed[0] ?? '');
        }

        return mb_substr($value, 0, (int) ($dca['eval']['maxlength'] ?? 10000));
    }

    /**
     * @param list<array<string, mixed>> $columns
     *
     * @return list<array<string, string>>
     */
    private function normalizeRows(array $columns, array $rows): array
    {
        $result = [];

        foreach (\array_slice(array_values($rows), 0, self::MAX_ROWS) as $row) {
            $clean = [];
            $content = '';

            foreach ($columns as $column) {
                $value = \is_array($row) && \is_scalar($row[$column['name']] ?? null) ? trim((string) $row[$column['name']]) : '';

                if ($column['type'] === 'select') {
                    $allowed = array_column($column['options'], 'value');
                    $value = \in_array($value, $allowed, true) ? $value : (string) ($allowed[0] ?? '');
                } else {
                    $value = mb_substr($value, 0, 500);
                    $content .= $value;
                }

                $clean[$column['name']] = $value;
            }

            // Eine Zeile nur mit Auswahlfeld zählt, wenn dort etwas gewählt wurde (Quiz: Spieler)
            if ($content !== '' || ($clean['player'] ?? '') !== '') {
                $result[] = $clean;
            }
        }

        return $result;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function records(int $issueId): array
    {
        return $this->connection->fetchAllAssociative('SELECT * FROM '.self::TABLE.' WHERE pid = ? ORDER BY sorting, id', [$issueId]);
    }

    /**
     * @return array<string, mixed>
     */
    private function page(int $issueId, int $pageId): array
    {
        $record = $this->connection->fetchAssociative('SELECT * FROM '.self::TABLE.' WHERE id = ? AND pid = ?', [$pageId, $issueId]);

        return $record ?: throw new \InvalidArgumentException('Seite nicht gefunden.');
    }

    /**
     * @param list<int> $ids in der gewünschten Reihenfolge
     */
    private function resort(array $ids): void
    {
        foreach ($ids as $index => $id) {
            $this->connection->update(self::TABLE, ['sorting' => ($index + 1) * self::SORT_STEP], ['id' => $id]);
        }
    }
}
