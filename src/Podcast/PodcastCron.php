<?php

declare(strict_types=1);

namespace App\Podcast;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCronJob;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\ModuleModel;

/** Holt stuendlich die Feeds aller Podcast-Module. */
#[AsCronJob('hourly')]
class PodcastCron
{
    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly EpisodeProvider $provider,
    ) {
    }

    public function __invoke(): void
    {
        $this->framework->initialize();

        $urls = [];
        foreach ($this->framework->getAdapter(ModuleModel::class)->findBy('type', 'podcast_module') ?? [] as $module) {
            if ($module->podcastFeedUrl) {
                $urls[$module->podcastFeedUrl] = true;
            }
        }

        foreach (array_keys($urls) as $url) {
            $this->provider->refresh($url);
        }
    }
}
