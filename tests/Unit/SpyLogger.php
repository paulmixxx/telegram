<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Tests\Unit;

use Psr\Log\AbstractLogger;

final class SpyLogger extends AbstractLogger
{
    /** @var list<string> */
    public array $errors = [];

    public function log($level, string|\Stringable $message, array $context = []): void
    {
        if ('error' === $level) {
            $this->errors[] = (string) $message;
        }
    }
}
