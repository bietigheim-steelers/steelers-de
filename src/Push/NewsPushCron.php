<?php

declare(strict_types=1);

namespace App\Push;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCronJob;

/**
 * Contao feuert kein Ereignis, wenn "Anzeigen ab" erreicht wird – deshalb pollt dieser Cron.
 */
#[AsCronJob('minutely')]
class NewsPushCron
{
    public function __construct(private readonly NewsPushSender $sender)
    {
    }

    public function __invoke(): void
    {
        $this->sender->run();
    }
}
