@props([
    'variant' => 'primary',
    'size' => 'default',
    'type' => 'button',
])

<button
    {{ $attributes->class([
        'form-button',
        'form-button--secondary' => $variant === 'secondary',
        'form-button--danger' => $variant === 'danger',
        'form-button--danger-solid' => $variant === 'danger-solid',
        'form-button--small' => $size === 'small',
    ])->merge(['type' => $type]) }}
>
    {{ $slot }}
</button>
