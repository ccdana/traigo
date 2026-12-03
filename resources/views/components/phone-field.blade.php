@props(['name' => 'phone', 'label' => 'WhatsApp', 'value' => null, 'hint' => null, 'required' => false])

@php
    $countries = \App\Support\WebPhone::regions();
    [$country, $national] = \App\Support\WebPhone::split($value);
    $countryInput = old($name.'_country', $country);
    $selected = is_string($countryInput) && isset($countries[$countryInput]) ? $countryInput : $country;
    $inputValue = old($name, $national);
    $lengths = $countries[$selected]['lengths'];
    $error = $errors->first($name);
@endphp

<fieldset class="phone-field" data-phone-field>
    <legend class="eyebrow">{{ $label }}</legend>
    <div class="phone-inputs">
        <div>
            <label for="{{ $name }}-country" class="phone-label">País</label>
            <select id="{{ $name }}-country" name="{{ $name }}_country" class="field" autocomplete="country" data-phone-country>
                @foreach ($countries as $region => $details)
                    <option value="{{ $region }}" data-code="{{ $details['code'] }}" data-lengths="{{ implode(',', $details['lengths']) }}" @selected($selected === $region)>{{ $details['name'] }} (+{{ $details['code'] }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="{{ $name }}" class="phone-label">Número de celular</label>
            <div class="phone-national">
                <span aria-hidden="true" data-phone-prefix>+{{ $countries[$selected]['code'] }}</span>
                <input id="{{ $name }}" name="{{ $name }}" class="field" type="tel" inputmode="numeric" autocomplete="tel-national"
                    value="{{ is_string($inputValue) ? $inputValue : '' }}" maxlength="15" pattern="[0-9]{1,15}"
                    aria-describedby="{{ $name }}-length {{ $name }}-error" @if ($error) aria-invalid="true" @endif @if ($required) required @endif data-phone-number>
            </div>
        </div>
    </div>
    <p id="{{ $name }}-length" class="mt-1 text-xs text-muted"><span data-phone-length>{{ implode(' o ', $lengths) }} dígitos después del código.</span> {{ $hint }}</p>
    <p id="{{ $name }}-error" class="field-error" @if (! $error) hidden @endif>{{ $error }}</p>
</fieldset>
