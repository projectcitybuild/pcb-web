@use('App\Domains\Cosmetics\Data\CosmeticSlot')
@props(['cosmetic'])
@php($revision = $cosmetic->publishedRevision)

{{-- Shows how a cosmetic looks in-game --}}
<div
    data-cosmetic="{{ json_encode([
        'slot' => CosmeticSlot::fromCosmeticId($cosmetic->key),
        'name' => $revision->name,
        'settings' => $revision->settings,
    ]) }}"
    {{ $attributes->class('overflow-hidden rounded-xl bg-gradient-to-b from-[#6FA2F7] to-[#BBD5FC]') }}
>
    <canvas data-preview-canvas role="img" aria-label="Preview of {{ $revision->name }}" class="block aspect-[4/3] w-full cursor-grab touch-pan-y active:cursor-grabbing"></canvas>
    <div
        data-preview-text
        hidden
        class="flex aspect-[4/3] w-full items-center justify-center text-center text-sm text-white [&[hidden]]:hidden [&>canvas]:size-full [&>p]:bg-black/50 [&>p]:px-3 [&>p]:py-1.5"
    ></div>
</div>
