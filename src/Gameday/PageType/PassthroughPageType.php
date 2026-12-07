<?php

declare(strict_types=1);

namespace App\Gameday\PageType;

use App\Gameday\Fields;
use App\Gameday\GamedayContext;

/**
 * Für Seitentypen ohne Datenlogik (Grußwort, Text, Bild, Playlist, Zahlen, Impressum):
 * gibt die Eingabefelder als Klartext weiter. Bewusst nicht als Typ registriert.
 */
class PassthroughPageType
{
    private const ROW_FIELDS = ['playlist' => 'gdPlaylist', 'facts' => 'gdFacts', 'imprint' => 'gdImprint'];

    public function resolve(array $page, GamedayContext $context): array
    {
        $type = (string) $page['pageType'];

        return [
            'paragraphs' => Fields::paragraphs($page),
            'author' => Fields::text($page, 'gdAuthor'),
            'authorRole' => Fields::text($page, 'gdAuthorRole'),
            'link' => self::safeLink(Fields::text($page, 'gdLink')),
            'rows' => isset(self::ROW_FIELDS[$type]) ? Fields::rows($page, self::ROW_FIELDS[$type]) : [],
        ];
    }

    /**
     * Nur Web-, Mail- und Telefonlinks sowie Pfade dieser Seite; Insert-Tags werden nicht aufgelöst.
     */
    public static function safeLink(string $link): string
    {
        if ($link === '' || str_contains($link, '{{')) {
            return '';
        }

        if (preg_match('#^(https?:|mailto:|tel:)#i', $link)) {
            return $link;
        }

        return preg_match('#^[a-z][a-z0-9+.-]*:#i', $link) ? '' : '/'.ltrim($link, '/\\');
    }
}
