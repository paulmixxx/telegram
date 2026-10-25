<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Polling;

use Paulmixxx\Telegram\Bot;
use Paulmixxx\Telegram\Message;
use Paulmixxx\Telegram\Routing\CommandRouter;
use Paulmixxx\Telegram\Update;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Long polling одного бота. Ошибка в обработчике не останавливает приём: обновление логируется и пропускается.
 * После каждого обновления сервисы сбрасываются, как в воркере Messenger: например, EntityManager очищается
 * или пересоздаётся, если его закрыла ошибка.
 */
final class Poller
{
    private int $offset = 0;

    public function __construct(
        private readonly Bot $bot,
        private readonly CommandRouter $router,
        private readonly LoggerInterface $logger,
        private readonly ?ResetInterface $resetter = null,
        private readonly ?EventDispatcherInterface $events = null,
    ) {
    }

    /** @return int сколько обновлений пришло */
    public function pollOnce(int $timeoutSeconds): int
    {
        $updates = $this->bot->getUpdates($this->offset, $timeoutSeconds);

        foreach ($updates as $update) {
            $this->offset = $update->id + 1;
            $this->handle($update);
        }

        if ([] !== $updates) {
            $this->events?->dispatch(new UpdatesProcessed($this->bot->name, \count($updates)));
        }

        return \count($updates);
    }

    /**
     * Подтверждает обработанные обновления: Telegram считает их полученными только по offset следующего запроса,
     * без этого после перезапуска последняя пачка придёт снова.
     */
    public function acknowledge(): void
    {
        if ($this->offset > 0) {
            $this->bot->getUpdates($this->offset, 0, limit: 1);
        }
    }

    private function handle(Update $update): void
    {
        try {
            if ($update->message instanceof Message) {
                $reply = $this->router->route($update->message);
                if (null !== $reply) {
                    $this->bot->sendMessage($update->message->chatId, $reply);
                }
            }
        } catch (\Throwable $e) {
            $this->logger->error('Telegram update failed', ['exception' => $e, 'bot' => $this->bot->name, 'update_id' => $update->id]);
        } finally {
            $this->resetter?->reset();
        }
    }
}
