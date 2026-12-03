{{-- Avisos de la última acción: lo que salió bien y lo que hay que corregir. --}}
@if (session('status'))
    <div role="status" data-feedback {{ $attributes->merge(['class' => 'flash-confirmation']) }}>
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="9" /><path d="m8 12 2.5 2.5L16 9" />
        </svg>
        <p>{{ session('status') }}</p>
    </div>
@endif

@if ($errors->any())
    <div role="alert" {{ $attributes->merge(['class' => 'border-l-4 border-danger bg-danger-soft px-4 py-3 text-sm text-danger']) }}>
        @foreach ($errors->all() as $message)
            <p>{{ $message }}</p>
        @endforeach
    </div>
@endif
