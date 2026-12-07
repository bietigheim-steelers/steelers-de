<?php

declare(strict_types=1);

namespace App\Controller\Backend;

use App\Gameday\Fields;
use App\Gameday\GamedayEditor;
use App\Gameday\GamedayRenderer;
use App\Gameday\LeagueImport;
use App\Gameday\GamedaySnapshotBuilder;
use App\Gameday\MediaSlots;
use App\Gameday\MediaStorage;
use Contao\BackendUser;
use Contao\CoreBundle\Csrf\ContaoCsrfTokenManager;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Twig\Environment;

/**
 * Bildschirm einer Magazin-Ausgabe unter /contao/spieltagsmagazin/{id}: Bilder hochladen, Vorschau,
 * Generieren. Nur mit Backend-Login und Zugriff auf das Modul "Spieltagsmagazin". Den CSRF-Token
 * der POST-Anfragen prüft Contao selbst (REQUEST_TOKEN).
 *
 * @internal
 */
class GamedayAdminController
{
    public function __construct(
        private readonly Connection $connection,
        private readonly ContaoFramework $framework,
        private readonly GamedaySnapshotBuilder $builder,
        private readonly GamedayRenderer $renderer,
        private readonly MediaStorage $storage,
        private readonly GamedayEditor $editor,
        private readonly LeagueImport $import,
        private readonly Environment $twig,
        private readonly UrlGeneratorInterface $router,
        private readonly ContaoCsrfTokenManager $csrf,
        private readonly Security $security,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function edit(int $id, Request $request): Response
    {
        $issue = $this->issue($id);
        $session = $request->hasSession() ? $request->getSession() : null;
        $flashes = ($session && method_exists($session, 'getFlashBag')) ? $session->getFlashBag()->get('gameday') : [];

        return new Response($this->twig->render('@Contao_App/gameday_edit.html.twig', [
            'issue' => $issue,
            'flashes' => $flashes,
            'request_token' => $this->csrf->getDefaultTokenValue(),
            'public_url' => $issue['generatedAt'] && $issue['published'] && $issue['alias'] !== ''
                ? $this->router->generate('gameday_issue', ['alias' => $issue['alias']], UrlGeneratorInterface::ABSOLUTE_URL)
                : null,
            'config' => [
                'token' => $this->csrf->getDefaultTokenValue(),
                'actionUrl' => $this->router->generate('backend_gameday_action', ['id' => $id]),
                'uploadUrl' => $this->router->generate('backend_gameday_image', ['id' => $id]),
                'scale' => MediaSlots::SCALE,
                'schema' => $this->editor->schema(),
                'games' => $this->editor->games(),
                'issue' => [
                    'title' => Fields::text($issue, 'title'),
                    'issueNumber' => Fields::text($issue, 'issueNumber'),
                    'gameId' => (string) $issue['gameId'],
                ],
                'state' => array_diff_key($this->editor->state($id), ['snapshot' => 0]),
            ],
            'preview_url' => $this->router->generate('backend_gameday_preview', ['id' => $id]),
            'generate_url' => $this->router->generate('backend_gameday_generate', ['id' => $id]),
            'settings_url' => $this->router->generate('contao_backend', ['do' => 'gameday', 'act' => 'edit', 'id' => $id, 'rt' => $this->csrf->getDefaultTokenValue()]),
            'list_url' => $this->router->generate('contao_backend', ['do' => 'gameday']),
        ]));
    }

    /**
     * Bearbeitungen im Editor. Antwort ist immer der aktuelle Stand aller Seiten.
     */
    public function action(int $id, Request $request): JsonResponse
    {
        $this->issue($id);

        $input = $request->request;
        $pageId = $input->getInt('page');
        $data = json_decode((string) $input->get('data'), true);
        $data = \is_array($data) ? $data : [];
        $result = [];

        try {
            switch ((string) $input->get('do')) {
                case 'save':
                    $this->editor->save($id, $pageId, $data);
                    break;
                case 'add':
                    $result['added'] = $this->editor->add($id, (string) ($data['type'] ?? ''), $pageId);
                    break;
                case 'move':
                    $this->editor->move($id, $pageId, (int) ($data['direction'] ?? 1));
                    break;
                case 'delete':
                    $user = $this->security->getUser();
                    $this->editor->delete($id, $pageId, $user instanceof BackendUser ? (int) $user->id : 0);
                    break;
                case 'import':
                    // Erst speichern: Typ und Team aus dem Formular bestimmen, was geholt wird
                    $this->editor->save($id, $pageId, $data);
                    $result['message'] = \sprintf('%d Zeilen vom Liga-Import übernommen.', $this->import->import($pageId));
                    break;
                case 'issue':
                    $this->editor->saveIssue($id, $data);
                    break;
                case 'state':
                    break;
                default:
                    throw new \InvalidArgumentException('Unbekannte Aktion.');
            }
        } catch (\InvalidArgumentException|\RuntimeException $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (\Throwable $exception) {
            $this->logger->error('Spieltagsmagazin {id}: Aktion fehlgeschlagen', ['id' => $id, 'exception' => $exception]);

            return new JsonResponse(['error' => 'Das hat nicht geklappt. Details stehen im System-Log.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        // Die Vorschau gleich mitliefern: sie braucht denselben Aufbau, ein zweiter Aufruf wäre doppelt so langsam
        $state = $this->editor->state($id);
        $state['preview'] = $this->renderer->render($state['snapshot'], 'list');
        unset($state['snapshot']);

        return new JsonResponse($result + $state);
    }

    public function preview(int $id): Response
    {
        $this->issue($id);

        return new Response($this->renderer->render($this->builder->build($id)['snapshot'], 'list'), Response::HTTP_OK, [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function generate(int $id, Request $request): Response
    {
        $issue = $this->issue($id);

        try {
            $result = $this->builder->build($id);

            if ($result['snapshot']['pages'] === []) {
                throw new \RuntimeException('Die Ausgabe hat keine sichtbaren Seiten.');
            }

            $alias = $issue['alias'] !== '' ? $issue['alias'] : 'ausgabe-'.$id;
            $user = $this->security->getUser();

            $this->connection->update('tl_gameday_issue', [
                'alias' => $alias,
                'snapshot' => json_encode($result['snapshot'], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES),
                'published' => 1,
                'generatedAt' => time(),
                'generatedBy' => $user instanceof BackendUser ? ((string) $user->name ?: (string) $user->username) : '',
                'tstamp' => time(),
            ], ['id' => $id]);

            $this->flash($request, 'ok', 'Die Ausgabe wurde generiert und veröffentlicht.');
        } catch (\Throwable $exception) {
            $this->logger->error('Spieltagsmagazin {id} konnte nicht generiert werden', ['id' => $id, 'exception' => $exception]);
            $this->flash($request, 'error', 'Nicht generiert: '.$exception->getMessage());
        }

        return new RedirectResponse($this->router->generate('backend_gameday_edit', ['id' => $id]));
    }

    /**
     * Speichert den im Browser zugeschnittenen Ausschnitt für einen Bild-Slot oder entfernt ihn.
     */
    public function image(int $id, Request $request): JsonResponse
    {
        $this->issue($id);

        $pageId = $request->request->getInt('page');
        $slot = (string) $request->request->get('slot');
        $page = $this->connection->fetchAssociative('SELECT media FROM tl_gameday_page WHERE id = ? AND pid = ?', [$pageId, $id]);

        if (!$page || !preg_match('/^(image|background|player-[a-z0-9-]{1,80})$/', $slot)) {
            return new JsonResponse(['error' => 'Unbekannte Seite oder Bildposition.'], Response::HTTP_BAD_REQUEST);
        }

        $media = json_decode((string) $page['media'], true) ?: [];
        $url = null;

        if ($request->request->getBoolean('remove')) {
            unset($media[$slot]);
        } else {
            $file = $request->files->get('file');

            if ($file === null || !$file->isValid()) {
                return new JsonResponse(['error' => 'Keine Datei angekommen (zu groß?).'], Response::HTTP_BAD_REQUEST);
            }

            try {
                $url = $media[$slot] = $this->storage->store($id, (string) file_get_contents($file->getPathname()));
            } catch (\InvalidArgumentException $exception) {
                return new JsonResponse(['error' => $exception->getMessage()], Response::HTTP_BAD_REQUEST);
            } catch (\RuntimeException $exception) {
                $this->logger->error('Magazinbild nicht gespeichert', ['id' => $id, 'exception' => $exception]);

                return new JsonResponse(['error' => $exception->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        $this->connection->update('tl_gameday_page', ['media' => json_encode((object) $media, \JSON_THROW_ON_ERROR)], ['id' => $pageId]);

        return new JsonResponse(['url' => $url]);
    }

    /**
     * @return array<string, mixed>
     */
    private function issue(int $id): array
    {
        if (!$this->security->isGranted(ContaoCorePermissions::USER_CAN_ACCESS_MODULE, 'gameday')) {
            throw new AccessDeniedException('Kein Zugriff auf das Spieltagsmagazin.');
        }

        $this->framework->initialize();
        $issue = $this->connection->fetchAssociative(
            'SELECT id, title, alias, issueNumber, gameId, published, generatedAt, generatedBy FROM tl_gameday_issue WHERE id = ?',
            [$id]
        );

        if (!$issue) {
            throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('Ausgabe nicht gefunden.');
        }

        return $issue;
    }

    private function flash(Request $request, string $type, string $message): void
    {
        $session = $request->hasSession() ? $request->getSession() : null;

        if ($session && method_exists($session, 'getFlashBag')) {
            $session->getFlashBag()->add('gameday', [$type, $message]);
        }
    }
}
