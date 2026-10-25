<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Paulmixxx\Telegram\Exception\ChatUnavailableException;
use Paulmixxx\Telegram\Exception\TelegramApiException;
use Webmozart\Assert\Assert;

/**
 * Клиент Bot API одного бота. Методы, которых здесь нет (sendPhoto, sendMediaGroup...), вызываются через call().
 */
final readonly class Bot
{
    private const int REQUEST_TIMEOUT_SECONDS = 10;

    private const int BLOCKED = 403;

    private const int BAD_REQUEST = 400;

    public function __construct(
        public string $name,
        #[\SensitiveParameter]
        private string $token,
        private string $username,
        private ClientInterface $http,
    ) {
    }

    public function isConfigured(): bool
    {
        return '' !== $this->token;
    }

    /**
     * @return int message_id отправленного сообщения
     *
     * @throws ChatUnavailableException
     * @throws TelegramApiException
     */
    public function sendMessage(string $chatId, string $text, ?ParseMode $parseMode = null): int
    {
        $params = ['chat_id' => $chatId, 'text' => $text];
        if ($parseMode instanceof ParseMode) {
            $params['parse_mode'] = $parseMode->value;
        }

        $result = $this->call('sendMessage', $params);
        Assert::isArray($result);
        Assert::integer($result['message_id'] ?? null);

        return $result['message_id'];
    }

    /**
     * @param int          $timeoutSeconds long polling: сколько ждать новых обновлений, 0 — ответить сразу
     * @param list<string> $allowedUpdates
     *
     * @return list<Update>
     *
     * @throws TelegramApiException
     */
    public function getUpdates(int $offset, int $timeoutSeconds = 0, array $allowedUpdates = ['message'], ?int $limit = null): array
    {
        $params = ['offset' => $offset, 'timeout' => $timeoutSeconds, 'allowed_updates' => $allowedUpdates];
        if (null !== $limit) {
            $params['limit'] = $limit;
        }

        $result = $this->call('getUpdates', $params, self::REQUEST_TIMEOUT_SECONDS + $timeoutSeconds);
        Assert::isList($result);

        $updates = [];
        foreach ($result as $raw) {
            $update = \is_array($raw) ? Update::fromArray($raw) : null;
            if ($update instanceof Update) {
                $updates[] = $update;
            }
        }

        return $updates;
    }

    /**
     * Ссылка t.me/<бот>?start=<payload>: Telegram откроет чат с ботом и пришлёт ему «/start <payload>».
     */
    public function deepLink(string $payload): string
    {
        Assert::notEmpty($this->username, \sprintf('Для deep-link у бота "%s" должен быть задан username', $this->name));
        Assert::regex($payload, '~^[A-Za-z0-9_-]{1,64}$~', 'Payload deep-link: до 64 символов A-Z, a-z, 0-9, _ и -');

        return \sprintf('https://t.me/%s?start=%s', $this->username, $payload);
    }

    /**
     * Любой метод Bot API. Возвращает поле result ответа.
     *
     * @param array<string, mixed> $params
     *
     * @throws ChatUnavailableException если в params есть chat_id, а бот заблокирован или чата нет
     * @throws TelegramApiException
     */
    public function call(string $method, array $params = [], int $timeoutSeconds = self::REQUEST_TIMEOUT_SECONDS): mixed
    {
        try {
            // «./»: в токене есть двоеточие, без префикса «bot123:abc/...» разобрался бы как URI со схемой «bot123:»
            $response = $this->http->request('POST', \sprintf('./bot%s/%s', $this->token, $method), [
                'json' => $params,
                'timeout' => $timeoutSeconds,
                'http_errors' => false,
            ]);
        } catch (GuzzleException $e) {
            // В тексте ошибки Guzzle — URL с токеном бота, в логи он попасть не должен
            throw TelegramApiException::failed($method, $this->mask($e->getMessage()), 0, $e);
        }

        $body = json_decode((string) $response->getBody(), true);
        if (!\is_array($body)) {
            throw TelegramApiException::failed($method, \sprintf('HTTP %d, ответ не JSON', $response->getStatusCode()));
        }

        if (true === ($body['ok'] ?? null)) {
            return $body['result'] ?? null;
        }

        $code = \is_int($body['error_code'] ?? null) ? $body['error_code'] : $response->getStatusCode();
        $description = \is_string($body['description'] ?? null) ? $body['description'] : 'unknown error';
        $chatId = $params['chat_id'] ?? null;

        if ((\is_string($chatId) || \is_int($chatId)) && $this->isChatUnavailable($code, $description)) {
            throw new ChatUnavailableException((string) $chatId, $description, $code);
        }

        throw TelegramApiException::failed($method, $description, $code);
    }

    private function isChatUnavailable(int $code, string $description): bool
    {
        return self::BLOCKED === $code
            || (self::BAD_REQUEST === $code && str_contains(strtolower($description), 'chat not found'));
    }

    private function mask(string $text): string
    {
        return '' === $this->token ? $text : str_replace($this->token, '***', $text);
    }
}
