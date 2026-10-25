<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Tests\Unit;

use Psr\EventDispatcher\EventDispatcherInterface;

final class SpyEventDispatcher implements EventDispatcherInterface
{
    /** @var list<object> */
    public array $events = [];

    public function dispatch(object $event): object
    {
        $this->events[] = $event;

        return $event;
    }
}
