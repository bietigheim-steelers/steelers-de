<?php

declare(strict_types=1);

namespace App\Push;

use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;

/**
 * Verschickt fuer neu sichtbare News einen FCM-Push (Topics siehe send()).
 *
 * Ist FCM nicht konfiguriert (FcmClient::isConfigured()), passiert nichts.
 */
class NewsPushSender
{
    /** Topic fuer "alle News"; Nutzer ohne Kategorieauswahl abonnieren dieses. */
    public const TOPIC_ALL = 'news';
    private const TOPIC_CATEGORY_PREFIX = 'news_category_';
    /** FCM erlaubt hoechstens fuenf Topics je Bedingung. */
    private const MAX_TOPICS_PER_CONDITION = 5;
    private const BODY_LENGTH = 180;

    /**
     * @param list<int> $excludedArchives News aus diesen Archiven loesen nie einen Push aus
     * @param int       $maxAgeHours      aeltere News (nach Datum bzw. "Anzeigen ab") bekommen keinen Push mehr
     */
    public function __construct(
        private readonly Connection $connection,
        private readonly FcmClient $fcm,
        private readonly LoggerInterface $logger,
        private readonly array $excludedArchives = [7],
        private readonly int $maxAgeHours = 6,
    ) {
    }

    /**
     * Topic einer Kategorie. Wer es abonniert, bekommt die Kategorie und alles darunter.
     */
    public static function categoryTopic(int $categoryId): string
    {
        return self::TOPIC_CATEGORY_PREFIX.$categoryId;
    }

    public function run(): void
    {
        if (!$this->fcm->isConfigured()) {
            return;
        }

        foreach ($this->findPending() as $news) {
            // Atomar beanspruchen, damit sich ueberlappende Cron-Laeufe nicht doppelt senden.
            $claimed = $this->connection->executeStatement(
                'UPDATE tl_news SET push_sent_at = NOW() WHERE id = ? AND push_sent_at IS NULL',
                [$news['id']]
            );

            if (1 !== $claimed) {
                continue;
            }

            try {
                $this->send($news);
                $this->logger->info(sprintf('News push sent for news ID %d', $news['id']));
            } catch (\Throwable $e) {
                // Freigeben: der naechste Lauf versucht es erneut, solange die News nicht zu alt ist.
                $this->connection->executeStatement('UPDATE tl_news SET push_sent_at = NULL WHERE id = ?', [$news['id']]);
                $this->logger->error(sprintf('News push failed for news ID %d: %s', $news['id'], $e->getMessage()));
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function findPending(): array
    {
        $now = time();
        $params = [$now, $now, $now - $this->maxAgeHours * 3600];
        $sql = "SELECT id, headline, teaser FROM tl_news
            WHERE published = '1'
              AND (start = '' OR start IS NULL OR start <= ?)
              AND (stop = '' OR stop IS NULL OR stop > ?)
              AND push_sent_at IS NULL
              AND GREATEST(`time`, IF(start = '' OR start IS NULL, 0, start)) >= ?";

        if ([] !== $this->excludedArchives) {
            $sql .= ' AND pid NOT IN ('.implode(',', array_fill(0, \count($this->excludedArchives), '?')).')';
            array_push($params, ...$this->excludedArchives);
        }

        return $this->connection->fetchAllAssociative($sql.' ORDER BY `time` ASC', $params);
    }

    /**
     * Sendet an "alle News" und an die Topics der Kategorien der News samt aller uebergeordneten
     * Kategorien – so bekommt, wer "1. Mannschaft" abonniert hat, auch alles darunter.
     *
     * Die Topics stehen in einer Bedingung ("a" in topics || "b" in topics): FCM stellt ein Geraet,
     * das mehrere davon abonniert hat, nur einmal zu. Mehr als fuenf Topics passen nicht in eine
     * Bedingung; dann gibt es mehrere Nachrichten, und nur ein Geraet mit Abos in verschiedenen
     * Bloecken bekommt den Push doppelt.
     *
     * @param array<string, mixed> $news
     */
    private function send(array $news): void
    {
        $topics = [self::TOPIC_ALL];
        foreach ($this->categoryIdsWithAncestors((int) $news['id']) as $id) {
            $topics[] = self::categoryTopic($id);
        }

        foreach (array_chunk($topics, self::MAX_TOPICS_PER_CONDITION) as $chunk) {
            $this->post($news, $chunk);
        }
    }

    /**
     * @param array<string, mixed> $news
     * @param list<string>         $topics
     */
    private function post(array $news, array $topics): void
    {
        $condition = implode(' || ', array_map(static fn (string $t): string => sprintf("'%s' in topics", $t), $topics));

        $this->fcm->send([
            'condition' => $condition,
            'notification' => [
                'title' => $this->plain((string) $news['headline']),
                'body' => $this->body($news),
            ],
            'data' => ['newsId' => (string) $news['id']],
        ]);
    }

    /**
     * Text des Pushs: "Kategorie: Teaser" (erste zugewiesene, veroeffentlichte Kategorie);
     * ohne Teaser nur die Kategorie.
     *
     * @param array<string, mixed> $news
     */
    private function body(array $news): string
    {
        $teaser = $this->plain((string) $news['teaser']);
        $category = $this->connection->fetchOne(
            "SELECT COALESCE(NULLIF(c.frontendTitle, ''), c.title) FROM tl_news_categories nc
             JOIN tl_news_category c ON c.id = nc.category_id
             WHERE nc.news_id = ? AND c.published = '1'
             ORDER BY c.sorting LIMIT 1",
            [$news['id']]
        );
        $category = \is_string($category) ? trim($category) : '';

        return $this->truncate(implode(': ', array_filter([$category, $teaser], static fn (string $part): bool => '' !== $part)));
    }

    /**
     * IDs der veroeffentlichten Kategorien der News plus aller Vorfahren (tl_news_category.pid).
     *
     * @return list<int>
     */
    private function categoryIdsWithAncestors(int $newsId): array
    {
        $parents = $this->connection->fetchAllKeyValue('SELECT id, pid FROM tl_news_category');
        $assigned = $this->connection->fetchFirstColumn(
            "SELECT c.id FROM tl_news_categories nc JOIN tl_news_category c ON c.id = nc.category_id
             WHERE nc.news_id = ? AND c.published = '1'",
            [$newsId]
        );

        $ids = [];
        foreach ($assigned as $id) {
            // Die Zaehlgrenze schuetzt vor Zyklen in fehlerhaften Baeumen.
            for ($id = (int) $id, $depth = 0; $id > 0 && !isset($ids[$id]) && $depth < 20; $id = (int) ($parents[$id] ?? 0), ++$depth) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    private function truncate(string $text): string
    {
        return mb_strlen($text) > self::BODY_LENGTH ? rtrim(mb_substr($text, 0, self::BODY_LENGTH - 1)).'…' : $text;
    }

    private function plain(string $html): string
    {
        $html = preg_replace('#</(p|div|li|h[1-6])>|<br\s*/?>#i', ' ', $html) ?? $html;
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }
}
