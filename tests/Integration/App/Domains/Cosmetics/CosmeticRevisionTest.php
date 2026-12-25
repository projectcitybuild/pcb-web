<?php

use App\Domains\Cosmetics\Data\CosmeticSlot;
use App\Domains\Cosmetics\Exceptions\InvalidCosmeticException;
use App\Domains\Cosmetics\UseCases\PublishCosmetic;
use App\Domains\Cosmetics\UseCases\SaveCosmeticDraft;
use App\Domains\MinecraftEventBus\Events\CosmeticsUpdated;
use App\Models\Account;
use App\Models\Cosmetic;
use Illuminate\Support\Facades\Event;

it('changes what players see only once a draft is published, and keeps the earlier revision', function () {
    Event::fake([CosmeticsUpdated::class]);
    $cosmetic = Cosmetic::factory()->published('Cake')->create();
    $author = Account::factory()->create();

    app(SaveCosmeticDraft::class)->execute($cosmetic->key, 'Barrel', ['item' => 'barrel'], $author);
    app(SaveCosmeticDraft::class)->execute($cosmetic->key, 'Chest', ['item' => 'chest'], $author);
    expect($cosmetic->publishedRevision()->sole()->name)->toBe('Cake');
    Event::assertNotDispatched(CosmeticsUpdated::class);

    app(PublishCosmetic::class)->execute($cosmetic);
    app(PublishCosmetic::class)->execute($cosmetic);

    expect($cosmetic->publishedRevision()->sole()->author_account_id)->toBe($author->id)
        ->and($cosmetic->revisions()->orderBy('number')->pluck('name', 'number')->all())->toBe([1 => 'Cake', 2 => 'Chest']);
    Event::assertDispatchedTimes(CosmeticsUpdated::class, 1);
});

it('refuses to publish a draft that is outside the limits now', function () {
    $draft = app(SaveCosmeticDraft::class)->execute('hat.new', 'New', ['item' => 'cake'], author: null);
    $draft->update(['settings' => ['item' => 'Not an item']]);

    expect(fn () => app(PublishCosmetic::class)->execute($draft->cosmetic))->toThrow(InvalidCosmeticException::class)
        ->and($draft->cosmetic->publishedRevision()->exists())->toBeFalse();
});

it('refuses keys that PCBridge would not understand', function (string $key) {
    expect(fn () => app(SaveCosmeticDraft::class)->execute($key, 'Name', ['item' => 'cake'], author: null))
        ->toThrow(InvalidCosmeticException::class);
})->with(['cake', 'cape.red', 'hat.', 'hat.Red cake', '']);

it('accepts every imported cosmetic', function () {
    $cosmetics = Cosmetic::with('publishedRevision')->get();

    expect($cosmetics)->toHaveCount(132);
    $cosmetics->each(fn (Cosmetic $it) => CosmeticSlot::fromCosmeticId($it->key)->validate($it->publishedRevision->settings));
});

it('accepts settings at their limits', function (CosmeticSlot $slot, array $settings) {
    $slot->validate($settings);
})->with([
    'most particles' => [CosmeticSlot::TELEPORT, ['particle' => ['type' => 'dust', 'colors' => ['#000000', '#ffffff'], 'count' => 60, 'spread' => 2, 'speed' => 0]]],
    'longest icon' => [CosmeticSlot::CHAT_ICON, ['icon' => str_repeat('é', 4), 'colors' => array_fill(0, 8, '#ABCDEF')]],
    'message without text around the name' => [CosmeticSlot::JOIN_MESSAGE, ['before' => '', 'color' => '#ABCDEF', 'name_color' => '#ABCDEF']],
])->throwsNoExceptions();

it('refuses settings that PCBridge could not show', function (CosmeticSlot $slot, array $settings, string $error) {
    try {
        $slot->validate($settings);
    } catch (InvalidCosmeticException $exception) {
        expect($exception->errors)->toHaveKey($error);

        return;
    }
    $this->fail('The settings were accepted');
})->with([
    'too many particles' => [CosmeticSlot::TELEPORT, ['particle' => ['type' => 'cloud', 'count' => 61, 'spread' => 0, 'speed' => 0]], 'settings.particle.count'],
    'number as text' => [CosmeticSlot::TELEPORT, ['particle' => ['type' => 'cloud', 'count' => '5', 'spread' => 0, 'speed' => 0]], 'settings.particle.count'],
    'unknown particle' => [CosmeticSlot::AURA, ['particle' => ['type' => 'explosion_emitter'], 'shape' => 'ring'], 'settings.particle.type'],
    'dust without a color' => [CosmeticSlot::AURA, ['particle' => ['type' => 'dust'], 'shape' => 'ring'], 'settings.particle.colors'],
    'color for a particle that has none' => [CosmeticSlot::AURA, ['particle' => ['type' => 'cloud', 'colors' => ['#FFFFFF']], 'shape' => 'ring'], 'settings.particle.colors'],
    'unknown setting' => [CosmeticSlot::HAT, ['item' => 'cake', 'size' => 5], 'settings'],
    'unknown particle setting' => [CosmeticSlot::AURA, ['particle' => ['type' => 'cloud', 'count' => 5], 'shape' => 'ring'], 'settings.particle'],
    'missing setting' => [CosmeticSlot::HAT, [], 'settings'],
    'named color' => [CosmeticSlot::NAME_COLOR, ['colors' => ['red']], 'settings.colors.0'],
    'too many colors' => [CosmeticSlot::NAME_COLOR, ['colors' => array_fill(0, 9, '#FFFFFF')], 'settings.colors'],
    'formatting code' => [CosmeticSlot::CHAT_ICON, ['icon' => '§kA', 'colors' => ['#FFFFFF']], 'settings.icon'],
    'new line' => [CosmeticSlot::CHAT_ICON, ['icon' => "A\nB", 'colors' => ['#FFFFFF']], 'settings.icon'],
]);
