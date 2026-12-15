<?php

declare(strict_types=1);

namespace App\Push;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Google\Auth\FetchAuthTokenCache;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Duenner Client fuer Firebase Cloud Messaging: Nachrichten senden (HTTP v1) und
 * Geraete bei Topics an-/abmelden (FCM-v1-API topicSubscriptions). Geraete werden ueber ihre Firebase
 * Installation ID (FID) angesprochen; die API akzeptiert auch klassische Registrierungstoken.
 * Auth per OAuth-Token aus der Service-Account-JSON.
 *
 * Ist projectId oder serviceAccountFile leer, ist isConfigured() false und es darf nichts aufgerufen werden.
 */
class FcmClient
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';
    private const TIMEOUT = 8;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CacheItemPoolInterface $cache,
        private readonly string $projectId,
        private readonly string $serviceAccountFile,
    ) {
    }

    public function isConfigured(): bool
    {
        return '' !== $this->projectId && '' !== $this->serviceAccountFile;
    }

    /**
     * @param array<string, mixed> $message Inhalt von "message" (topic/condition, notification, data)
     */
    public function send(array $message): void
    {
        $response = $this->httpClient->request(
            'POST',
            sprintf('https://fcm.googleapis.com/v1/projects/%s/messages:send', rawurlencode($this->projectId)),
            [
                'timeout' => self::TIMEOUT,
                'headers' => ['Authorization' => 'Bearer '.$this->getAccessToken()],
                'json' => ['message' => $message],
            ]
        );

        if ($response->getStatusCode() >= 400) {
            throw new \RuntimeException(sprintf('FCM answered %d: %s', $response->getStatusCode(), mb_substr($response->getContent(false), 0, 500)));
        }
    }

    /**
     * @throws InvalidDeviceTokenException wenn FCM das Token ablehnt
     */
    public function subscribe(string $deviceToken, string $topic): void
    {
        $this->manageTopic('POST', $deviceToken, $topic);
    }

    /**
     * @throws InvalidDeviceTokenException wenn FCM das Token ablehnt
     */
    public function unsubscribe(string $deviceToken, string $topic): void
    {
        $this->manageTopic('DELETE', $deviceToken, $topic);
    }

    private function manageTopic(string $method, string $deviceId, string $topic): void
    {
        $base = sprintf(
            'https://fcm.googleapis.com/v1/projects/%s/registrations/%s/topicSubscriptions',
            rawurlencode($this->projectId),
            rawurlencode($deviceId)
        );
        $url = 'POST' === $method ? $base.'?topicName='.rawurlencode($topic) : $base.'/'.rawurlencode($topic);

        $response = $this->httpClient->request($method, $url, [
            'timeout' => self::TIMEOUT,
            'headers' => ['Authorization' => 'Bearer '.$this->getAccessToken()],
            'json' => new \stdClass(),
        ]);

        $status = $response->getStatusCode();

        // 409: Abo besteht schon (POST) – gewollt, also Erfolg.
        if ($status < 400 || (409 === $status && 'POST' === $method)) {
            return;
        }

        // 404: die ID ist bei FCM nicht (mehr) gueltig bzw. das Abo existiert nicht.
        if (404 === $status) {
            throw new InvalidDeviceTokenException(mb_substr($response->getContent(false), 0, 200));
        }

        throw new \RuntimeException(sprintf('FCM topic %s answered %d: %s', $method, $status, mb_substr($response->getContent(false), 0, 500)));
    }

    private function getAccessToken(): string
    {
        $json = json_decode((string) file_get_contents($this->serviceAccountFile), true);

        if (!\is_array($json)) {
            throw new \RuntimeException('Service account file is missing or not valid JSON.');
        }

        // Das Token ist ~1 h gueltig; ueber den Cache wird es nicht bei jeder Anfrage neu geholt.
        $credentials = new FetchAuthTokenCache(new ServiceAccountCredentials(self::SCOPE, $json), ['lifetime' => 3000], $this->cache);
        $token = $credentials->fetchAuthToken()['access_token'] ?? null;

        if (!\is_string($token) || '' === $token) {
            throw new \RuntimeException('Could not fetch an OAuth token for FCM.');
        }

        return $token;
    }
}
