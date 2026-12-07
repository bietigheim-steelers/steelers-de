<?php

declare(strict_types=1);

namespace App\Gameday;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Datenlogik eines Seitentyps. Typen, die nur ihre Eingabefelder zeigen, brauchen keine Klasse
 * (siehe PageType\PassthroughPageType).
 */
#[AutoconfigureTag('app.gameday_page_type')]
interface GamedayPageType
{
    public static function getType(): string;

    /**
     * @param array<string, mixed> $page Datensatz aus tl_gameday_page
     *
     * @return array<string, mixed> Daten für templates/gameday/page/<typ>.html.twig
     */
    public function resolve(array $page, GamedayContext $context): array;
}
