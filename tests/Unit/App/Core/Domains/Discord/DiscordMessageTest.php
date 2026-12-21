<?php

use App\Core\Domains\Discord\Data\DiscordEmbed;
use App\Core\Domains\Discord\Data\DiscordMessage;

describe('json', function () {
    it('serializes the webhook payload', function () {
        $message = new DiscordMessage(
            content: 'Hello',
            username: 'pcb-web',
            threadName: 'Thread',
            embeds: [new DiscordEmbed(title: 'Embed', color: 'e32929')],
        );

        expect($message->toJson())->toBe([
            'content' => 'Hello',
            'username' => 'pcb-web',
            'avatar_url' => null,
            'thread_name' => 'Thread',
            'timestamp' => null,
            'tts' => false,
            'embeds' => [[
                'title' => 'Embed',
                'type' => 'rich',
                'description' => null,
                'url' => null,
                'timestamp' => null,
                'color' => 14887209,
                'author' => null,
                'fields' => [],
            ]],
            'poll' => null,
        ]);
    });

    it('leaves thread_name null when no thread is requested', function () {
        expect((new DiscordMessage)->toJson()['thread_name'])->toBeNull();
    });

    it('truncates thread_name over 100 characters', function (string $threadName, string $expected) {
        expect((new DiscordMessage(threadName: $threadName))->toJson()['thread_name'])->toBe($expected);
    })->with([
        'exactly 100 characters' => [str_repeat('a', 100), str_repeat('a', 100)],
        '101 characters' => [str_repeat('a', 101), str_repeat('a', 97).'...'],
        'multibyte characters' => [str_repeat('é', 101), str_repeat('é', 97).'...'],
        'multibyte name within 100 characters' => [str_repeat('é', 60), str_repeat('é', 60)],
    ]);

    it('only restricts mentions when allowed mentions are given', function () {
        expect((new DiscordMessage(content: 'Hi'))->toJson())->not->toHaveKey('allowed_mentions')
            ->and((new DiscordMessage(content: 'Hi', allowedMentions: ['parse' => []]))->toJson()['allowed_mentions'])
            ->toBe(['parse' => []]);
    });
});
