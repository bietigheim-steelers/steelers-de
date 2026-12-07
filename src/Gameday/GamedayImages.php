<?php

declare(strict_types=1);

namespace App\Gameday;

use App\Api\ImageUrlBuilder;

/**
 * Bild-URLs aus der Contao-Dateiverwaltung, ohne Host: der Snapshot gilt für jede Domain.
 */
class GamedayImages
{
    public function __construct(private readonly ImageUrlBuilder $images)
    {
    }

    public function fromUuid(mixed $uuid, int $width, ?int $height = null): ?string
    {
        return self::relative($this->images->fromUuid($uuid, $width, $height)['url'] ?? null);
    }

    public static function relative(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }

        return '/'.ltrim((string) preg_replace('#^https?://[^/]+#i', '', $url), '/');
    }
}
