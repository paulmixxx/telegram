<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram;

use GuzzleHttp\ClientInterface;
use Paulmixxx\OutboundHttp\OutboundHttpClientFactory;
use Paulmixxx\Telegram\Attribute\AsTelegramCommand;
use Paulmixxx\Telegram\Attribute\AsTelegramFallback;
use Paulmixxx\Telegram\Console\PollCommand;
use Paulmixxx\Telegram\DependencyInjection\CommandHandlersPass;
use Paulmixxx\Telegram\Routing\CommandRouter;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Webmozart\Assert\Assert;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service_locator;

final class TelegramBundle extends AbstractBundle
{
    private const string HTTP_CLIENT = 'paulmixxx_telegram.http_client';

    protected string $extensionAlias = 'paulmixxx_telegram';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('api_url')
                    ->info('Bot API; свой адрес — для локального telegram-bot-api сервера')
                    ->defaultValue('https://api.telegram.org/')
                ->end()
                ->arrayNode('bots')
                    ->info('Боты по имени; бот "default" инжектится как Bot, остальные — по имени аргумента: Bot $alertsBot')
                    ->useAttributeAsKey('name')
                    ->arrayPrototype()
                        ->children()
                            ->scalarNode('token')->isRequired()->end()
                            ->scalarNode('username')->info('Без @; нужен для deep-link и команд /cmd@бот в группах')->defaultValue('')->end()
                            ->booleanNode('private_only')->info('Отвечать только в личных чатах')->defaultTrue()->end()
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    public function build(ContainerBuilder $container): void
    {
        $container->registerAttributeForAutoconfiguration(
            AsTelegramCommand::class,
            static function (ChildDefinition $definition, AsTelegramCommand $attribute): void {
                $definition->addTag(CommandHandlersPass::COMMAND_TAG, ['command' => $attribute->name, 'bot' => $attribute->bot]);
            },
        );
        $container->registerAttributeForAutoconfiguration(
            AsTelegramFallback::class,
            static function (ChildDefinition $definition, AsTelegramFallback $attribute): void {
                $definition->addTag(CommandHandlersPass::FALLBACK_TAG, ['bot' => $attribute->bot]);
            },
        );
        $container->addCompilerPass(new CommandHandlersPass());
    }

    /** @param array<mixed> $config */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        Assert::string($config['api_url']);
        Assert::isArray($config['bots']);

        $services = $container->services();
        $services->set(self::HTTP_CLIENT, ClientInterface::class)
            ->factory([service(OutboundHttpClientFactory::class), 'create'])
            ->args([$config['api_url'], 10]);

        $bots = [];
        $routers = [];
        foreach ($config['bots'] as $name => $bot) {
            Assert::string($name);
            Assert::isArray($bot);
            $botId = 'paulmixxx_telegram.bot.'.$name;

            $services->set($botId, Bot::class)
                ->args([$name, $bot['token'], $bot['username'], service(self::HTTP_CLIENT)]);
            $builder->registerAliasForArgument($botId, Bot::class, $name.'Bot');
            if ('default' === $name) {
                $services->alias(Bot::class, $botId);
            }

            $services->set(CommandHandlersPass::routerId($name), CommandRouter::class)
                ->args([
                    '$handlers' => null,
                    '$fallback' => null,
                    '$botUsername' => $bot['username'],
                    '$privateOnly' => $bot['private_only'],
                ]);

            $bots[$name] = service($botId);
            $routers[$name] = service(CommandHandlersPass::routerId($name));
        }

        $builder->setParameter(CommandHandlersPass::BOTS_PARAMETER, array_keys($bots));

        $services->set(PollCommand::class)
            ->args([
                service_locator($bots),
                service_locator($routers),
                service('logger')->nullOnInvalid(),
                service('services_resetter')->nullOnInvalid(),
                service('event_dispatcher')->nullOnInvalid(),
            ])
            ->tag('console.command')
            ->tag('monolog.logger', ['channel' => 'telegram']);
    }
}
