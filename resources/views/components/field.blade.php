@props(['name', 'label', 'value' => null, 'type' => 'text', 'hint' => null, 'id' => null])

@php
    $fieldId = $id ?? $name;
    $error = $errors->first($name);
    $inputValue = old($name, $value);
    $describedBy = trim(($hint ? "{$fieldId}-hint " : '').($error || $type === 'email' ? "{$fieldId}-error" : ''));
@endphp

<div>
    <label for="{{ $fieldId }}" class="eyebrow">{{ $label }}</label>
    <input id="{{ $fieldId }}" name="{{ $name }}" type="{{ $type }}" value="{{ is_scalar($inputValue) ? $inputValue : '' }}"
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        @if ($error) aria-invalid="true" @endif
        @if ($type === 'email') pattern="{{ \App\Support\WebEmail::HTML_PATTERN }}" data-email-input data-email-message="{{ \App\Support\WebEmail::MESSAGE }}" @endif
        {{ $attributes->merge(['class' => 'field mt-1']) }}>
    @if ($hint)<p id="{{ $fieldId }}-hint" class="mt-1 text-xs text-muted">{{ $hint }}</p>@endif
    @if ($error || $type === 'email')
        <p id="{{ $fieldId }}-error" class="field-error" @if (! $error) hidden @endif>{{ $error }}</p>
    @endif
</div>
