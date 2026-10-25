<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\DependencyInjection;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Раскладывает обработчики с #[AsTelegramCommand] / #[AsTelegramFallback] по роутерам их ботов.
 */
final class CommandHandlersPass implements CompilerPassInterface
{
    public const string COMMAND_TAG = 'paulmixxx_telegram.command';

    public const string FALLBACK_TAG = 'paulmixxx_telegram.fallback';

    public const string BOTS_PARAMETER = 'paulmixxx_telegram.bot_names';

    public static function routerId(string $bot): string
    {
        return 'paulmixxx_telegram.router.'.$bot;
    }

    public function process(ContainerBuilder $container): void
    {
        /** @var list<string> $bots */
        $bots = $container->getParameter(self::BOTS_PARAMETER);

        /** @var array<string, array<string, Reference>> $commands */
        $commands = array_fill_keys($bots, []);
        foreach ($container->findTaggedServiceIds(self::COMMAND_TAG) as $id => $tags) {
            foreach ($tags as $tag) {
                $bot = $this->bot($tag, $id, $bots);
                $name = strtolower((string) $tag['command']);
                if (isset($commands[$bot][$name])) {
                    throw new InvalidArgumentException(\sprintf('У бота "%s" два обработчика команды /%s: %s и %s', $bot, $name, $commands[$bot][$name], $id));
                }
                $commands[$bot][$name] = new Reference($id);
            }
        }

        $fallbacks = [];
        foreach ($container->findTaggedServiceIds(self::FALLBACK_TAG) as $id => $tags) {
            foreach ($tags as $tag) {
                $bot = $this->bot($tag, $id, $bots);
                if (isset($fallbacks[$bot])) {
                    throw new InvalidArgumentException(\sprintf('У бота "%s" два fallback-обработчика: %s и %s', $bot, $fallbacks[$bot], $id));
                }
                $fallbacks[$bot] = new Reference($id);
            }
        }

        foreach ($bots as $bot) {
            $container->getDefinition(self::routerId($bot))
                ->setArgument('$handlers', ServiceLocatorTagPass::register($container, $commands[$bot]))
                ->setArgument('$fallback', $fallbacks[$bot] ?? null);
        }
    }

    /**
     * @param array<array-key, mixed> $tag
     * @param list<string>            $bots
     */
    private function bot(array $tag, string $id, array $bots): string
    {
        $bot = \is_string($tag['bot'] ?? null) ? $tag['bot'] : 'default';
        if (!\in_array($bot, $bots, true)) {
            throw new InvalidArgumentException(\sprintf('Обработчик %s привязан к боту "%s", которого нет в paulmixxx_telegram.bots', $id, $bot));
        }

        return $bot;
    }
}
