<?php

declare(strict_types=1);

namespace App\Controller\ContentElement;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Werbe-Rechner (LED-Bande / Videowuerfel) fuer business.steelers.de.
 *
 * Alle Preise, Spieltage, Rabatte, Einblendungen und der Zuschauerschnitt stehen als
 * JSON im Feld adcalcConfig; gerechnet wird im Browser (siehe Template). Der Controller
 * liest das JSON defensiv ein und reicht es normalisiert ans Template weiter.
 *
 * Rechenweg:
 *   Gesamtpreis    = (Preis je Spieltag des Spotpakets + Aufschlag der Schleife)
 *                    x Spieltage x (1 - Rabatt der Laufzeit / 100)
 *   Zuschauer      = Spieltage x Zuschauerschnitt
 *   Sichtkontakte  = Zuschauer x Einblendungen je Spiel des Spotpakets
 */
#[AsContentElement(type: 'business_ad_calculator', category: 'business_elements')]
class BusinessAdCalculatorController extends AbstractContentElementController
{
    private const MAX_PRODUCTS = 4;

    /**
     * Vorbelegung des Backend-Felds (Werte aus dem Entwurf business.png).
     */
    public const EXAMPLE_CONFIG = <<<'JSON'
{
    "audience": 3692,
    "mailTo": "werbung@example.com",
    "button": "Jetzt anfragen",
    "note": "Zzgl. MwSt. und Einstellungspauschale. Spieltage nach Verfügbarkeit.",
    "products": [
        {
            "name": "LED-Bande",
            "loopTitle": "Werbeschleife wählen",
            "spotTitle": "Spotpaket wählen",
            "durationTitle": "Laufzeit wählen",
            "loops": [
                {"title": "Werbeschleife 1", "sub": "Während des Spiels", "surcharge": 0},
                {"title": "Werbeschleife 2", "sub": "Vor dem Spiel & in den Drittelpausen", "surcharge": 99}
            ],
            "spots": [
                {"title": "4 × 15 Sek.", "sub": "4 Einblendungen pro Spiel", "price": 266.33, "impressions": 4},
                {"title": "4 × 30 Sek.", "sub": "4 Einblendungen, doppelte Länge", "price": 399, "impressions": 4},
                {"title": "6 × 30 Sek.", "sub": "6 Einblendungen pro Spiel", "price": 549, "impressions": 6}
            ],
            "durations": [
                {"title": "3 Spieltage", "sub": "Mindestbuchung", "days": 3, "discount": 0},
                {"title": "5 Spieltage", "sub": "Kurzkampagne", "days": 5, "discount": 5},
                {"title": "Halbserie", "sub": "13 Spieltage", "days": 13, "discount": 15},
                {"title": "Ganze Saison", "sub": "26 Spiele + Playoffs", "days": 26, "discount": 25}
            ]
        },
        {
            "name": "Videowürfel",
            "spotTitle": "Spotpaket wählen",
            "durationTitle": "Laufzeit wählen",
            "spots": [
                {"title": "4 × 15 Sek.", "sub": "4 Einblendungen pro Spiel", "price": 349, "impressions": 4},
                {"title": "6 × 15 Sek.", "sub": "6 Einblendungen pro Spiel", "price": 479, "impressions": 6},
                {"title": "6 × 30 Sek.", "sub": "6 Einblendungen, doppelte Länge", "price": 649, "impressions": 6}
            ],
            "durations": [
                {"title": "3 Spieltage", "sub": "Mindestbuchung", "days": 3, "discount": 0},
                {"title": "5 Spieltage", "sub": "Kurzkampagne", "days": 5, "discount": 5},
                {"title": "Halbserie", "sub": "13 Spieltage", "days": 13, "discount": 15},
                {"title": "Ganze Saison", "sub": "26 Spiele + Playoffs", "days": 26, "discount": 25}
            ]
        }
    ],
    "media": {
        "title": "Mediadaten",
        "rows": [
            {"label": "Platzierung", "values": ["Rund um die Eisfläche", "Hoch über dem Eis"]},
            {"label": "Sendezeit", "values": ["Schleife 1: während des Spiels · Schleife 2: vor dem Spiel und in den Pausen", "Während des Spiels und in den Drittelpausen"]},
            {"label": "Spotlänge", "values": ["15 oder 30 Sek.", "15 oder 30 Sek."]},
            {"label": "Einblendungen", "values": ["mind. 4 oder 6 pro Spiel", "4 oder 6 pro Spiel"]},
            {"label": "Mindestbuchung", "values": ["3 Spieltage", "3 Spieltage"]},
            {"label": "Auflösung", "values": ["Safe Area 10.584 × 336 px", "1920 × 1080 px"]},
            {"label": "Dateiformat", "values": ["MP4 oder JPG", "MP4 (H.264)"]},
            {"label": "Anlieferung", "values": ["bis 5 Werktage vor dem Spiel", "bis 5 Werktage vor dem Spiel"]},
            {"label": "Nachweis", "values": ["Belegungsnachweis inklusive", "Belegungsnachweis inklusive"]}
        ]
    },
    "steps": {
        "title": "So einfach geht's",
        "items": [
            {"title": "Paket wählen", "text": "Werbeschleife, Spotlänge und Laufzeit oben zusammenstellen und anfragen."},
            {"title": "Spieltage festlegen", "text": "Wunschspiele aus dem Spielplan, nach Verfügbarkeit."},
            {"title": "Motiv anliefern", "text": "Ihr Spot im passenden Format – wir prüfen und stellen ihn ein."},
            {"title": "Live auf der Bande", "text": "Ihre Werbung läuft – den Belegungsnachweis erhalten Sie im Anschluss."}
        ]
    },
    "info": {
        "title": "Gut zu wissen",
        "items": [
            "Werbeschleife 2 zusätzlich zu Werbeschleife 1: +99 € pro Spieltag (4×15 Sek.)",
            "Bei Saisonbuchung: alle Playoff-Heimspiele und zusätzliche Einblendungen ohne Aufpreis",
            "Einstellungspauschale: 49 € pro Motiv und Motivwechsel"
        ]
    }
}
JSON;

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        $config = json_decode((string) $model->adcalcConfig, true);
        $config = \is_array($config) ? $config : [];

