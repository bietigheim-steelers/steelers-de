<?php

declare(strict_types=1);

namespace App\Gameday;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Environment;

/**
 * Rendert das eigenständige Magazin-Dokument aus einem Snapshot (Vorschau und öffentliche Seite).
 */
class GamedayRenderer
{
    private const ASSETS = ['css' => 'files/css/gameday.css', 'js' => 'files/js/gameday.js'];

    public function __construct(
        private readonly Environment $twig,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    /**
     * @param array<string, mixed> $snapshot
     * @param 'book'|'list'        $mode     "book" blättert, "list" zeigt alle Seiten untereinander
     * @param array<string, mixed> $meta     url, origin
     */
    public function render(array $snapshot, string $mode, array $meta = []): string
    {
        return $this->twig->render('gameday/viewer.html.twig', [
            'snapshot' => $snapshot,
            'mode' => $mode,
            'meta' => $meta + ['url' => null, 'origin' => ''],
            'assets' => $this->assets(),
        ]);
    }

    /**
     * Adressen mit Änderungszeit, damit Browser nach einem Deployment die neuen Dateien laden.
     *
     * @return array{css: string, js: string}
     */
    public function assets(): array
    {
        return array_map(
            fn (string $path): string => '/'.$path.'?v='.(int) @filemtime($this->projectDir.'/'.$path),
            self::ASSETS,
        );
    }
}
