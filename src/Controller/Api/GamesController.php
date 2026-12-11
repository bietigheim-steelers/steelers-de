<?php

namespace App\Controller\Api;

use App\Api\ApiResponder;
use App\Api\ContentFormatter;
use App\Api\GameSerializer;
use App\Api\ImageUrlBuilder;
use App\Api\SeasonResolver;
use App\Matchcenter\MatchcenterOverlay;
use App\Matchcenter\MatchcenterStore;
use App\Model\Games;
use Contao\CoreBundle\Framework\ContaoFramework;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class GamesController extends AbstractApiController
{
    public function __construct(
        ContaoFramework $framework,
        ApiResponder $responder,
        ImageUrlBuilder $images,
        ContentFormatter $format,
        private readonly GameSerializer $games,
        private readonly SeasonResolver $season,
        private readonly MatchcenterStore $matchcenter,
        private readonly MatchcenterOverlay $overlay,
    ) {
        parent::__construct($framework, $responder, $images, $format);
    }

    public function list(Request $request): Response
    {
        $this->boot();

        $round = $this->intParam($request, 'round') ?? $this->season->currentRound();
        if ($round === null) {
            return $this->responder->json($request, [], [], 60);
        }

        $columns = ['round=?'];
        $values = [$round];

        if (($team = $this->intParam($request, 'team')) !== null) {
            $columns[] = '(hometeam=? OR awayteam=?)';
            array_push($values, $team, $team);
        }
        if (($from = $this->dateParam($request, 'from')) !== null) {
            $columns[] = 'gamedate >= ?';
            $values[] = $from;
        }
        if (($to = $this->dateParam($request, 'to')) !== null) {
            // "to" gilt einschliesslich des angegebenen Tages
            $columns[] = 'gamedate < ?';
            $values[] = $to + 86400;
        }

        $status = $request->query->get('status');
        $items = [];
        $maxAge = 60;
        $games = iterator_to_array(Games::findBy($columns, $values, ['order' => 'gamedate ASC']) ?? []);
        $live = $this->matchcenter->findMany(array_values(array_map(static fn ($g) => (int) $g->id, $games)));
        foreach ($games as $game) {
            $item = $this->overlay->apply($this->games->serialize($game), $live[(int) $game->id] ?? null, (bool) $game->ended);
            if (\is_string($status) && $status !== '' && $item['status'] !== $status) {
                continue;
            }
            $items[] = $item;
            if ($item['status'] === 'live') {
                $maxAge = 20;
            }
        }

        // Spielstaende aendern sich waehrend eines Spiels – kurz cachen
        return $this->responder->json($request, $items, [], $maxAge);
    }

    public function detail(Request $request, int $id): Response
    {
        $this->boot();

        $game = Games::findByPk($id);
        if ($game === null) {
            return $this->responder->error(404, 'not_found', 'Spiel nicht gefunden.');
        }

        $item = $this->overlay->apply($this->games->serialize($game), $this->matchcenter->find($id), (bool) $game->ended);

        return $this->responder->json($request, $item, [], $item['status'] === 'live' ? 20 : 60);
    }
}
