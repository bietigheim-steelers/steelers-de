<?php

declare(strict_types=1);

namespace App\Gameday;

use Doctrine\DBAL\Connection;

/**
 * Baut aus einer Ausgabe alle Daten, die die Templates brauchen. Die Vorschau rendert das Ergebnis
 * direkt, "Generieren" speichert es als JSON in tl_gameday_issue.snapshot.
 */
class GamedaySnapshotBuilder
{
    public function __construct(
        private readonly Connection $connection,
        private readonly GamedayContextFactory $contexts,
        private readonly GamedayPageTypeRegistry $registry,
        private readonly GamedayImages $images,
    ) {
    }

    /**
     * @return array{snapshot: array<string, mixed>, warnings: list<string>, slots: list<array<string, mixed>>}
     */
    public function build(int $issueId, bool $includeHidden = false): array
    {
        $context = $this->contexts->create($issueId);

        if ($context->game === null) {
            $context->warn('Der Ausgabe ist kein Spiel zugeordnet.');
        }

        $records = $this->connection->fetchAllAssociative(
            'SELECT * FROM tl_gameday_page WHERE pid = ?'.($includeHidden ? '' : ' AND published = 1').' ORDER BY sorting',
            [$issueId]
        );

        $pages = [];
        $slotList = [];

        foreach ($records as $record) {
            $type = (string) $record['pageType'];

            if (!\in_array($type, MediaSlots::PAGE_TYPES, true)) {
                continue;
            }

            // Ausgeblendete Seiten (nur für den Editor) zählen nicht und warnen nicht
            $visible = (bool) $record['published'];
            $number = $visible ? \count($pages) + 1 : 0;
            $data = $this->registry->resolve($record, $visible ? $context : clone $context);
            $media = json_decode((string) $record['media'], true) ?: [];
            $images = [];
            $slots = [];

            foreach (MediaSlots::forPage($type, $data) as $key => $slot) {
                // Direkt hochgeladen geht vor der Dateiverwaltung
                $uploaded = $media[$key] ?? null;
                $images[$key] = $uploaded ?? ($slot['file'] !== null ? $this->images->fromUuid(
                    $record[$slot['file']],
                    (int) round($slot['width'] * MediaSlots::SCALE),
                    (int) round($slot['height'] * MediaSlots::SCALE),
                ) : null);
                $slots[] = [
                    'key' => $key,
                    'label' => $slot['label'],
                    'width' => $slot['width'],
                    'height' => $slot['height'],
                    'url' => $images[$key],
                    'uploaded' => $uploaded !== null,
                ];
            }

            if ($visible && \in_array($type, ['cover', 'image'], true) && $images['image'] === null) {
                $context->warn(\sprintf('Seite %d: Bild fehlt.', $number));
            }

            if ($visible) {
                $pages[] = [
                    'type' => $type,
                    'headline' => Fields::text($record, 'pageHeadline'),
                    'kicker' => Fields::text($record, 'pageKicker'),
                    'images' => $images,
                    'data' => $data,
                ];
            }

            $slotList[] = ['page' => (int) $record['id'], 'number' => $number, 'type' => $type, 'slots' => $slots];
        }

        if ($pages === []) {
            $context->warn('Die Ausgabe hat keine sichtbaren Seiten.');
        }

        return [
            'snapshot' => [
                'version' => 1,
                'issue' => [
                    'title' => Fields::text($context->issue, 'title'),
                    'number' => Fields::text($context->issue, 'issueNumber'),
                    'season' => GamedayFormat::season((string) ($context->round['season'] ?? '')),
                    'league' => (string) ($context->round['name'] ?? ''),
                ],
                'game' => $context->game === null ? null : $context->game + ['isHome' => $context->game['home']['id'] === $context->ownTeamId],
                'pages' => $pages,
            ],
            'warnings' => $context->warnings(),
            'slots' => $slotList,
        ];
    }
}
