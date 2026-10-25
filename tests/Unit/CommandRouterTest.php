<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Tests\Unit;

use Paulmixxx\Telegram\Message;
use Paulmixxx\Telegram\Routing\CommandHandler;
use Paulmixxx\Telegram\Routing\CommandRouter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;

final class CommandRouterTest extends TestCase
{
    /** @return iterable<string, array{string, string|null}> */
    public static function messages(): iterable
    {
        yield 'команда с аргументом' => ['/start abc', 'start:abc'];
        yield 'команда без аргумента' => ['/stop', 'stop:'];
        yield 'регистр команды не важен' => ['/STOP', 'stop:'];
        yield 'аргумент с пробелами' => ["  /start  a b  \n", 'start:a b'];
        yield 'адресовано этому боту' => ['/start@Easy_Bot abc', 'start:abc'];
        yield 'адресовано другому боту' => ['/start@other_bot abc', null];
        yield 'неизвестная команда — fallback' => ['/help', 'fallback:/help'];
        yield 'обычный текст — fallback' => ['привет', 'fallback:привет'];
    }

    #[DataProvider('messages')]
    public function testRoutesByCommand(string $text, ?string $expected): void
    {
        self::assertSame($expected, $this->router()->route(new Message('42', 'private', $text)));
    }

    public function testIgnoresGroupsWhenPrivateOnly(): void
    {
        self::assertNull($this->router()->route(new Message('-100', 'group', '/start abc')));
        self::assertSame('start:abc', $this->router(privateOnly: false)->route(new Message('-100', 'group', '/start abc')));
    }

    public function testWithoutFallbackUnknownMessagesAreIgnored(): void
    {
        $router = new CommandRouter(new ServiceLocator([]), null, 'easy_bot', true);

        self::assertNull($router->route(new Message('42', 'private', 'привет')));
    }

    private function router(bool $privateOnly = true): CommandRouter
    {
        $handlers = new ServiceLocator([
            'start' => static fn (): CommandHandler => self::echo('start'),
            'stop' => static fn (): CommandHandler => self::echo('stop'),
        ]);

        return new CommandRouter($handlers, self::echo('fallback'), 'easy_bot', $privateOnly);
    }

    private static function echo(string $name): CommandHandler
    {
        return new readonly class($name) implements CommandHandler {
            public function __construct(private string $name)
            {
            }

            public function handle(Message $message, string $argument): string
            {
                return $this->name.':'.$argument;
            }
        };
    }
}
