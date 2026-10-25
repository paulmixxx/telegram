<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Tests\Unit;

use Symfony\Contracts\Service\ResetInterface;

final class SpyResetter implements ResetInterface
{
    public int $resets = 0;

    public function reset(): void
    {
        ++$this->resets;
    }
}
