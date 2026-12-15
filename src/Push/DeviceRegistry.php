<?php

declare(strict_types=1);

namespace App\Push;

use Doctrine\DBAL\Connection;

/**
 * Verwaltet die Push-Registrierungen der App (tl_app_device) und gleicht die Topic-Abos bei FCM ab.
 *
 * Erlaubte Topics: die Kanaele "news" (alle News), "games", "results" und je News-Kategorie
 * "news_category_<id>" (siehe NewsPushSender::categoryTopic). Gespeichert wird der Soll-Stand je Token,
 * damit ein erneutes Registrieren nur die Differenz bei FCM aendert.
 */
class DeviceRegistry
{
    public const CHANNELS = ['news', 'games', 'results'];
    public const PLATFORMS = ['ios', 'android'];

    public function __construct(private readonly Connection $connection, private readonly FcmClient $fcm)
    {
    }

    /**
     * @param list<string> $topics bereits validiert (siehe validTopics())
     *
     * @return bool true = neu angelegt, false = aktualisiert
     *
     * @throws InvalidDeviceTokenException
     */
    public function register(string $token, string $platform, array $topics, string $appVersion, string $locale): bool
    {
        $row = $this->connection->fetchAssociative('SELECT topics FROM tl_app_device WHERE token = ?', [$token]);
        $old = $row ? $this->decode((string) $row['topics']) : [];
        $topics = array_values(array_unique($topics));

        // Erst bei FCM, dann in der DB: scheitert FCM, bleibt der gespeicherte Stand der echte.
        foreach (array_diff($topics, $old) as $topic) {
            $this->fcm->subscribe($token, $topic);
        }
        foreach (array_diff($old, $topics) as $topic) {
            $this->unsubscribeQuietly($token, $topic);
        }

        $data = [
            'tstamp' => time(),
            'platform' => $platform,
            'topics' => json_encode($topics),
            'appVersion' => mb_substr($appVersion, 0, 32),
            'locale' => mb_substr($locale, 0, 16),
        ];

        if ($row) {
            $this->connection->update('tl_app_device', $data, ['token' => $token]);

            return false;
        }

        $this->connection->insert('tl_app_device', $data + ['token' => $token]);

        return true;
    }

    public function unregister(string $token): void
    {
        $row = $this->connection->fetchAssociative('SELECT topics FROM tl_app_device WHERE token = ?', [$token]);

        foreach ($row ? $this->decode((string) $row['topics']) : [] as $topic) {
            $this->unsubscribeQuietly($token, $topic);
        }

        $this->connection->delete('tl_app_device', ['token' => $token]);
    }

    /**
     * Filtert die uebergebenen Topics auf erlaubte Werte; Rueckgabe null, wenn etwas Unbekanntes dabei ist.
     *
     * @param list<mixed> $topics
     *
     * @return list<string>|null
     */
    public function validTopics(array $topics): ?array
    {
        $categoryIds = array_map(
            static fn ($id): string => NewsPushSender::categoryTopic((int) $id),
            $this->connection->fetchFirstColumn("SELECT id FROM tl_news_category WHERE published = '1'")
        );
        $allowed = array_merge(self::CHANNELS, $categoryIds);

        foreach ($topics as $topic) {
            if (!\is_string($topic) || !\in_array($topic, $allowed, true)) {
                return null;
            }
        }

        return array_values(array_unique($topics));
    }

    private function unsubscribeQuietly(string $token, string $topic): void
    {
        try {
            $this->fcm->unsubscribe($token, $topic);
        } catch (InvalidDeviceTokenException) {
            // Token ist bei FCM ohnehin unbekannt – dann ist auch kein Abo mehr da.
        }
    }

    /**
     * @return list<string>
     */
    private function decode(string $json): array
    {
        $topics = json_decode($json, true);

        return \is_array($topics) ? array_values(array_filter($topics, '\is_string')) : [];
    }
}
