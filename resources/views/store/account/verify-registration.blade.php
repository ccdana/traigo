<x-layouts.store title="Confirma tu correo">
    <div class="wrap py-8">
        <div class="mx-auto max-w-md">
            <h1 class="text-4xl">Confirma tu correo</h1>
            @if ($sentToEmail)
                <p class="mt-3 text-sm text-muted">Revisa el buzón de <strong class="wrap-anywhere text-ink">{{ $email }}</strong>. Usa el código de seis dígitos para terminar de crear tu cuenta.</p>
            @else
                <p class="mt-3 text-sm text-muted">Solicita un código nuevo para recibirlo en <strong class="wrap-anywhere text-ink">{{ $email }}</strong> y terminar de crear tu cuenta.</p>
            @endif
            <x-flash class="mt-4" />

            @if ($sentToEmail)
            <form method="POST" action="{{ route('store.register.verify') }}" data-once class="mt-6 space-y-4">
                @csrf
                <x-field name="code" label="Código de verificación" required minlength="6" maxlength="6" pattern="[0-9]{6}" autocomplete="one-time-code" inputmode="numeric" hint="Copia los seis dígitos del correo." />
                <button type="submit" class="btn-primary w-full">Confirmar y crear cuenta</button>
            </form>
            @endif

            <form method="POST" action="{{ route('store.register.resend') }}" data-once class="mt-4">
                @csrf
                <button type="submit" class="{{ $sentToEmail ? 'btn-soft' : 'btn-primary' }} w-full">{{ $sentToEmail ? 'Enviar otro código' : 'Enviar código a mi correo' }}</button>
            </form>
            <p class="mt-4 text-sm text-muted">@if ($sentToEmail) Si no encuentras el correo, revisa también la carpeta de spam. @endif <a href="{{ route('store.register.create') }}" class="font-semibold text-accent underline">Usar otro correo</a></p>
        </div>
    </div>
</x-layouts.store>
