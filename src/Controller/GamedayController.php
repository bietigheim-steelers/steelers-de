<?php

declare(strict_types=1);

namespace App\Controller;

use App\Gameday\GamedayRenderer;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Öffentliche Magazin-Adressen /gameday und /gameday/<alias>. Bewusst ohne Contao-Seitenbaum und
 * ohne _scope: ausgeliefert wird nur der gespeicherte Snapshot, dafür reicht eine Tabellenzeile.
 */
class GamedayController
{
    public function __construct(
        private readonly Connection $connection,
        private readonly GamedayRenderer $renderer,
    ) {
    }

    /**
     * Die neueste veröffentlichte Ausgabe, gemessen am Spieltermin: eine alte Ausgabe erneut zu
     * generieren macht sie nicht wieder zur aktuellen.
     */
    public function latest(Request $request): Response
    {
        return $this->respond($request, $this->connection->fetchAssociative(
            'SELECT i.alias, i.generatedAt, i.snapshot FROM tl_gameday_issue i
             LEFT JOIN tl_tilastot_client_games g ON g.id = i.gameId
             WHERE i.published = 1 AND i.snapshot IS NOT NULL
             ORDER BY g.gamedate DESC, i.id DESC
             LIMIT 1'
        ));
    }

    public function show(string $alias, Request $request): Response
    {
        return $this->respond($request, $this->connection->fetchAssociative(
            'SELECT alias, generatedAt, snapshot FROM tl_gameday_issue
             WHERE alias = ? AND published = 1 AND snapshot IS NOT NULL
             LIMIT 1',
            [$alias]
        ));
    }

    private function respond(Request $request, array|false $issue): Response
    {
        $snapshot = $issue ? json_decode((string) $issue['snapshot'], true) : null;

        if (!\is_array($snapshot)) {
            throw new NotFoundHttpException('Keine veröffentlichte Ausgabe.');
        }

        $response = new Response();
        $response->setPublic();
        // Immer nachfragen: sonst liefern Contao-Cache und Browser nach erneutem Generieren noch den
        // alten Stand. Unverändert antwortet die Seite über den ETag mit 304.
        $response->setMaxAge(0);
        // Mit den Asset-Adressen: ein Deployment ändert das Dokument, auch ohne neu zu generieren
        $response->setEtag(sha1($issue['alias'].'|'.$issue['generatedAt'].'|'.implode('|', $this->renderer->assets())));

        if ($response->isNotModified($request)) {
            return $response;
        }

        $origin = $request->getSchemeAndHttpHost();

        return $response->setContent($this->renderer->render($snapshot, 'book', [
            'origin' => $origin,
            'url' => $origin.'/gameday/'.$issue['alias'],
        ]));
    }
}