        $products = $this->buildProducts($config['products'] ?? []);
        $media = \is_array($config['media'] ?? null) ? $config['media'] : [];
        $steps = \is_array($config['steps'] ?? null) ? $config['steps'] : [];
        $info = \is_array($config['info'] ?? null) ? $config['info'] : [];

        $template->set('text', $model->text ?: '');
        $template->set('label', trim((string) $model->businessLabel));
        $template->set('products', $products);
        $template->set('audience', max(0, (int) ($config['audience'] ?? 0)));
        $template->set('mailTo', $this->str($config['mailTo'] ?? ''));
        $template->set('buttonLabel', $this->str($config['button'] ?? '') ?: 'Jetzt anfragen');
        $template->set('note', $this->str($config['note'] ?? ''));

        $template->set('mediaTitle', $this->str($media['title'] ?? ''));
        $template->set('media', $this->buildMedia($media['rows'] ?? []));
        $template->set('stepsTitle', $this->str($steps['title'] ?? ''));
        $template->set('steps', $this->buildSteps($steps['items'] ?? []));
        $template->set('infoTitle', $this->str($info['title'] ?? ''));
        $template->set('info', $this->buildInfo($info['items'] ?? []));

        return $template->getResponse();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildProducts(mixed $rows): array
    {
        $products = [];

        foreach ($this->rows($rows) as $row) {
            if ('' === ($name = $this->str($row['name'] ?? ''))) {
                continue;
            }

            $spots = [];
            foreach ($this->rows($row['spots'] ?? []) as $spot) {
                if ('' !== ($title = $this->str($spot['title'] ?? ''))) {
                    $spots[] = [
                        'title' => $title,
                        'sub' => $this->str($spot['sub'] ?? ''),
                        'price' => $this->num($spot['price'] ?? 0),
                        'impressions' => max(1, (int) ($spot['impressions'] ?? 1)),
                    ];
                }
            }

            $durations = [];
            foreach ($this->rows($row['durations'] ?? []) as $duration) {
                if ('' !== ($title = $this->str($duration['title'] ?? ''))) {
                    $durations[] = [
                        'title' => $title,
                        'sub' => $this->str($duration['sub'] ?? ''),
                        'days' => max(1, (int) ($duration['days'] ?? 1)),
                        'discount' => min(100.0, max(0.0, $this->num($duration['discount'] ?? 0))),
                    ];
                }
            }

            // Ohne Spotpaket oder Laufzeit laesst sich nichts berechnen -> Tab weglassen.
            if ([] === $spots || [] === $durations) {
                continue;
            }

            $loops = [];
            foreach ($this->rows($row['loops'] ?? []) as $loop) {
                if ('' !== ($title = $this->str($loop['title'] ?? ''))) {
                    $loops[] = [
                        'title' => $title,
                        'sub' => $this->str($loop['sub'] ?? ''),
                        'surcharge' => $this->num($loop['surcharge'] ?? 0),
                    ];
                }
            }

            $products[] = [
                'name' => $name,
                'loopTitle' => $this->str($row['loopTitle'] ?? '') ?: 'Werbeschleife wählen',
                'spotTitle' => $this->str($row['spotTitle'] ?? '') ?: 'Spotpaket wählen',
                'durationTitle' => $this->str($row['durationTitle'] ?? '') ?: 'Laufzeit wählen',
                'loops' => $loops,
                'spots' => $spots,
                'durations' => $durations,
                'stepCount' => 2 + ([] !== $loops ? 1 : 0),
            ];

            if (\count($products) >= self::MAX_PRODUCTS) {
                break;
            }
        }

        return $products;
    }

