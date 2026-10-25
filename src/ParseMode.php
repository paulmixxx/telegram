<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram;

enum ParseMode: string
{
    case Html = 'HTML';
    case MarkdownV2 = 'MarkdownV2';
}
