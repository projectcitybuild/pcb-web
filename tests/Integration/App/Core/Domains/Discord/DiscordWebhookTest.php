<?php

use App\Core\Domains\Discord\Data\DiscordMessage;
use App\Core\Domains\Discord\Data\DiscordWebhookResponse;
use App\Core\Domains\Discord\DiscordWebhook;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;

const DISCORD_WEBHOOK_TEST_URL = 'https://discord.example.test/api/webhooks/1/token';

it('waits for and returns the created message identifiers', function () {
    Http::fake([
        DISCORD_WEBHOOK_TEST_URL.'?wait=true' => Http::response([
            'id' => '111111111111111111',
            'channel_id' => '222222222222222222',
        ]),
    ]);

    $response = app(DiscordWebhook::class)->send(
        DISCORD_WEBHOOK_TEST_URL,
        new DiscordMessage(content: 'Hello <@&333333333333333333>', allowedMentions: ['roles' => ['333333333333333333']]),
        wait: true,
    );

    expect($response)->toEqual(new DiscordWebhookResponse(messageId: '111111111111111111', channelId: '222222222222222222'));
    Http::assertSent(fn (Request $request): bool => $request->url() === DISCORD_WEBHOOK_TEST_URL.'?wait=true'
        && $request->method() === 'POST'
        && $request['content'] === 'Hello <@&333333333333333333>'
        && $request['allowed_mentions'] === ['roles' => ['333333333333333333']]);
});

it('returns null when Discord does not identify the created message', function () {
    Http::fake([DISCORD_WEBHOOK_TEST_URL.'?wait=true' => Http::response(['id' => '111111111111111111'])]);

    $response = app(DiscordWebhook::class)->send(DISCORD_WEBHOOK_TEST_URL, new DiscordMessage(content: 'Hello'), wait: true);

    expect($response)->toBeNull();
});

it('sends without waiting and returns nothing', function () {
    Http::fake([DISCORD_WEBHOOK_TEST_URL => Http::response(status: 204)]);

    $response = app(DiscordWebhook::class)->send(DISCORD_WEBHOOK_TEST_URL, new DiscordMessage(content: 'Hello'), wait: false);

    expect($response)->toBeNull();
    Http::assertSent(fn (Request $request): bool => $request->url() === DISCORD_WEBHOOK_TEST_URL
        && $request['content'] === 'Hello'
        && ! array_key_exists('allowed_mentions', $request->data()));
});

it('refuses a message without content or embeds without contacting Discord', function () {
    Http::fake([]);

    expect(fn () => app(DiscordWebhook::class)->send(DISCORD_WEBHOOK_TEST_URL, new DiscordMessage(content: '  '), wait: false))
        ->toThrow(HttpException::class, 'At least content or embeds must be specified');

    Http::assertNothingSent();
});

it('throws when Discord rejects the message', function () {
    Http::fake([DISCORD_WEBHOOK_TEST_URL => Http::response(['message' => 'Invalid Form Body'], 400)]);

    expect(fn () => app(DiscordWebhook::class)->send(DISCORD_WEBHOOK_TEST_URL, new DiscordMessage(content: 'Hello'), wait: false))
        ->toThrow(RequestException::class);
});