    /**
     * Mediadaten: je Zeile ein Wert pro Tab (das Template zeigt die ersten zwei).
     *
     * @return list<array{label: string, values: list<string>}>
     */
    private function buildMedia(mixed $rows): array
    {
        $result = [];

        foreach ($this->rows($rows) as $row) {
            $values = \is_array($row['values'] ?? null) ? array_values($row['values']) : [];
            $values = [$this->str($values[0] ?? ''), $this->str($values[1] ?? '')];
            $label = $this->str($row['label'] ?? '');

            if ('' !== $label || '' !== $values[0] || '' !== $values[1]) {
                $result[] = ['label' => $label, 'values' => $values];
            }
        }

        return $result;
    }

    /**
     * @return list<array{title: string, text: string}>
     */
    private function buildSteps(mixed $rows): array
    {
        $steps = [];

        foreach ($this->rows($rows) as $row) {
            if ('' !== ($title = $this->str($row['title'] ?? ''))) {
                $steps[] = ['title' => $title, 'text' => $this->str($row['text'] ?? '')];
            }
        }

        return $steps;
    }

    /**
     * @return list<string>
     */
    private function buildInfo(mixed $items): array
    {
        $result = [];

        foreach (\is_array($items) ? $items : [] as $item) {
            if ('' !== ($line = $this->str($item))) {
                $result[] = $line;
            }
        }

        return $result;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(mixed $value): array
    {
        return \is_array($value) ? array_values(array_filter($value, '\is_array')) : [];
    }

    private function str(mixed $value): string
    {
        return \is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * Nimmt Zahlen und Strings entgegen; versteht auch "266,33" bzw. "1.250,50".
     */
    private function num(mixed $value): float
    {
        if (\is_int($value) || \is_float($value)) {
            return (float) $value;
        }

        $value = $this->str($value);

        if (str_contains($value, ',')) {
            $value = str_replace(['.', ','], ['', '.'], $value);
        }

        return is_numeric($value) ? (float) $value : 0.0;
    }
}
