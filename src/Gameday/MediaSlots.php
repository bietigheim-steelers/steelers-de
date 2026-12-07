<?php

declare(strict_types=1);

namespace App\Gameday;

/**
 * Welche Bilder eine Seite aufnimmt und in welchem Format. Die Maße sind die Größe auf dem
 * Design-Canvas (720 x 1280); gespeichert wird 1,5-fach. "file" ist das optionale Feld, mit dem
 * sich stattdessen ein Bild aus der Contao-Dateiverwaltung wählen lässt.
 */
final class MediaSlots
{
    public const PAGE_TYPES = [
        'cover', 'editorial', 'text', 'image', 'playlist', 'standings', 'roster', 'topscorer',
        'head_to_head', 'season_results', 'facts', 'schedule', 'quiz', 'imprint',
    ];

    public const SCALE = 1.5;

    /** So viele Topscorer zeigt die Seite (und so viele Foto-Slots gibt es). */
    public const TOPSCORERS = 5;

    /**
     * @param array<string, mixed> $data aufgelöste Daten der Seite (für die Foto-Slots der Topscorer)
     *
     * @return array<string, array{label: string, width: int, height: int, file: string|null}>
     */
    public static function forPage(string $type, array $data = []): array
    {
        $image = static fn (string $label, int $width, int $height): array => [
            'label' => $label, 'width' => $width, 'height' => $height, 'file' => 'gdImageFile',
        ];

        $slots = match ($type) {
            'cover' => ['image' => $image('Titelfoto', 720, 1280)],
            'image' => ['image' => $image('Seitenbild', 720, 1280)],
            'editorial' => ['image' => $image('Porträt', 280, 340)],
            'text' => ['image' => $image('Foto', 640, 420)],
            default => [],
        };

        if ($type === 'topscorer') {
            foreach (\array_slice($data['players'] ?? [], 0, self::TOPSCORERS) as $player) {
                $slots[self::playerSlot((string) $player['name'])] = [
                    'label' => 'Foto '.$player['name'], 'width' => 150, 'height' => 150, 'file' => null,
                ];
            }
        }

        // Titel- und Bildseiten bestehen nur aus ihrem Bild
        if ($type !== 'cover' && $type !== 'image') {
            $slots['background'] = ['label' => 'Hintergrund', 'width' => 720, 'height' => 1280, 'file' => 'gdBackgroundFile'];
        }

        return $slots;
    }

    /**
     * Fotos hängen am Namen, nicht an der Zeilennummer: so wandern sie beim Umsortieren mit.
     */
    public static function playerSlot(string $name): string
    {
        $slug = strtr(mb_strtolower(trim($name)), ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss']);
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $slug), '-');

        return 'player-'.($slug !== '' ? $slug : substr(sha1($name), 0, 8));
    }
}
