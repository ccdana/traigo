@props([
    'id',
    'name',
    'label',
    'maxKb',
    'title',
    'hint' => 'Arrástrala aquí o tócala para buscarla',
    'variant' => 'photo',
    'note' => null,
    'current' => null,
    'minSide' => null,
    'maxSide' => null,
    'auto' => false,
])

{{--
    Caja para subir una foto: invita, recibe el archivo arrastrado, lo muestra
    antes de enviar y avisa si no sirve. Sin JavaScript queda el selector del
    navegador. El botón de envío va en el contenido.
--}}
@php
    $megabytes = intdiv($maxKb, 1024);
    $note ??= "JPG, PNG o WEBP · hasta {$megabytes} MB";
    $tile = $variant === 'tile';
@endphp

<div {{ $attributes->class(['upload', 'upload-'.$variant, 'upload-has-current' => $current]) }}
     data-upload data-state="empty" data-max-kb="{{ $maxKb }}"
     @if ($minSide) data-min-side="{{ $minSide }}" @endif
     @if ($maxSide) data-max-side="{{ $maxSide }}" @endif
     @if ($auto) data-auto @endif>
    @if ($current)
        <figure class="upload-current">
            <img src="{{ $current }}" alt="QR de pago publicado">
            <figcaption>QR publicado</figcaption>
        </figure>
    @endif

    <div class="upload-zone">
        <div class="upload-face" data-face="empty">
            <span class="upload-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    @if ($tile)
                        <path d="M12 5v14M5 12h14"/>
                    @else
                        <path d="M12 16V4m0 0-5 5m5-5 5 5"/><path d="M4 15v4a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-4"/>
                    @endif
                </svg>
            </span>
            <strong>{{ $title }}</strong>
            <span>{{ $hint }}</span>
            @unless ($tile)
                @if ($variant === 'photo')<span class="btn-primary upload-action" aria-hidden="true">Elegir foto</span>@endif
                <small id="{{ $id }}-note">{{ $note }}</small>
            @endunless
        </div>
        <div class="upload-face" data-face="over" aria-hidden="true">
            <span class="upload-icon">
                <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4m0 0-5 5m5-5 5 5"/><path d="M4 15v4a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-4"/></svg>
            </span>
            <strong>{{ $tile ? 'Suéltala' : 'Suelta para cargarla' }}</strong>
            <span>{{ $auto ? 'Se sube al soltarla' : 'La verás antes de enviarla' }}</span>
        </div>
        <div class="upload-face" data-face="error" role="alert">
            <span class="upload-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 20h20L12 3Z"/><path d="M12 10v4m0 3h.01"/></svg>
            </span>
            <strong data-upload-error-title></strong>
            <span data-upload-error-text></span>
            <span class="btn-primary upload-action" aria-hidden="true">Elegir otra</span>
        </div>
        <input id="{{ $id }}" type="file" name="{{ $name }}" accept="image/jpeg,image/png,image/webp" required
               aria-label="{{ $label }}" @unless ($tile) aria-describedby="{{ $id }}-note" @endunless data-upload-input>
    </div>

    <div class="upload-chosen" aria-live="polite">
        @if ($variant === 'qr')
            <div class="upload-compare">
                @if ($current)
                    <figure class="upload-compare-old"><img src="{{ $current }}" alt=""><figcaption>Actual</figcaption></figure>
                    <span aria-hidden="true">→</span>
                @endif
                <figure class="upload-compare-new"><img data-upload-preview alt="Vista previa del QR elegido"><figcaption>Nuevo · así lo verá el cliente</figcaption></figure>
            </div>
            <p class="upload-links"><button type="button" data-upload-change>Elegir otro</button></p>
        @else
            <div class="upload-file">
                <img data-upload-preview alt="Vista previa de la foto elegida">
                <div>
                    <strong data-upload-name></strong>
                    <small data-upload-meta></small>
                    <span class="upload-ready"><span aria-hidden="true">✓</span> Listo para enviar</span>
                    <p class="upload-links">
                        <button type="button" data-upload-change>Cambiar</button>
                        <button type="button" data-upload-remove>Quitar</button>
                    </p>
                </div>
            </div>
        @endif
    </div>

    <div class="upload-busy" role="status">
        <img data-upload-preview alt="">
        <div>
            <strong data-upload-name></strong>
            <span class="upload-bar" aria-hidden="true"></span>
            <small>Subiendo… no cierres esta página</small>
        </div>
    </div>

    <div class="upload-submit">{{ $slot }}</div>
</div>
