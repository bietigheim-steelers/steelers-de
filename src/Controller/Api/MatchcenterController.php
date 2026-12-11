<?php

namespace App\Controller\Api;

use App\Api\ApiResponder;
use App\Api\ContentFormatter;
use App\Api\ImageUrlBuilder;
use App\Matchcenter\MatchcenterStore;
use Contao\CoreBundle\Framework\ContaoFramework;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Liest ausschliesslich aus tl_matchcenter: ein Zugriff der App loest nie eine Anfrage bei
 * der Live-Daten-API aus.
 */
class MatchcenterController extends AbstractApiController
{
    private const MAX_AGE = ['live' => 20, 'pre' => 60, 'finished' => 3600];

    public function __construct(
        ContaoFramework $framework,
        ApiResponder $responder,
        ImageUrlBuilder $images,
        ContentFormatter $format,
        private readonly MatchcenterStore $store,
    ) {
        parent::__construct($framework, $responder, $images, $format);
    }

    public function detail(Request $request, int $id): Response
    {
        $this->boot();

        $row = $this->store->find($id);
        if ($row === null || $row['payload'] === null) {
            return $this->responder->error(404, 'not_found', 'Zu diesem Spiel liegen noch keine Live-Daten vor.');
        }

        $data = ['gameId' => $id, 'updatedAt' => $this->format->date((int) $row['changedAt'])]
            + json_decode($row['payload'], true);

        // erst kurz nach Spielende kommen noch Korrekturen
        $maxAge = $row['state'] === 'finished' && !$row['finalAt'] ? 60 : self::MAX_AGE[$row['state']] ?? 60;

        return $this->responder->json($request, $data, [], $maxAge);
    }
}
