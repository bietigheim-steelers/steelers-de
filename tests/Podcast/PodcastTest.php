<?php

declare(strict_types=1);

namespace App\Tests\Podcast;

use App\Podcast\EpisodeProvider;
use App\Podcast\FeedParser;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class PodcastTest extends TestCase
{
    private const FEED = <<<'XML'
        <?xml version="1.0" encoding="UTF-8"?>
        <rss version="2.0" xmlns:itunes="http://www.itunes.com/dtds/podcast-1.0.dtd"><channel>
          <item>
            <guid>alt</guid><title>Alt</title><pubDate>Mon, 01 Jun 2026 06:00:00 +0200</pubDate>
            <enclosure url="https://example.org/1.mp3" type="audio/mpeg"/><itunes:duration>90</itunes:duration>
          </item>
          <item>
            <guid>neu</guid><title>Neu {{env::x}}</title><pubDate>Wed, 01 Jul 2026 06:00:00 +0200</pubDate>
            <enclosure url="https://example.org/2.mp3" type="audio/mpeg"/><itunes:duration>01:07:30</itunes:duration>
            <itunes:image href="https://example.org/artwork-3000x3000.jpg"/>
            <description><![CDATA[<div onclick="x()">Text<img src="https://example.org/pixel.gif"><script>x()</script></div>]]></description>
          </item>
          <item><guid>ohne-audio</guid><title>Ohne Audio</title></item>
        </channel></rss>
        XML;

    private string $publicDir;

    protected function setUp(): void
    {
        $this->publicDir = sys_get_temp_dir().'/podcast-test-'.bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->publicDir.'/podcast-media/*') ?: []);
        @rmdir($this->publicDir.'/podcast-media');
        @rmdir($this->publicDir);
    }

    public function testParsesAndSanitizes(): void
    {
        $episodes = (new FeedParser())->parse(self::FEED);

        self::assertCount(2, $episodes);
        self::assertSame('Neu { {env::x} }', $episodes[0]['title']);
        self::assertSame(4050, $episodes[0]['duration']);
        self::assertSame('<div>Text</div>', $episodes[0]['description']);
        self::assertSame(90, $episodes[1]['duration']);
    }

    public function testCopiesCoverAndKeepsListWhenFeedFails(): void
    {
        $requested = [];
        $fail = false;
        $client = new MockHttpClient(function (string $method, string $url) use (&$requested, &$fail): MockResponse {
            $requested[] = $url;

            if (str_ends_with($url, '.jpg')) {
                return new MockResponse("\xFF\xD8\xFFbild");
            }

            return $fail ? new MockResponse('kaputt', ['http_code' => 500]) : new MockResponse(self::FEED);
        });
        $provider = new EpisodeProvider($client, new FeedParser(), new ArrayAdapter(), new NullLogger(), $this->publicDir);

        $episodes = $provider->episodes('https://example.org/feed');

        self::assertContains('https://example.org/artwork-300x300.jpg', $requested);
        self::assertFileExists($this->publicDir.$episodes[0]['image']);

        $fail = true;

        self::assertSame($episodes, $provider->refresh('https://example.org/feed'));
    }
}
