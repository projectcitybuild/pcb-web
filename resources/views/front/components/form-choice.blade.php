@props([
    'name',
    'value',
    'title',
    'description' => null,
    'type' => 'radio',
    'checked' => false,
    'required' => false,
])

<label class="form-choice">
    <input
        type="{{ $type }}"
        name="{{ $name }}"
        value="{{ $value }}"
        @if ($required) required @endif
        @checked($checked)
        {{ $attributes }}
    />
    <span>
        <span class="form-choice__title">{{ $title }}</span>
        @if ($description)
            <span class="form-choice__description">{{ $description }}</span>
        @endif
    </span>
</label>
