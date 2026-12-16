<?php

declare(strict_types=1);

namespace App\Podcast;

use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Haelt die Folgenliste je Feed vor. Aktualisiert wird stuendlich vom Cronjob; nur wenn noch
 * nichts gespeichert ist (z. B. nach cache:clear), holt der erste Seitenaufruf den Feed selbst.
 * Scheitert der Abruf, bleibt der letzte Stand stehen.
 *
 * Die Cover werden auf den eigenen Server kopiert, damit beim Seitenaufruf nichts von Dritten
 * geladen wird.
 */
class EpisodeProvider
{
    private const MEDIA_DIR = 'podcast-media';
    private const MAX_IMAGE_BYTES = 3_000_000;
    private const RETRY_AFTER = 300;
    /** Dateianfang => Endung */
    private const IMAGE_TYPES = ["\xFF\xD8\xFF" => 'jpg', "\x89PNG" => 'png'];

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly FeedParser $parser,
        #[Autowire(service: 'cache.app')]
        private readonly CacheItemPoolInterface $cache,
        private readonly LoggerInterface $logger,
        #[Autowire('%kernel.project_dir%/public')]
        private readonly string $publicDir,
    ) {
    }

    public function episodes(string $feedUrl): array
    {
        $item = $this->cache->getItem($this->key($feedUrl));

        return $item->isHit() ? $item->get() : $this->refresh($feedUrl);
    }

    public function refresh(string $feedUrl): array
    {
        $item = $this->cache->getItem($this->key($feedUrl));

        try {
            $xml = $this->httpClient->request('GET', $feedUrl, ['timeout' => 8, 'max_duration' => 20])->getContent();
            $episodes = $this->parser->parse($xml);

            if ([] === $episodes) {
                throw new \UnexpectedValueException('Der Feed enthält keine Folgen.');
            }
        } catch (\Throwable $e) {
            $this->logger->error('Podcast-Feed konnte nicht geladen werden: '.$e->getMessage());

            if ($item->isHit()) {
                return $item->get();
            }

            // Nicht bei jedem Seitenaufruf erneut versuchen.
            $this->cache->save($item->set([])->expiresAfter(self::RETRY_AFTER));

            return [];
        }

        $covers = [];
        foreach ($episodes as &$episode) {
            $url = $episode['image'];
            $episode['image'] = '' === $url ? '' : ($covers[$url] ??= $this->localImage($url));
        }
        unset($episode);

        // Ohne expiresAfter(): der Eintrag bleibt, bis der naechste erfolgreiche Abruf ihn ersetzt.
        $this->cache->save($item->set($episodes));

        return $episodes;
    }

    /**
     * Kopiert ein Cover und liefert seine Adresse auf dieser Seite, sonst einen Leerstring.
     * Vorhandene Dateien werden nicht erneut geladen; geaenderte Cover haben eine neue Adresse.
     */
    private function localImage(string $url): string
    {
        $name = self::MEDIA_DIR.'/'.sha1($url);

        foreach (self::IMAGE_TYPES as $extension) {
            if (is_file($this->publicDir.'/'.$name.'.'.$extension)) {
                return '/'.$name.'.'.$extension;
            }
        }

        // Der Feed nennt die 3000-px-Fassung (> 1 MB); zuerst die kleine versuchen.
        foreach (array_unique([str_replace('-3000x3000.', '-300x300.', $url), $url]) as $candidate) {
            try {
                $response = $this->httpClient->request('GET', $candidate, ['timeout' => 5, 'max_duration' => 10]);

                if (200 !== $response->getStatusCode()) {
                    continue;
                }

                $content = $response->getContent();
            } catch (\Throwable $e) {
                $this->logger->warning('Podcast-Cover konnte nicht geladen werden: '.$e->getMessage());

                continue;
            }

            // Nur echte Bilder ablegen, der Ordner ist oeffentlich.
            $extension = null;
            foreach (self::IMAGE_TYPES as $magic => $type) {
                $extension ??= str_starts_with($content, $magic) ? $type : null;
            }

            if (null === $extension || \strlen($content) > self::MAX_IMAGE_BYTES) {
                continue;
            }

            $file = $name.'.'.$extension;
            $target = $this->publicDir.'/'.$file;

            if ((is_dir(\dirname($target)) || @mkdir(\dirname($target), 0775, true)) && false !== @file_put_contents($target, $content)) {
                return '/'.$file;
            }
        }

        return '';
    }

    private function key(string $feedUrl): string
    {
        return 'podcast_'.sha1($feedUrl);
    }
}
