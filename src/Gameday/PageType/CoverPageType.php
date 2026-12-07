<?php

declare(strict_types=1);

namespace App\Gameday\PageType;

use App\Gameday\CoverHeadline;
use App\Gameday\Fields;
use App\Gameday\GamedayContext;
use App\Gameday\GamedayPageType;

class CoverPageType implements GamedayPageType
{
    public static function getType(): string
    {
        return 'cover';
    }

    public function resolve(array $page, GamedayContext $context): array
    {
        $headline = CoverHeadline::limit(Fields::text($page, 'pageHeadline')) ?: CoverHeadline::DEFAULT;

        return [
            'paragraphs' => Fields::paragraphs($page),
            'headline' => $headline,
            'headlineSize' => CoverHeadline::fontSize($headline),
        ];
    }
}
