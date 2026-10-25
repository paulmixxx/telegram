<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Polling;

/**
 * Пачка обновлений из getUpdates обработана — например, чтобы закрыть соединение с БД перед долгим ожиданием.
 */
final readonly class UpdatesProcessed
{
    public function __construct(
        public string $bot,
        public int $count,
    ) {
    }
}
