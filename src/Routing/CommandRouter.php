<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Routing;

use Paulmixxx\Telegram\Message;
use Psr\Container\ContainerInterface;
use Webmozart\Assert\Assert;

/**
 * Выбирает обработчик по команде из «/команда@бот аргумент». Команды, адресованные другому боту в группе, пропускает.
 */
final readonly class CommandRouter
{
    /** @param ContainerInterface $handlers CommandHandler по имени команды */
    public function __construct(
        private ContainerInterface $handlers,
        private ?CommandHandler $fallback,
        private string $botUsername,
        private bool $privateOnly,
    ) {
    }

    public function route(Message $message): ?string
    {
        if ($this->privateOnly && !$message->isPrivate()) {
            return null;
        }

        $text = trim($message->text);
        if (1 === preg_match('~^/(\w+)(?:@(\w+))?(?:\s+(.*))?$~su', $text, $matches)) {
            $addressee = $matches[2] ?? '';
            if ('' !== $addressee && 0 !== strcasecmp($addressee, $this->botUsername)) {
                return null;
            }

            $name = strtolower($matches[1]);
            if ($this->handlers->has($name)) {
                $handler = $this->handlers->get($name);
                Assert::isInstanceOf($handler, CommandHandler::class);

                return $handler->handle($message, trim($matches[3] ?? ''));
            }
        }

        return $this->fallback?->handle($message, $text);
    }
}
