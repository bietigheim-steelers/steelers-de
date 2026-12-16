<?php

declare(strict_types=1);

namespace App\Controller\FrontendModule;

use App\Podcast\EpisodeProvider;
use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\ModuleModel;
use Contao\StringUtil;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/** Alle Folgen des Podcasts mit Player, aus dem im Modul eingetragenen RSS-Feed. */
#[AsFrontendModule(type: 'podcast_module', category: 'steelers_content_modules')]
class PodcastModule extends AbstractFrontendModuleController
{
    private const VISIBLE = 10;

    public function __construct(private readonly EpisodeProvider $provider)
    {
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        $episodes = $model->podcastFeedUrl ? $this->provider->episodes($model->podcastFeedUrl) : [];
        $headline = StringUtil::deserialize($model->headline, true);

        $template->headline = $headline['value'] ?? '';
        $template->headlineUnit = ($headline['unit'] ?? '') ?: 'h2';
        $template->cssId = $model->cssID[0] ?? '';
        $template->cssClass = $model->cssID[1] ?? '';
        $template->latest = \array_slice($episodes, 0, self::VISIBLE);
        $template->older = \array_slice($episodes, self::VISIBLE);
        $template->platforms = array_filter([
            'Spotify' => $model->podcastSpotifyUrl,
            'Apple Podcasts' => $model->podcastAppleUrl,
            'Amazon Music' => $model->podcastAmazonUrl,
        ]);

        $response = $template->getResponse();
        // Der Seiten-Cache darf die Liste nicht laenger halten als der Cronjob.
        $response->setSharedMaxAge(3600);

        return $response;
    }
}
