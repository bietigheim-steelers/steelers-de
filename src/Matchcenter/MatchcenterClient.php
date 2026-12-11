<?php

declare(strict_types=1);

namespace App\Matchcenter;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class MatchcenterClient
{
    private const TIMEOUT = 5;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $url,
    ) {
    }

    /**
     * Ohne Adresse in parameters.yml wird nicht abgefragt.
     */
    public function isConfigured(): bool
    {
        return trim($this->url) !== '';
    }

    /**
     * @return array<string, mixed> das flache Objekt der Antwort
     */
    public function fetch(int $gameId): array
    {
        $data = $this->httpClient->request('GET', rtrim($this->url, '/').'/'.$gameId, [
            'timeout' => self::TIMEOUT,
            'max_duration' => 2 * self::TIMEOUT,
        ])->toArray();

        if (!isset($data[0]) || !\is_array($data[0])) {
            throw new \UnexpectedValueException('Antwort enthaelt kein Spiel.');
        }

        return $data[0];
    }
}
