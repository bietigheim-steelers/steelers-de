<?php

declare(strict_types=1);

namespace App\Gameday;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Bilder, die direkt im Magazin-Bildschirm hochgeladen werden. Sie liegen unter
 * public/gameday-media/<Ausgabe>/ (Deployer-shared_dir), nicht in der Contao-Dateiverwaltung.
 *
 * Dateien werden nie überschrieben oder gelöscht: der Name kommt aus dem Inhalt, und ein bereits
 * veröffentlichter Stand oder eine kopierte Ausgabe verweisen weiter auf das alte Bild.
 */
class MediaStorage
{
    public const DIRECTORY = 'gameday-media';

    private const MAX_BYTES = 10 * 1024 * 1024;
    private const MAX_SIDE = 4000;

    public function __construct(
        #[Autowire('%kernel.project_dir%/public')]
        private readonly string $publicDir,
    ) {
    }

    /**
     * Prüft das Bild, kodiert es neu (entfernt Metadaten und alles, was kein Bild ist) und speichert es.
     *
     * @return string Pfad ab dem Web-Root, z. B. "/gameday-media/3/0a1b2c.jpg"
     */
    public function store(int $issueId, string $bytes): string
    {
        if ($bytes === '' || \strlen($bytes) > self::MAX_BYTES) {
            throw new \InvalidArgumentException('Die Datei ist leer oder größer als 10 MB.');
        }

        $info = @getimagesizefromstring($bytes);

        if ($info === false || !\in_array($info[2], [\IMAGETYPE_JPEG, \IMAGETYPE_PNG, \IMAGETYPE_WEBP], true)) {
            throw new \InvalidArgumentException('Nur JPEG, PNG oder WebP.');
        }

        if ($info[0] > self::MAX_SIDE || $info[1] > self::MAX_SIDE) {
            throw new \InvalidArgumentException('Das Bild ist größer als '.self::MAX_SIDE.' Pixel.');
        }

        $image = @imagecreatefromstring($bytes);

        if ($image === false) {
            throw new \InvalidArgumentException('Das Bild lässt sich nicht lesen.');
        }

        ob_start();

        // PNG und WebP behalten die Transparenz (freigestellte Spieler, Logos)
        if ($info[2] === \IMAGETYPE_JPEG) {
            imagejpeg($image, null, 88);
            $extension = 'jpg';
        } else {
            imagepalettetotruecolor($image);
            imagealphablending($image, false);
            imagesavealpha($image, true);

            if ($info[2] === \IMAGETYPE_WEBP && \function_exists('imagewebp')) {
                imagewebp($image, null, 88);
                $extension = 'webp';
            } else {
                imagepng($image, null, 6);
                $extension = 'png';
            }
        }

        $encoded = (string) ob_get_clean();
        $directory = $this->publicDir.'/'.self::DIRECTORY.'/'.$issueId;

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Das Bildverzeichnis kann nicht angelegt werden.');
        }

        $name = substr(sha1($encoded), 0, 20).'.'.$extension;

        if (file_put_contents($directory.'/'.$name, $encoded) === false) {
            throw new \RuntimeException('Das Bild kann nicht gespeichert werden.');
        }

        return '/'.self::DIRECTORY.'/'.$issueId.'/'.$name;
    }
}
