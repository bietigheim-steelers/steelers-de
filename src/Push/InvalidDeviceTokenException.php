<?php

declare(strict_types=1);

namespace App\Push;

/**
 * FCM kennt das Geraete-Token nicht (falsch, abgelaufen oder nicht zu diesem Firebase-Projekt gehoerig).
 */
class InvalidDeviceTokenException extends \RuntimeException
{
}
