<?php

use App\Core\Domains\Discord\Data\DiscordAuthor;
use App\Core\Domains\Discord\Data\DiscordEmbed;
use App\Core\Domains\Discord\Data\DiscordEmbedField;
use App\Core\Domains\Discord\Data\DiscordMessage;
use App\Core\Domains\Discord\Data\DiscordTextLimit;

it('leaves values within the limit unchanged', function (?string $value) {
    expect(DiscordTextLimit::apply($value, 5))->toBe($value);
})->with([
    'null' => [null],
    'empty' => [''],
    'exactly the limit' => ['abcde'],
    'multibyte exactly the limit' => ['ééééé'],
]);

it('cuts values over the limit to the limit including an ellipsis', function (string $value, string $expected) {
    expect(DiscordTextLimit::apply($value, 5))->toBe($expected);
})->with([
    'one character over' => ['abcdef', 'ab...'],
    'multibyte characters' => ['éééééé', 'éé...'],
]);

it('keeps every part of a message within Discord limits', function () {
    $message = new DiscordMessage(
        content: str_repeat('c', 2001),
        embeds: [new DiscordEmbed(
            title: str_repeat('t', 257),
            description: str_repeat('d', 4097),
            author: new DiscordAuthor(name: str_repeat('a', 257)),
            fields: [new DiscordEmbedField(name: str_repeat('n', 257), value: str_repeat('v', 1025))],
        )],
    );

    $json = $message->toJson();
    $embed = $json['embeds'][0];

    expect(mb_strlen($json['content']))->toBe(2000)
        ->and(mb_strlen($embed['title']))->toBe(256)
        ->and(mb_strlen($embed['description']))->toBe(4096)
        ->and(mb_strlen($embed['author']['name']))->toBe(256)
        ->and(mb_strlen($embed['fields'][0]['name']))->toBe(256)
        ->and(mb_strlen($embed['fields'][0]['value']))->toBe(1024)
        ->and($embed['fields'][0]['value'])->toEndWith('v...');
});
