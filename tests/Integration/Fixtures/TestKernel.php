<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Tests\Integration\Fixtures;

use Paulmixxx\OutboundHttp\OutboundHttpBundle;
use Paulmixxx\Telegram\DependencyInjection\CommandHandlersPass;
use Paulmixxx\Telegram\TelegramBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;

final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new OutboundHttpBundle();
        yield new TelegramBundle();
    }

    public function getProjectDir(): string
    {
        return \dirname(__DIR__, 3);
    }

    public function getCacheDir(): string
    {
        return $this->getProjectDir().'/var/cache/'.$this->environment;
    }

    public function getLogDir(): string
    {
        return $this->getProjectDir().'/var/log';
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', ['test' => true, 'http_method_override' => false]);
        $container->extension('paulmixxx_telegram', [
            'bots' => [
                'default' => ['token' => '1:default', 'username' => 'easy_bot'],
                'alerts' => ['token' => '', 'private_only' => false],
            ],
        ]);

        $services = $container->services();
        $services->defaults()->autowire()->autoconfigure();
        $services->set(StartCommand::class);
        $services->set(HelpFallback::class);
        $services->set(AlertsPingCommand::class);
        $services->set(BotConsumer::class)->public();

        // Неиспользуемые приватные сервисы вырезаются при компиляции — открываем роутеры тестам
        foreach (['default', 'alerts'] as $bot) {
            $services->alias('test.router.'.$bot, CommandHandlersPass::routerId($bot))->public();
        }
    }
}
