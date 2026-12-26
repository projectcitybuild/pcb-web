<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Models\MinecraftRegistration;

it('stores a Minecraft UUID without hyphens and reads it back as a Minecraft UUID', function () {
    $registration = MinecraftRegistration::factory()->create([
        'minecraft_uuid' => new MinecraftUUID('069a79f4-44e9-4726-a5be-fca90e38aaf5'),
    ]);

    $this->assertDatabaseHas(MinecraftRegistration::class, [
        'id' => $registration->id,
        'minecraft_uuid' => '069a79f444e94726a5befca90e38aaf5',
    ]);
    expect($registration->fresh()->minecraft_uuid)
        ->toBeInstanceOf(MinecraftUUID::class)
        ->and($registration->fresh()->minecraft_uuid->full())->toBe('069a79f4-44e9-4726-a5be-fca90e38aaf5');
});

it('refuses to store a raw string as a Minecraft UUID', function () {
    $registration = new MinecraftRegistration;

    expect(fn () => $registration->minecraft_uuid = '069a79f444e94726a5befca90e38aaf5')
        ->toThrow(InvalidArgumentException::class, 'Value must be of type MinecraftUUID');
});
