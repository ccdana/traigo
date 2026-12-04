@props(['tone' => 'color'])

{{-- Archivos oficiales exportados de la referencia de marca; alojados localmente. --}}
<a href="{{ route('store.home') }}" {{ $attributes->merge(['class' => 'inline-block']) }} aria-label="Traigo, ir al inicio">
    @if ($tone === 'light')
        <img src="{{ asset('brand/traigo-white.png') }}" alt="TRAIGO · Accesorios y Tecnología" width="683" height="186" class="brand-image" decoding="async">
    @else
        <img src="{{ asset('brand/traigo-logo.png') }}" alt="TRAIGO · Accesorios y Tecnología" width="683" height="186" class="brand-image logo-light" decoding="async">
        <img src="{{ asset('brand/traigo-logo-dark.png') }}" alt="TRAIGO · Accesorios y Tecnología" width="683" height="186" class="brand-image logo-dark" decoding="async">
    @endif
</a>
