<?php

declare(strict_types=1);

namespace App\Podcast;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Liest die Folgen aus einem Podcast-RSS-Feed. Der Inhalt ist fremd: HTML wird auf einfache
 * Textauszeichnung reduziert (insbesondere ohne Bilder, die beim Aufruf nachgeladen wuerden),
 * Adressen muessen https sein.
 */
class FeedParser
{
    private const ITUNES = 'http://www.itunes.com/dtds/podcast-1.0.dtd';

    private readonly HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $config = (new HtmlSanitizerConfig())
            ->allowElement('a', ['href'])
            ->allowLinkSchemes(['https', 'http', 'mailto'])
            ->forceAttribute('a', 'target', '_blank')
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->withMaxInputLength(100_000);

        foreach (['p', 'div', 'br', 'ul', 'ol', 'li', 'strong', 'b', 'em', 'i'] as $element) {
            $config = $config->allowElement($element);
        }

        $this->sanitizer = new HtmlSanitizer($config);
    }

    /**
     * @return list<array{id: string, title: string, subtitle: string, date: int, duration: int, audio: string, type: string, image: string, description: string}>
     *             neueste Folge zuerst
     *
     * @throws \UnexpectedValueException wenn die Antwort kein RSS-Feed ist
     */
    public function parse(string $xml): array
    {
        $previous = libxml_use_internal_errors(true);
        $feed = simplexml_load_string($xml, options: \LIBXML_NONET | \LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (false === $feed || !isset($feed->channel)) {
            throw new \UnexpectedValueException('Die Antwort ist kein RSS-Feed.');
        }

        $channelImage = (string) ($feed->channel->children(self::ITUNES)->image?->attributes()?->href ?? '');
        $episodes = [];

        foreach ($feed->channel->item as $item) {
            $audio = (string) ($item->enclosure['url'] ?? '');

            if (!str_starts_with($audio, 'https://')) {
                continue;
            }

            $itunes = $item->children(self::ITUNES);
            $image = (string) ($itunes->image?->attributes()?->href ?? '') ?: $channelImage;

            $episodes[] = [
                'id' => substr(sha1((string) $item->guid ?: $audio), 0, 12),
                'title' => $this->clean(trim((string) $item->title)),
                'subtitle' => $this->clean(trim((string) $itunes->subtitle)),
                'date' => (int) strtotime((string) $item->pubDate),
                'duration' => $this->seconds((string) $itunes->duration),
                'audio' => $audio,
                'type' => (string) ($item->enclosure['type'] ?? '') ?: 'audio/mpeg',
                'image' => str_starts_with($image, 'https://') ? $image : '',
                'description' => $this->clean(trim($this->sanitizer->sanitize((string) $item->description))),
            ];
        }

        usort($episodes, static fn (array $a, array $b): int => $b['date'] <=> $a['date']);

        return $episodes;
    }

    /** "01:07:30", "07:30" oder Sekunden. */
    private function seconds(string $duration): int
    {
        $seconds = 0;

        foreach (explode(':', trim($duration)) as $part) {
            $seconds = $seconds * 60 + (int) $part;
        }

        return $seconds;
    }

    /** Contao ersetzt Insert-Tags auf der fertigen Seite – fremder Text darf keine enthalten. */
    private function clean(string $text): string
    {
        return str_replace(['{{', '}}'], ['{ {', '} }'], $text);
    }
}
