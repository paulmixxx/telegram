<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Console;

use Paulmixxx\Telegram\Bot;
use Paulmixxx\Telegram\Polling\Poller;
use Paulmixxx\Telegram\Routing\CommandRouter;
use Psr\Container\ContainerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Contracts\Service\ResetInterface;
use Webmozart\Assert\Assert;

/**
 * Долгоживущий процесс, как воркер Messenger: через --time-limit завершается, а контейнер его перезапускает.
 */
#[AsCommand(name: 'telegram:poll', description: 'Принимает сообщения боту Telegram через long polling')]
final class PollCommand extends Command
{
    private const int POLL_TIMEOUT_SECONDS = 30;

    private const int RETRY_DELAY_SECONDS = 5;

    private readonly LoggerInterface $logger;

    /**
     * @param ContainerInterface $bots    Bot по имени
     * @param ContainerInterface $routers CommandRouter по имени бота
     */
    public function __construct(
        private readonly ContainerInterface $bots,
        private readonly ContainerInterface $routers,
        ?LoggerInterface $logger = null,
        private readonly ?ResetInterface $resetter = null,
        private readonly ?EventDispatcherInterface $events = null,
    ) {
        parent::__construct();
        $this->logger = $logger ?? new NullLogger();
    }

    protected function configure(): void
    {
        $this
            ->addOption('bot', null, InputOption::VALUE_REQUIRED, 'Имя бота из paulmixxx_telegram.bots', 'default')
            ->addOption('time-limit', null, InputOption::VALUE_REQUIRED, 'Через сколько секунд завершиться', '3600');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $name = $input->getOption('bot');
        $timeLimit = $input->getOption('time-limit');
        Assert::string($name);
        Assert::numeric($timeLimit);

        if (!$this->bots->has($name)) {
            $io->error(\sprintf('Бот "%s" не описан в paulmixxx_telegram.bots', $name));

            return Command::FAILURE;
        }

        $bot = $this->bots->get($name);
        $router = $this->routers->get($name);
        Assert::isInstanceOf($bot, Bot::class);
        Assert::isInstanceOf($router, CommandRouter::class);

        if (!$bot->isConfigured()) {
            $io->error(\sprintf('У бота "%s" не задан токен', $name));

            return Command::FAILURE;
        }

        $poller = new Poller($bot, $router, $this->logger, $this->resetter, $this->events);
        $deadline = time() + (int) $timeLimit;

        while (time() < $deadline) {
            try {
                $poller->pollOnce(min(self::POLL_TIMEOUT_SECONDS, max(0, $deadline - time())));
            } catch (\Throwable $e) {
                $this->logger->error('Telegram polling failed', ['exception' => $e, 'bot' => $name]);
                sleep(self::RETRY_DELAY_SECONDS);
            }
        }

        try {
            $poller->acknowledge();
        } catch (\Throwable $e) {
            $this->logger->warning('Telegram acknowledge failed', ['exception' => $e, 'bot' => $name]);
        }

        return Command::SUCCESS;
    }
}
