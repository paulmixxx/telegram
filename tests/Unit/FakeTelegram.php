<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Tests\Unit;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Paulmixxx\Telegram\Bot;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Bot поверх MockHandler: ответы Bot API по очереди и история отправленных запросов.
 */
final class FakeTelegram
{
    public const string TOKEN = '123456:secret-token';

    public readonly Bot $bot;

    private readonly MockHandler $responses;

    /** @var list<RequestInterface> */
    private array $requests = [];

    public function __construct(string $username = 'easy_bot', string $apiUrl = 'https://api.telegram.org/')
    {
        $this->responses = new MockHandler();
        $stack = HandlerStack::create($this->responses);
        $stack->push(Middleware::tap(function (RequestInterface $request): void {
            $this->requests[] = $request;
        }));

        $this->bot = new Bot('default', self::TOKEN, $username, new Client([
            'handler' => $stack,
            'base_uri' => $apiUrl,
        ]));
    }

    public function willReturn(mixed $result): self
    {
        return $this->willRespond(new Response(200, [], json_encode(['ok' => true, 'result' => $result], \JSON_THROW_ON_ERROR)));
    }

    public function willFail(int $errorCode, string $description): self
    {
        $body = json_encode(['ok' => false, 'error_code' => $errorCode, 'description' => $description], \JSON_THROW_ON_ERROR);

        return $this->willRespond(new Response($errorCode, [], $body));
    }

    public function willRespond(ResponseInterface|\Throwable $response): self
    {
        $this->responses->append($response);

        return $this;
    }

    /** @param list<array<string, mixed>> $messages */
    public function willReturnMessages(array $messages, int $firstUpdateId = 1): self
    {
        $updates = [];
        foreach ($messages as $i => $message) {
            $updates[] = ['update_id' => $firstUpdateId + $i, 'message' => $message];
        }

        return $this->willReturn($updates);
    }

    /** @return array<string, mixed> */
    public static function privateMessage(string $text, int $chatId = 42): array
    {
        return ['message_id' => 1, 'chat' => ['id' => $chatId, 'type' => 'private'], 'from' => ['id' => $chatId, 'username' => 'paul'], 'text' => $text];
    }

    public function requestCount(): int
    {
        return \count($this->requests);
    }

    public function path(int $index): string
    {
        return $this->requests[$index]->getUri()->getPath();
    }

    /** @return array<mixed> */
    public function payload(int $index): array
    {
        $payload = json_decode((string) $this->requests[$index]->getBody(), true, flags: \JSON_THROW_ON_ERROR);

        return \is_array($payload) ? $payload : [];
    }
}
