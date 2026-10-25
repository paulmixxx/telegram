# paulmixxx/telegram

Telegram-бот для Symfony 8: клиент Bot API, команды на атрибутах, long polling, несколько ботов в одном приложении. Запросы идут через [`paulmixxx/outbound-http`](https://github.com/paulmixxx/outbound-http) — с исходящим прокси, если он задан.

## Установка

```json
{
    "repositories": [
        {"type": "vcs", "url": "https://github.com/paulmixxx/outbound-http.git"},
        {"type": "vcs", "url": "https://github.com/paulmixxx/telegram.git"}
    ],
    "require": {"paulmixxx/telegram": "^0.1"}
}
```

```php
// config/bundles.php
Paulmixxx\OutboundHttp\OutboundHttpBundle::class => ['all' => true],
Paulmixxx\Telegram\TelegramBundle::class => ['all' => true],
```

```yaml
# config/packages/paulmixxx_telegram.yaml
paulmixxx_telegram:
    # api_url: 'https://api.telegram.org/'   # свой адрес — для локального telegram-bot-api
    bots:
        default:
            token: '%env(TELEGRAM_BOT_TOKEN)%'
            username: '%env(TELEGRAM_BOT_USERNAME)%'  # без @: для deep-link и /cmd@бот в группах
            # private_only: true                       # отвечать только в личных чатах
        alerts:
            token: '%env(TELEGRAM_ALERTS_BOT_TOKEN)%'
```

## Отправка

```php
public function __construct(
    private Bot $bot,          // бот default
    private Bot $alertsBot,    // остальные — по имени аргумента: <имя>Bot
) {}

$this->bot->sendMessage($chatId, '<b>Готово</b>', ParseMode::Html);
$this->bot->deepLink($token);                      // https://t.me/<username>?start=<token>
$this->bot->call('sendPhoto', ['chat_id' => $chatId, 'photo' => $url]); // любой метод Bot API
```

Ошибки — `TelegramApiException`; если бот заблокирован или чата нет (403, 400 «chat not found») — `ChatUnavailableException` с `chatId`: повторять отправку бессмысленно, чат стоит отвязать. Токен бота в тексте ошибок маскируется.

## Команды

```php
#[AsTelegramCommand('start')]              // «/start abc» → $argument = 'abc'
final readonly class StartCommand implements CommandHandler
{
    public function handle(Message $message, string $argument): ?string
    {
        return 'Привет!';                   // ответ в тот же чат; null — не отвечать
    }
}

#[AsTelegramFallback]                      // обычный текст и неизвестные команды
final readonly class HelpReply implements CommandHandler { ... }

#[AsTelegramCommand('status', bot: 'alerts')] // команда другого бота
```

Два обработчика одной команды или fallback у бота, которого нет в конфиге, — ошибка при сборке контейнера.

## Приём сообщений

```bash
bin/console telegram:poll --bot=default --time-limit=3600
```

Долгоживущий процесс, как `messenger:consume`: через `--time-limit` завершается, перезапуск — забота супервизора (`restart: unless-stopped` в compose). Между обновлениями вызывается `services_resetter` — EntityManager очищается, а закрытый ошибкой пересоздаётся. Ошибка в обработчике логируется (канал `telegram`) и не останавливает приём.

После каждой непустой пачки диспатчится `Paulmixxx\Telegram\Polling\UpdatesProcessed` — например, чтобы закрыть соединение с БД перед долгим ожиданием:

```php
#[AsEventListener(event: UpdatesProcessed::class)]
public function __invoke(UpdatesProcessed $event): void
{
    $this->connection->close();
}
```

Вебхук пока не поддерживается: роутинг команд от транспорта не зависит, его можно добавить отдельным контроллером.

## Разработка

```bash
make install   # composer install в контейнере (нужен доступ к приватному paulmixxx/outbound-http)
make check     # composer validate, php-cs-fixer, phpstan (level 9), rector, phpunit
```
