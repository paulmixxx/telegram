<?php

declare(strict_types=1);

namespace Paulmixxx\Telegram\Tests\Unit;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Paulmixxx\Telegram\Exception\ChatUnavailableException;
use Paulmixxx\Telegram\Exception\TelegramApiException;
use Paulmixxx\Telegram\ParseMode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BotTest extends TestCase
{
    public function testSendMessageReturnsMessageId(): void
    {
        $telegram = new FakeTelegram()->willReturn(['message_id' => 77]);

        self::assertSame(77, $telegram->bot->sendMessage('42', '<b>Привет</b>', ParseMode::Html));
        self::assertSame('/bot'.FakeTelegram::TOKEN.'/sendMessage', $telegram->path(0));
        self::assertSame(['chat_id' => '42', 'text' => '<b>Привет</b>', 'parse_mode' => 'HTML'], $telegram->payload(0));
    }

    public function testApiUrlWithPathPrefix(): void
    {
        $telegram = new FakeTelegram(apiUrl: 'https://proxy.local/telegram/')->willReturn(['id' => 1]);

        $telegram->bot->call('getMe');

        self::assertSame('/telegram/bot'.FakeTelegram::TOKEN.'/getMe', $telegram->path(0));
    }

    /** @return iterable<string, array{int, string}> */
    public static function unavailableChats(): iterable
    {
        yield 'бот заблокирован' => [403, 'Forbidden: bot was blocked by the user'];
        yield 'чата нет' => [400, 'Bad Request: chat not found'];
    }

    #[DataProvider('unavailableChats')]
    public function testUnavailableChat(int $code, string $description): void
    {
        $telegram = new FakeTelegram()->willFail($code, $description);

        try {
            $telegram->bot->sendMessage('42', 'текст');
            self::fail('Ожидалось ChatUnavailableException');
        } catch (ChatUnavailableException $e) {
            self::assertSame('42', $e->chatId);
            self::assertSame($code, $e->getCode());
        }
    }

    public function testOtherBadRequestIsApiError(): void
    {
        $telegram = new FakeTelegram()->willFail(400, "Bad Request: can't parse entities");

        $this->expectException(TelegramApiException::class);
        $this->expectExceptionMessage("can't parse entities");

        try {
            $telegram->bot->sendMessage('42', '<b>');
        } catch (ChatUnavailableException) {
            self::fail('Ошибка разметки — не повод считать чат недоступным');
        }
    }

    public function testNetworkErrorDoesNotLeakToken(): void
    {
        $request = new Request('POST', 'https://api.telegram.org/bot'.FakeTelegram::TOKEN.'/getUpdates');
        $telegram = new FakeTelegram()->willRespond(new ConnectException('Failed to connect to https://api.telegram.org/bot'.FakeTelegram::TOKEN.'/getUpdates', $request));

        try {
            $telegram->bot->getUpdates(0);
            self::fail('Ожидалось TelegramApiException');
        } catch (TelegramApiException $e) {
            self::assertStringNotContainsString(FakeTelegram::TOKEN, $e->getMessage());
            self::assertStringContainsString('***', $e->getMessage());
        }
    }

    public function testNonJsonResponse(): void
    {
        $telegram = new FakeTelegram()->willRespond(new Response(502, [], '<html>Bad Gateway</html>'));

        $this->expectException(TelegramApiException::class);
        $this->expectExceptionMessage('HTTP 502');

        $telegram->bot->call('getMe');
    }

    public function testGetUpdatesParsesMessagesAndSkipsUnknownTypes(): void
    {
        $telegram = new FakeTelegram()->willReturn([
            ['update_id' => 10, 'message' => FakeTelegram::privateMessage('/start abc')],
            ['update_id' => 11, 'callback_query' => ['id' => 'x']],
            ['update_id' => 12, 'message' => ['chat' => ['id' => -100, 'type' => 'group'], 'sticker' => []]],
            ['broken' => true],
        ]);

        $updates = $telegram->bot->getUpdates(10, 30);

        self::assertCount(3, $updates);
        self::assertSame('42', $updates[0]->message?->chatId);
        self::assertSame('/start abc', $updates[0]->message->text);
        self::assertSame('paul', $updates[0]->message->fromUsername);
        self::assertTrue($updates[0]->message->isPrivate());
        self::assertNull($updates[1]->message);
        self::assertSame('', $updates[2]->message?->text);
        self::assertFalse($updates[2]->message->isPrivate());
        self::assertSame(['offset' => 10, 'timeout' => 30, 'allowed_updates' => ['message']], $telegram->payload(0));
    }

    public function testDeepLink(): void
    {
        self::assertSame('https://t.me/easy_bot?start=abc_DEF-123', new FakeTelegram()->bot->deepLink('abc_DEF-123'));
    }

    /** @return iterable<string, array{string, string}> */
    public static function invalidDeepLinks(): iterable
    {
        yield 'нет username' => ['', 'abc'];
        yield 'недопустимые символы' => ['easy_bot', 'a b'];
        yield 'длиннее 64' => ['easy_bot', str_repeat('a', 65)];
    }

    #[DataProvider('invalidDeepLinks')]
    public function testInvalidDeepLink(string $username, string $payload): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new FakeTelegram($username)->bot->deepLink($payload);
    }
}
