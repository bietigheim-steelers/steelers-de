<?php

declare(strict_types=1);

namespace App\Matchcenter;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCronJob;

/**
 * Laeuft jede Minute; ob wirklich abgefragt wird, entscheidet PollSchedule.
 */
#[AsCronJob('minutely')]
class MatchcenterCron
{
    public function __construct(private readonly MatchcenterUpdater $updater)
    {
    }

    public function __invoke(): void
    {
        $this->updater->run();
    }
}
