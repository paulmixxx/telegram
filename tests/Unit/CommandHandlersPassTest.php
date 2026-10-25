<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Tests\Unit;

use Paulmixxx\Telegram\DependencyInjection\CommandHandlersPass;
use Paulmixxx\Telegram\Routing\CommandRouter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;

final class CommandHandlersPassTest extends TestCase
{
    public function testDuplicateCommandIsRejected(): void
    {
        $container = $this->container();
        $container->register('a')->addTag(CommandHandlersPass::COMMAND_TAG, ['command' => 'start', 'bot' => 'default']);
        $container->register('b')->addTag(CommandHandlersPass::COMMAND_TAG, ['command' => 'Start', 'bot' => 'default']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('два обработчика команды /start');

        new CommandHandlersPass()->process($container);
    }

    public function testSecondFallbackIsRejected(): void
    {
        $container = $this->container();
        $container->register('a')->addTag(CommandHandlersPass::FALLBACK_TAG, ['bot' => 'default']);
        $container->register('b')->addTag(CommandHandlersPass::FALLBACK_TAG, ['bot' => 'default']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('два fallback-обработчика');

        new CommandHandlersPass()->process($container);
    }

    public function testHandlerOfUnknownBotIsRejected(): void
    {
        $container = $this->container();
        $container->register('a')->addTag(CommandHandlersPass::COMMAND_TAG, ['command' => 'ping', 'bot' => 'alerts']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('которого нет в paulmixxx_telegram.bots');

        new CommandHandlersPass()->process($container);
    }

    private function container(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter(CommandHandlersPass::BOTS_PARAMETER, ['default']);
        $container->register(CommandHandlersPass::routerId('default'), CommandRouter::class);

        return $container;
    }
}
