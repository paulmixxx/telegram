<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Tests\Integration;

use Paulmixxx\Telegram\Message;
use Paulmixxx\Telegram\Routing\CommandRouter;
use Paulmixxx\Telegram\Tests\Integration\Fixtures\BotConsumer;
use Paulmixxx\Telegram\Tests\Integration\Fixtures\TestKernel;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class TelegramBundleTest extends KernelTestCase
{
    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    public function testBotsAreAutowiredByArgumentName(): void
    {
        $consumer = self::getContainer()->get(BotConsumer::class);
        self::assertInstanceOf(BotConsumer::class, $consumer);

        self::assertSame('default', $consumer->bot->name);
        self::assertSame('alerts', $consumer->alertsBot->name);
        self::assertTrue($consumer->bot->isConfigured());
        self::assertSame('https://t.me/easy_bot?start=abc', $consumer->bot->deepLink('abc'));
    }

    public function testCommandsAreRoutedToTheirBots(): void
    {
        $default = $this->router('default');
        $alerts = $this->router('alerts');

        self::assertSame('start abc', $default->route(new Message('42', 'private', '/start abc')));
        self::assertSame('help', $default->route(new Message('42', 'private', '/ping')));
        self::assertNull($default->route(new Message('-100', 'group', '/start abc')));

        self::assertSame('pong', $alerts->route(new Message('-100', 'group', '/ping')));
        self::assertNull($alerts->route(new Message('42', 'private', '/start abc')));
    }

    public function testPollCommandRejectsUnknownAndUnconfiguredBots(): void
    {
        $command = new Application(self::bootKernel())->find('telegram:poll');
        $tester = new CommandTester($command);

        self::assertSame(Command::FAILURE, $tester->execute(['--bot' => 'missing']));
        self::assertStringContainsString('не описан', $tester->getDisplay());

        self::assertSame(Command::FAILURE, $tester->execute(['--bot' => 'alerts']));
        self::assertStringContainsString('не задан токен', $tester->getDisplay());
    }

    private function router(string $bot): CommandRouter
    {
        $router = self::getContainer()->get('test.router.'.$bot);
        self::assertInstanceOf(CommandRouter::class, $router);

        return $router;
    }
}
