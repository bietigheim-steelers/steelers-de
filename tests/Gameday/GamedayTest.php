<?php

declare(strict_types=1);

namespace App\Tests\Gameday;

use App\Gameday\CoverHeadline;
use App\Gameday\Fields;
use App\Gameday\GamedayFormat;
use App\Gameday\LeagueData;
use App\Gameday\MediaSlots;
use App\Gameday\MediaStorage;
use App\Gameday\PageType\HeadToHeadPageType;
use App\Gameday\PageType\PassthroughPageType;
use PHPUnit\Framework\TestCase;

class GamedayTest extends TestCase
{
    public function testHeadToHeadCountsFromOurPointOfView(): void
    {
        $game = static fn (int $home, int $away, int $homeScore, int $awayScore): array => [
            'home' => ['id' => $home], 'away' => ['id' => $away], 'homeScore' => $homeScore, 'awayScore' => $awayScore,
        ];

        self::assertSame(
            ['games' => '3', 'wins' => '2', 'losses' => '1', 'goals' => '9:8'],
            HeadToHeadPageType::summarize([$game(36, 7, 4, 2), $game(7, 36, 5, 2), $game(7, 36, 1, 3)], 36),
        );
    }

    public function testCoverHeadlineStaysOnOneLine(): void
    {
        self::assertSame('Derby Time', CoverHeadline::limit("  Derby \n Time "));
        self::assertSame(CoverHeadline::MAX_LENGTH, mb_strlen(CoverHeadline::limit(str_repeat('x', 50))));

        // je länger der Text, desto kleiner; sehr kurze Wörter werden gedeckelt
        self::assertGreaterThan(CoverHeadline::fontSize('Playoffs Halbfinale'), CoverHeadline::fontSize(''));
        self::assertSame(390, CoverHeadline::fontSize('I'));
        self::assertGreaterThan(80, CoverHeadline::fontSize(str_repeat('W', CoverHeadline::MAX_LENGTH)));
    }

    public function testSeasonAndDateFormats(): void
    {
        self::assertSame('2026/27', GamedayFormat::season('2026/2027'));
        self::assertSame('2024/25', GamedayFormat::season('Saison 2024/2025'));
        self::assertSame('2022/23', GamedayFormat::season('Hauptrunde 22/23'));

        $date = GamedayFormat::date((new \DateTimeImmutable('2026-12-06 15:00 Europe/Berlin'))->getTimestamp());

        self::assertSame('Sonntag, 6. Dezember 2026', $date['long']);
        self::assertSame('15:00', $date['time']);
    }

    public function testRowsDropEmptyLinesAndDecodeEntities(): void
    {
        $record = ['gdRoster' => serialize([
            ['number' => '', 'name' => '', 'position' => 'G'],
            ['number' => '9', 'name' => 'M&#252;ller &amp; Co', 'position' => 'F'],
        ])];

        self::assertSame(
            [['number' => '9', 'name' => 'Müller & Co', 'position' => 'F']],
            Fields::rows($record, 'gdRoster', ['position']),
        );
    }

    public function testPlayerPhotoSlotsFollowTheName(): void
    {
        self::assertSame('player-joerg-mueller', MediaSlots::playerSlot(' Jörg Müller '));
        self::assertSame(
            ['player-a-b', 'background'],
            array_keys(MediaSlots::forPage('topscorer', ['players' => [['name' => 'A B']]])),
        );
        self::assertSame(['image'], array_keys(MediaSlots::forPage('cover')));
    }

    public function testPositionsOfAllLeagues(): void
    {
        self::assertSame(['G', 'G', 'D', 'D', 'F', 'F'], array_map(LeagueData::position(...), ['GK', 'G', 'DE', 'LD', 'FO', 'C']));
    }

    public function testAdLinksRejectScriptsAndInsertTags(): void
    {
        self::assertSame('https://example.org', PassthroughPageType::safeLink('https://example.org'));
        self::assertSame('/tickets', PassthroughPageType::safeLink('tickets'));
        self::assertSame('', PassthroughPageType::safeLink('javascript:alert(1)'));
        self::assertSame('', PassthroughPageType::safeLink('{{link_url::3}}'));
    }

    public function testStorageKeepsOnlyRealImages(): void
    {
        if (!\function_exists('imagecreatetruecolor')) {
            self::markTestSkipped('GD fehlt');
        }

        $directory = sys_get_temp_dir().'/gameday-test-'.bin2hex(random_bytes(4));
        $storage = new MediaStorage($directory);

        ob_start();
        imagejpeg(imagecreatetruecolor(20, 20));
        $path = $storage->store(7, (string) ob_get_clean());

        self::assertMatchesRegularExpression('#^/gameday-media/7/[0-9a-f]{20}\.jpg$#', $path);
        self::assertFileExists($directory.$path);

        unlink($directory.$path);
        rmdir($directory.'/gameday-media/7');
        rmdir($directory.'/gameday-media');
        rmdir($directory);

        $this->expectException(\InvalidArgumentException::class);
        $storage->store(7, '<?php echo 1;');
    }
}
