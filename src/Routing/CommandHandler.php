<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Routing;

use Paulmixxx\Telegram\Message;

/**
 * Обработчик команды бота: помечается #[AsTelegramCommand('start')] или #[AsTelegramFallback].
 */
interface CommandHandler
{
    /**
     * @param string $argument текст после команды («/start abc» → «abc»); у fallback — всё сообщение
     *
     * @return string|null текст ответа в тот же чат, null — не отвечать
     */
    public function handle(Message $message, string $argument): ?string;
}
