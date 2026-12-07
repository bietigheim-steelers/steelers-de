<?php

namespace App\EventListener;

use Contao\CoreBundle\Event\MenuEvent;
use Knp\Menu\Util\MenuManipulator;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Setzt die Menügruppen "Ticketing" und "Partner" direkt unter "Inhalte" und lädt ihre Icons.
 *
 * Die Priorität muss unter 0 liegen: das Notification Center schiebt sich mit einem eigenen
 * Listener ebenfalls hinter "Inhalte" und stünde sonst vor den beiden Gruppen.
 */
#[AsEventListener(priority: -10)]
class BackendMenuListener
{
    private const GROUPS = ['ticketing', 'partner'];

    public function __invoke(MenuEvent $event): void
    {
        $tree = $event->getTree();

        if ('mainMenu' !== $tree->getName()) {
            return;
        }

        $content = array_search('content', array_keys($tree->getChildren()), true);
        $position = false === $content ? 1 : $content + 1;
        $manipulator = new MenuManipulator();

        foreach (self::GROUPS as $name) {
            // Fehlt, wenn der Benutzer für keines der Module Rechte hat
            if (null === $group = $tree->getChild($name)) {
                continue;
            }

            $manipulator->moveToPosition($group, $position++);
            $GLOBALS['TL_CSS']['app_backend_menu'] = 'files/backend/menu.css';
        }
    }
}
