<?php

declare(strict_types=1);

namespace App\Gameday;

use App\Gameday\PageType\PassthroughPageType;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;

class GamedayPageTypeRegistry
{
    public function __construct(
        #[AutowireLocator('app.gameday_page_type', defaultIndexMethod: 'getType')]
        private readonly ContainerInterface $types,
        private readonly PassthroughPageType $passthrough,
    ) {
    }

    public function resolve(array $page, GamedayContext $context): array
    {
        $type = (string) $page['pageType'];

        return $this->types->has($type)
            ? $this->types->get($type)->resolve($page, $context)
            : $this->passthrough->resolve($page, $context);
    }
}
